<?php

namespace App\Http\Requests\Admin;

use App\Models\ShortLink;
use App\Support\Tz;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ShortLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', ShortLink::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:64'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Укажите название ссылки.',
            'name.max' => 'Максимальная длина названия — 64 символа.',
            'max_uses.integer' => 'Лимит должен быть целым числом.',
            'max_uses.min' => 'Лимит должен быть не меньше 1.',
            'expires_at.date_format' => 'Неверный формат даты.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $exp = $this->input('expires_at');
            if ($exp && ! $v->errors()->has('expires_at') && Tz::parse($exp)->lte(now())) {
                $v->errors()->add('expires_at', 'Срок действия должен быть в будущем.');
            }
        });
    }

    public function payload(): array
    {
        $d = $this->validated();

        return [
            'name' => $d['name'],
            'max_uses' => isset($d['max_uses']) ? (int) $d['max_uses'] : null,
            'expires_at' => Tz::parse($d['expires_at'] ?? null),
        ];
    }
}
