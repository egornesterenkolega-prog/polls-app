<?php

namespace App\Http\Requests\Admin;

use App\Models\ApiToken;
use Illuminate\Foundation\Http\FormRequest;

class TokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', ApiToken::class);
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:64']];
    }

    public function messages(): array
    {
        return ['name.required' => 'Укажите название токена.'];
    }
}
