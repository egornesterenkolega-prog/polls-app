<?php

namespace App\Services;

use App\Models\Poll;
use App\Support\PollRules;
use Illuminate\Contracts\Validation\Validator;

/**
 * Правила редактирования в зависимости от состояния опроса:
 *  - черновик: всё;
 *  - опубликован/закрыт без ответов: тексты, период, категория, порядок вопросов;
 *  - есть ответы: только заголовок, описание, период и тексты.
 * Проверки выполняются на сервере, подмена формы их не обходит.
 */
class PollEditGuard
{
    public static function mode(Poll $poll): string
    {
        if ($poll->status === Poll::DRAFT) {
            return PollRules::MODE_DRAFT;
        }

        return $poll->hasResponses() ? PollRules::MODE_LOCKED : PollRules::MODE_FREE;
    }

    /** Сравнивает присланную структуру с сохранённой и добавляет ошибки. */
    public static function checkStructure(Validator $validator, Poll $poll, string $mode, array $input): void
    {
        $poll->load('questions.options');
        $existing = $poll->questions->keyBy('id');
        $submitted = array_values($input['questions'] ?? []);

        if ($mode === PollRules::MODE_DRAFT) {
            foreach ($submitted as $i => $q) {
                if (! empty($q['id']) && ! $existing->has((int) $q['id'])) {
                    $validator->errors()->add("questions.$i.id", 'Вопрос не принадлежит этому опросу.');
                }
                foreach (array_values($q['options'] ?? []) as $j => $opt) {
                    $qModel = ! empty($q['id']) ? $existing->get((int) $q['id']) : null;
                    if (! empty($opt['id']) && (! $qModel || ! $qModel->options->contains('id', (int) $opt['id']))) {
                        $validator->errors()->add("questions.$i.options.$j.id", 'Вариант не принадлежит этому вопросу.');
                    }
                }
            }

            return;
        }

        // Состав вопросов должен совпадать полностью.
        $ids = array_map(fn ($q) => (int) ($q['id'] ?? 0), $submitted);
        if (count($ids) !== $existing->count() || array_diff($ids, $existing->keys()->all()) !== []
            || count(array_unique($ids)) !== count($ids)) {
            $validator->errors()->add('questions', 'Нельзя добавлять и удалять вопросы в опубликованном опросе.');

            return;
        }

        if ($mode === PollRules::MODE_LOCKED && $ids !== $poll->questions->pluck('id')->map(fn ($v) => (int) $v)->all()) {
            $validator->errors()->add('questions', 'Нельзя менять порядок вопросов: в опросе уже есть ответы.');
        }

        if ($mode === PollRules::MODE_LOCKED) {
            if (isset($input['category_id']) && (int) $input['category_id'] !== (int) $poll->category_id) {
                $validator->errors()->add('category_id', 'Нельзя менять категорию: в опросе уже есть ответы.');
            }
            if (array_key_exists('shuffle_options', $input) && (bool) $input['shuffle_options'] !== (bool) $poll->shuffle_options) {
                $validator->errors()->add('shuffle_options', 'Нельзя менять параметры: в опросе уже есть ответы.');
            }
        }

        foreach ($submitted as $i => $q) {
            $stored = $existing->get((int) $q['id']);

            // Тип, обязательность и параметры типа менять нельзя.
            if (isset($q['type']) && $q['type'] !== $stored->type) {
                $validator->errors()->add("questions.$i.type", 'Нельзя менять тип вопроса.');
            }
            if (array_key_exists('is_required', $q) && $q['is_required'] !== null && (bool) $q['is_required'] !== (bool) $stored->is_required) {
                $validator->errors()->add("questions.$i.is_required", 'Нельзя менять признак обязательности.');
            }
            foreach (['min_choices', 'max_choices', 'scale_max'] as $field) {
                if (isset($q[$field]) && $q[$field] !== '' && (int) $q[$field] !== (int) $stored->{$field}) {
                    $validator->errors()->add("questions.$i.$field", 'Нельзя менять параметры типа вопроса.');
                }
            }

            $optIds = array_map(fn ($o) => (int) ($o['id'] ?? 0), array_values($q['options'] ?? []));
            $storedOpt = $stored->options->pluck('id')->map(fn ($v) => (int) $v)->all();
            if (count($optIds) !== count($storedOpt) || array_diff($optIds, $storedOpt) !== []
                || count(array_unique($optIds)) !== count($optIds)) {
                $validator->errors()->add("questions.$i.options", 'Нельзя добавлять и удалять варианты ответа.');
            }
        }
    }
}
