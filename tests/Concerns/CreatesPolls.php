<?php

namespace Tests\Concerns;

use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Models\ShortLink;
use App\Models\User;

trait CreatesPolls
{
    protected function admin(): User
    {
        return User::create(['name' => 'Админ', 'login' => 'admin', 'password' => 'toor', 'role' => 'admin']);
    }

    protected function analyst(): User
    {
        return User::create(['name' => 'Аналитик', 'login' => 'analyst', 'password' => 'an@lyst-2026', 'role' => 'analyst']);
    }

    protected function category(string $title = 'Образование'): Category
    {
        return Category::create(['title' => $title, 'title_key' => Category::makeKey($title)]);
    }

    /** Опрос: single (3 варианта) + scale (1..5). */
    protected function poll(string $status = 'published', array $attrs = []): Poll
    {
        $poll = new Poll(array_merge([
            'category_id' => ($attrs['category_id'] ?? $this->category('Кат '.uniqid())->id),
            'title' => 'Опрос '.uniqid(),
            'description' => 'Описание',
        ], $attrs));
        $poll->status = $status;
        $poll->save();

        $q1 = $poll->questions()->create(['type' => 'single', 'text' => 'Любимый цвет?', 'is_required' => true, 'position' => 1]);
        foreach (['Красный', 'Синий', 'Зелёный'] as $i => $t) {
            $q1->options()->create(['text' => $t, 'position' => $i + 1]);
        }
        $poll->questions()->create(['type' => 'scale', 'text' => 'Оцените от 1 до 5', 'is_required' => true, 'position' => 2, 'scale_max' => 5]);

        return $poll->load('questions.options');
    }

    protected function link(Poll $poll, array $attrs = []): ShortLink
    {
        static $n = 0;
        $alphabet = 'bcdfghjklmnpqrstvwxz';
        $code = '';
        for ($i = 0; $i < 9; $i++) {
            $code .= $alphabet[($n * 7 + $i * 3) % 20];
        }
        $n++;

        return ShortLink::create(array_merge([
            'poll_id' => $poll->id, 'name' => 'Ссылка', 'code' => $code, 'is_active' => true,
        ], $attrs));
    }

    /** Сохраняет готовое прохождение (минуя форму). $answers: questionId => optionId|number. */
    protected function response(Poll $poll, ShortLink $link, array $answers, array $attrs = []): PollResponse
    {
        $poll->load('questions.options');
        $snapshot = ['questions' => $poll->questions->map(fn ($q) => [
            'id' => $q->id, 'type' => $q->type, 'text' => $q->text, 'is_required' => $q->is_required, 'scale_max' => $q->scale_max,
            'options' => $q->options->map(fn ($o) => ['id' => $o->id, 'text' => $o->text])->all(),
        ])->all()];

        $response = PollResponse::create(array_merge([
            'poll_id' => $poll->id, 'short_link_id' => $link->id, 'link_name' => $link->name, 'link_code' => $link->code,
            'ip' => '127.0.0.1', 'user_agent' => 'PHPUnit', 'issued_at' => now()->subMinute(), 'submitted_at' => now(),
            'duration_seconds' => 60, 'is_suspicious' => false, 'snapshot' => $snapshot,
        ], $attrs));

        foreach ($answers as $questionId => $value) {
            $q = $poll->questions->firstWhere('id', $questionId);
            $answer = ResponseAnswer::create([
                'response_id' => $response->id, 'question_id' => $questionId,
                'value_number' => $q->type === Question::SCALE ? $value : null,
            ]);
            if ($q->type === Question::SINGLE) {
                $answer->selectedOptions()->create(['option_id' => $value]);
            }
        }

        return $response;
    }

    protected function pollPayload(array $override = []): array
    {
        return array_replace_recursive([
            'title' => 'Новый опрос',
            'description' => 'Описание опроса',
            'category_id' => (\App\Models\Category::where('title_key', 'для формы')->first() ?? $this->category('Для формы'))->id,
            'questions' => [
                ['type' => 'single', 'text' => 'Любимый цвет?', 'is_required' => 1,
                    'options' => [['text' => 'Красный'], ['text' => 'Синий']]],
                ['type' => 'scale', 'text' => 'Оцените от 1 до 5', 'is_required' => 1, 'scale_max' => 5],
            ],
        ], $override);
    }
}
