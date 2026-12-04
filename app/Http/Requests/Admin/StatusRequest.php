<?php

namespace App\Http\Requests\Admin;

use App\Models\Poll;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('poll'));
    }

    public function rules(): array
    {
        return ['status' => ['required', Rule::in([Poll::PUBLISHED, Poll::CLOSED])]];
    }
}
