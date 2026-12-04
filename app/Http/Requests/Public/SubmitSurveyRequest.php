<?php

namespace App\Http\Requests\Public;

use App\Models\Question;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Серверная валидация ответов - не зависит от JavaScript.
 * Идентификаторы чужих вопросов/вариантов и несуществующие вопросы - ошибка валидации, а не 500.
 */
class SubmitSurveyRequest extends FormRequest
{
    private array $normalized = [];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'form_token' => ['required', 'string', 'max:64'],
            'answers' => ['nullable', 'array'],
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('survey.show', ['code' => $this->route('code')]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $state = $this->attributes->get('survey');
            if (! $state || $v->errors()->has('answers')) {
                return;
            }
            $questions = $state->poll->load('questions.options')->questions;
            $answers = $this->input('answers', []) ?? [];

            // Ответы на вопросы, которых нет в этом опросе.
            $known = $questions->pluck('id')->map(fn ($id) => (string) $id)->all();
            foreach (array_keys($answers) as $key) {
                if (! in_array((string) $key, $known, true)) {
                    $v->errors()->add('form', 'В ответах есть вопрос, которого нет в этом опросе.');
                }
            }

            foreach ($questions as $q) {
                $this->checkQuestion($v, $q, $answers[$q->id] ?? null);
            }
        });
    }

    private function checkQuestion(Validator $v, Question $q, mixed $value): void
    {
        $key = 'answers.'.$q->id;
        $empty = $value === null || $value === '' || $value === [];

        if ($empty) {
            if ($q->is_required) {
                $v->errors()->add($key, 'Ответьте на этот вопрос.');
            }

            return;
        }

        $optionIds = $q->options->pluck('id')->map(fn ($id) => (int) $id)->all();

        switch ($q->type) {
            case Question::SINGLE:
                $id = $this->toInt($value);
                if ($id === null || ! in_array($id, $optionIds, true)) {
                    $v->errors()->add($key, 'Выберите один из предложенных вариантов.');
                    break;
                }
                $this->normalized[$q->id] = ['options' => [$id]];
                break;

            case Question::MULTIPLE:
                if (! is_array($value)) {
                    $v->errors()->add($key, 'Неверный формат ответа.');
                    break;
                }
                $ids = array_map(fn ($x) => $this->toInt($x), array_values($value));
                if (in_array(null, $ids, true) || array_diff($ids, $optionIds) !== [] || count(array_unique($ids)) !== count($ids)) {
                    $v->errors()->add($key, 'Выберите предложенные варианты без повторов.');
                    break;
                }
                if (count($ids) < $q->min_choices || count($ids) > $q->max_choices) {
                    $v->errors()->add($key, "Выберите от {$q->min_choices} до {$q->max_choices} вариантов.");
                    break;
                }
                $this->normalized[$q->id] = ['options' => $ids];
                break;

            case Question::SCALE:
                $n = $this->toInt($value);
                if ($n === null || $n < 1 || $n > $q->scale_max) {
                    $v->errors()->add($key, "Выберите значение от 1 до {$q->scale_max}.");
                    break;
                }
                $this->normalized[$q->id] = ['number' => $n];
                break;

            case Question::TEXT:
                if (! is_string($value)) {
                    $v->errors()->add($key, 'Неверный формат ответа.');
                    break;
                }
                $text = trim($value);
                if ($text === '') {
                    if ($q->is_required) {
                        $v->errors()->add($key, 'Ответьте на этот вопрос.');
                    }
                    break;
                }
                if (mb_strlen($text) > 500) {
                    $v->errors()->add($key, 'Ответ не должен быть длиннее 500 символов.');
                    break;
                }
                $this->normalized[$q->id] = ['text' => $text];
                break;
        }
    }

    private function toInt(mixed $value): ?int
    {
        if (is_array($value) || is_bool($value) || $value === null) {
            return null;
        }
        $int = filter_var($value, FILTER_VALIDATE_INT);

        return $int === false ? null : $int;
    }

    /** Нормализованные ответы: questionId => [options|number|text]. */
    public function answers(): array
    {
        return $this->normalized;
    }
}
