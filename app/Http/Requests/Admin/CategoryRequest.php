<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;

/** Создание и редактирование категории (если в маршруте есть {category} - редактирование). */
class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        return $category
            ? $this->user()->can('update', $category)
            : $this->user()->can('create', Category::class);
    }

    public function rules(): array
    {
        $ignoreId = $this->route('category')?->id;

        return [
            'title' => [
                'required', 'string', 'min:3', 'max:255',
                // «Спорт» и « спорт » - дубликаты: сравниваем нормализованный ключ.
                function (string $attribute, mixed $value, \Closure $fail) use ($ignoreId) {
                    $exists = Category::where('title_key', Category::makeKey((string) $value))
                        ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                        ->exists();
                    if ($exists) {
                        $fail('Категория с таким заголовком уже существует.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Укажите заголовок.',
            'title.min' => 'Минимальная длина заголовка — 3 символа.',
            'title.max' => 'Максимальная длина заголовка — 255 символов.',
        ];
    }
}
