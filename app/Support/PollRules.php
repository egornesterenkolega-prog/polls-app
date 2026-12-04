<?php

namespace App\Support;

use App\Models\Question;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

/**
 * Правила валидации формы опроса. Используются Form Request-классами.
 * Режим зависит от состояния опроса (см. PollEditGuard::mode()).
 */
class PollRules
{
    public const MODE_DRAFT = 'draft';
    public const MODE_FREE = 'free';     // опубликован/закрыт, ответов нет
    public const MODE_LOCKED = 'locked'; // есть хотя бы один ответ

    public static function rules(string $mode): array
    {
        $rules = [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*' => ['array'],
            'questions.*.text' => ['required', 'string', 'min:3', 'max:255'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*.text' => ['required', 'string', 'max:128'],
        ];

        if ($mode === self::MODE_DRAFT) {
            $rules += [
                'category_id' => ['required', 'integer', 'exists:categories,id'],
                'shuffle_options' => ['nullable', 'boolean'],
                'questions.*.id' => ['nullable', 'integer'],
                'questions.*.type' => ['required', Rule::in(array_keys(Question::TYPES))],
                'questions.*.is_required' => ['nullable', 'boolean'],
                'questions.*.min_choices' => ['nullable', 'integer'],
                'questions.*.max_choices' => ['nullable', 'integer'],
                'questions.*.scale_max' => ['nullable', 'integer'],
                'questions.*.options.*.id' => ['nullable', 'integer'],
            ];
        } else {
            // Структура зафиксирована: нужны только id и тексты.
            $rules['questions.*.id'] = ['required', 'integer'];
            $rules['questions.*.options.*.id'] = ['required', 'integer'];
            $rules['category_id'] = $mode === self::MODE_FREE
                ? ['required', 'integer', 'exists:categories,id']
                : ['nullable', 'integer'];
            $rules['shuffle_options'] = ['nullable', 'boolean'];
        }

        return $rules;
    }

    public static function messages(): array
    {
        return [
            'required' => 'Поле обязательно для заполнения.',
            'min' => 'Слишком короткое значение (минимум :min).',
            'max' => 'Слишком длинное значение (максимум :max).',
            'exists' => 'Выбранное значение не существует.',
            'date_format' => 'Неверный формат даты.',
            'integer' => 'Должно быть целым числом.',
            'in' => 'Недопустимое значение.',
            'array' => 'Неверный формат данных.',
            'string' => 'Должна быть строка.',
        ];
    }

    /** Проверки периода (в любом режиме). */
    public static function validatePeriod(Validator $validator, array $data): void
    {
        $start = $data['starts_at'] ?? null;
        $end = $data['ends_at'] ?? null;
        if ($start && $end && Tz::parse($end)->lte(Tz::parse($start))) {
            $validator->errors()->add('ends_at', 'Окончание должно быть строго позже начала.');
        }
    }

    /** Проверки типов вопросов и вариантов (режим черновика). */
    public static function validateQuestionTypes(Validator $validator, array $questions): void
    {
        foreach ($questions as $i => $q) {
            if (! is_array($q)) {
                continue;
            }
            $type = $q['type'] ?? null;
            $options = is_array($q['options'] ?? null) ? array_values($q['options']) : [];
            $count = count($options);

            if (in_array($type, [Question::SINGLE, Question::MULTIPLE], true)) {
                if ($count < 2 || $count > 6) {
                    $validator->errors()->add("questions.$i.options", 'Нужно от 2 до 6 вариантов ответа.');
                }
            } elseif ($type !== null && $count > 0) {
                $validator->errors()->add("questions.$i.options", 'Для этого типа вопроса варианты не задаются.');
            }

            if ($type === Question::MULTIPLE) {
                $min = $q['min_choices'] ?? null;
                $max = $q['max_choices'] ?? null;
                if ($min === null || $max === null || ! is_numeric($min) || ! is_numeric($max)) {
                    $validator->errors()->add("questions.$i.min_choices", 'Укажите минимум и максимум выбранных вариантов.');
                } elseif (! (1 <= (int) $min && (int) $min <= (int) $max && (int) $max <= $count)) {
                    $validator->errors()->add("questions.$i.min_choices", 'Должно выполняться: 1 ≤ min ≤ max ≤ количество вариантов.');
                }
            }

            if ($type === Question::SCALE && ! in_array((int) ($q['scale_max'] ?? 0), [5, 10], true)) {
                $validator->errors()->add("questions.$i.scale_max", 'Верхняя граница шкалы: 5 или 10.');
            }
        }
    }

    /** Варианты внутри вопроса уникальны без учёта регистра. */
    public static function validateUniqueOptions(Validator $validator, array $questions): void
    {
        foreach ($questions as $i => $q) {
            if (! is_array($q) || ! is_array($q['options'] ?? null)) {
                continue;
            }
            $seen = [];
            foreach (array_values($q['options']) as $j => $opt) {
                $text = is_array($opt) ? ($opt['text'] ?? null) : null;
                if (! is_string($text)) {
                    continue;
                }
                $key = mb_strtolower(trim($text));
                if (isset($seen[$key])) {
                    $validator->errors()->add("questions.$i.options.$j.text", 'Варианты ответа не должны повторяться.');
                }
                $seen[$key] = true;
            }
        }
    }

    /** Приводит данные формы к виду, который ждёт PollService. */
    public static function normalize(array $input, string $mode): array
    {
        $questions = [];
        foreach (array_values($input['questions'] ?? []) as $q) {
            $options = [];
            foreach (array_values($q['options'] ?? []) as $opt) {
                $options[] = ['id' => $opt['id'] ?? null, 'text' => $opt['text'] ?? null];
            }
            $type = $q['type'] ?? null;
            $questions[] = [
                'id' => $q['id'] ?? null,
                'type' => $type,
                'text' => $q['text'] ?? null,
                'is_required' => array_key_exists('is_required', $q) && $q['is_required'] !== null ? (bool) $q['is_required'] : true,
                'min_choices' => $type === Question::MULTIPLE ? (int) ($q['min_choices'] ?? 0) : null,
                'max_choices' => $type === Question::MULTIPLE ? (int) ($q['max_choices'] ?? 0) : null,
                'scale_max' => $type === Question::SCALE ? (int) ($q['scale_max'] ?? 0) : null,
                'options' => in_array($type, [Question::SINGLE, Question::MULTIPLE], true) ? $options : [],
            ];
        }

        return [
            'title' => $input['title'],
            'description' => $input['description'],
            'category_id' => isset($input['category_id']) ? (int) $input['category_id'] : null,
            'starts_at' => Tz::parse($input['starts_at'] ?? null),
            'ends_at' => Tz::parse($input['ends_at'] ?? null),
            'shuffle_options' => (bool) ($input['shuffle_options'] ?? false),
            'questions' => $questions,
        ];
    }
}
