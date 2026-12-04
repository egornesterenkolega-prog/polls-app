<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Support\PollRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Бизнес-логика опросов: создание, редактирование, копирование, смена статуса. */
class PollService
{
    /** Опрос со всеми вопросами и вариантами - в одной транзакции. */
    public function create(array $data): Poll
    {
        return DB::transaction(function () use ($data) {
            $poll = new Poll(collect($data)->only(['category_id', 'title', 'description', 'starts_at', 'ends_at', 'shuffle_options'])->all());
            $poll->status = Poll::DRAFT; // новый опрос - всегда черновик
            $poll->save();

            $this->syncFull($poll, $data['questions']);

            return $poll;
        });
    }

    public function update(Poll $poll, array $data, string $mode): Poll
    {
        return DB::transaction(function () use ($poll, $data, $mode) {
            $poll->title = $data['title'];
            $poll->description = $data['description'];
            $poll->starts_at = $data['starts_at'];
            $poll->ends_at = $data['ends_at'];

            if ($mode !== PollRules::MODE_LOCKED) {
                $poll->category_id = $data['category_id'];
                $poll->shuffle_options = $data['shuffle_options'];
            }
            $poll->save();

            if ($mode === PollRules::MODE_DRAFT) {
                $this->syncFull($poll, $data['questions']);
            } else {
                $this->syncTexts($poll, $data['questions'], $mode === PollRules::MODE_FREE);
            }

            return $poll;
        });
    }

    /** Полная синхронизация вопросов и вариантов (только для черновика). */
    private function syncFull(Poll $poll, array $questions): void
    {
        $existing = $poll->exists ? $poll->questions()->with('options')->get()->keyBy('id') : collect();
        $keepQuestions = [];

        foreach ($questions as $i => $q) {
            $attrs = [
                'type' => $q['type'],
                'text' => $q['text'],
                'is_required' => $q['is_required'],
                'position' => $i + 1,
                'min_choices' => $q['min_choices'],
                'max_choices' => $q['max_choices'],
                'scale_max' => $q['scale_max'],
            ];

            $model = ! empty($q['id']) ? $existing->get((int) $q['id']) : null;
            if ($model) {
                $model->update($attrs);
            } else {
                $model = $poll->questions()->create($attrs);
            }
            $keepQuestions[] = $model->id;

            $existingOptions = $model->wasRecentlyCreated ? collect() : $model->options()->get()->keyBy('id');
            $keepOptions = [];
            foreach ($q['options'] as $j => $opt) {
                $optAttrs = ['text' => $opt['text'], 'position' => $j + 1];
                $optModel = ! empty($opt['id']) ? $existingOptions->get((int) $opt['id']) : null;
                if ($optModel) {
                    $optModel->update($optAttrs);
                } else {
                    $optModel = $model->options()->create($optAttrs);
                }
                $keepOptions[] = $optModel->id;
            }
            // Удаляем варианты, которых нет в форме (в т.ч. при смене типа на scale/text).
            QuestionOption::where('question_id', $model->id)->whereNotIn('id', $keepOptions)->get()->each->delete();
        }

        Question::where('poll_id', $poll->id)->whereNotIn('id', $keepQuestions)->get()->each->delete();
    }

    /** Только тексты (и порядок вопросов, если ответов ещё нет). */
    private function syncTexts(Poll $poll, array $questions, bool $allowReorder): void
    {
        $existing = $poll->questions()->with('options')->get()->keyBy('id');

        foreach ($questions as $i => $q) {
            $model = $existing->get((int) $q['id']);
            if (! $model) {
                continue;
            }
            $attrs = ['text' => $q['text']];
            if ($allowReorder) {
                $attrs['position'] = $i + 1;
            }
            $model->update($attrs);

            $options = $model->options->keyBy('id');
            foreach ($q['options'] as $opt) {
                $options->get((int) $opt['id'])?->update(['text' => $opt['text']]);
            }
        }
    }

    /** Копия опроса: «<заголовок> (копия)», «(копия 2)», ... Короткие ссылки и ответы не копируются. */
    public function copy(Poll $poll): Poll
    {
        return DB::transaction(function () use ($poll) {
            $poll->load('questions.options');

            $copy = new Poll([
                'category_id' => $poll->category_id,
                'title' => $this->copyTitle($poll->title),
                'description' => $poll->description,
                'starts_at' => $poll->starts_at,
                'ends_at' => $poll->ends_at,
                'shuffle_options' => $poll->shuffle_options,
            ]);
            $copy->status = Poll::DRAFT;
            $copy->save();

            foreach ($poll->questions as $q) {
                $newQ = $copy->questions()->create($q->only([
                    'type', 'text', 'is_required', 'position', 'min_choices', 'max_choices', 'scale_max',
                ]));
                foreach ($q->options as $opt) {
                    $newQ->options()->create($opt->only(['text', 'position']));
                }
            }

            return $copy;
        });
    }

    private function copyTitle(string $title): string
    {
        $base = mb_substr($title, 0, 255 - 12); // место под « (копия 99)»
        $candidate = "$base (копия)";
        $n = 2;
        while (Poll::where('title', $candidate)->exists()) {
            $candidate = "$base (копия $n)";
            $n++;
        }

        return $candidate;
    }

    /** Переходы: черновик → опубликован → закрыт; закрытый можно снова опубликовать. */
    public function changeStatus(Poll $poll, string $target): Poll
    {
        $from = $poll->status;
        $allowed = [
            Poll::DRAFT => [Poll::PUBLISHED],
            Poll::PUBLISHED => [Poll::CLOSED],
            Poll::CLOSED => [Poll::PUBLISHED],
        ];

        if (! in_array($target, $allowed[$from] ?? [], true)) {
            $this->fail('Недопустимый переход статуса.');
        }

        if ($target === Poll::PUBLISHED) {
            if ($from === Poll::CLOSED && $poll->ends_at !== null && $poll->ends_at->lte(now())) {
                $this->fail('Нельзя опубликовать опрос: дата окончания уже наступила. Измените период.');
            }
            $this->assertPublishable($poll);
        }

        $poll->status = $target;
        $poll->save();

        return $poll;
    }

    /** Публиковать можно опрос хотя бы с одним вопросом, где все вопросы соответствуют правилам типа. */
    private function assertPublishable(Poll $poll): void
    {
        $questions = $poll->questions()->with('options')->get();
        if ($questions->isEmpty()) {
            $this->fail('Нельзя опубликовать опрос без вопросов.');
        }

        foreach ($questions as $q) {
            $n = $q->options->count();
            $ok = match ($q->type) {
                Question::SINGLE => $n >= 2 && $n <= 6,
                Question::MULTIPLE => $n >= 2 && $n <= 6 && $q->min_choices >= 1
                    && $q->min_choices <= $q->max_choices && $q->max_choices <= $n,
                Question::SCALE => in_array((int) $q->scale_max, [5, 10], true) && $n === 0,
                Question::TEXT => $n === 0,
                default => false,
            };
            if (! $ok) {
                $this->fail("Вопрос «{$q->text}» не соответствует правилам своего типа.");
            }
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['status' => $message]);
    }

    public function delete(Poll $poll): void
    {
        $poll->delete(); // мягкое удаление
    }
}
