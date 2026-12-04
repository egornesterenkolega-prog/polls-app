<?php

namespace App\Http\Requests\Admin;

use App\Models\Poll;
use App\Support\PollRules;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StorePollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Poll::class);
    }

    public function rules(): array
    {
        return PollRules::rules(PollRules::MODE_DRAFT);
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
            PollRules::validatePeriod($v, $input);
            PollRules::validateQuestionTypes($v, $questions);
            PollRules::validateUniqueOptions($v, $questions);
        });
    }

    public function payload(): array
    {
        $data = PollRules::normalize($this->validated(), PollRules::MODE_DRAFT);
        // Идентификаторы с клиента при создании не принимаются.
        foreach ($data['questions'] as &$q) {
            $q['id'] = null;
            foreach ($q['options'] as &$o) {
                $o['id'] = null;
            }
        }

        return $data;
    }
}
