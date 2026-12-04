<?php

namespace App\Http\Requests\Admin;

use App\Services\PollEditGuard;
use App\Support\PollRules;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePollRequest extends FormRequest
{
    private ?string $mode = null;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('poll'));
    }

    public function mode(): string
    {
        return $this->mode ??= PollEditGuard::mode($this->route('poll'));
    }

    public function rules(): array
    {
        return PollRules::rules($this->mode());
    }

    public function messages(): array
    {
        return PollRules::messages();
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $input = $this->all();
            $questions = is_array($input['questions'] ?? null) ? array_values($input['questions']) : [];
            $mode = $this->mode();

            PollRules::validatePeriod($v, $input);
            PollRules::validateUniqueOptions($v, $questions);
            if ($mode === PollRules::MODE_DRAFT) {
                PollRules::validateQuestionTypes($v, $questions);
            }
            // Подмена формы (DevTools, прямой POST) не обходит правила состояния опроса.
            if (! $v->errors()->has('questions')) {
                PollEditGuard::checkStructure($v, $this->route('poll'), $mode, ['questions' => $questions] + $input);
            }
        });
    }

    public function payload(): array
    {
        return PollRules::normalize($this->validated(), $this->mode());
    }
}
