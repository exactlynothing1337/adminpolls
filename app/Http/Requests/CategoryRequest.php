<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage');
    }

    public function rules(): array
    {
        // Пробелы по краям срезает TrimStrings, регистр игнорирует коллация столбца.
        return ['title' => ['required', 'string', 'min:3', 'max:255',
            Rule::unique('categories', 'title')->ignore($this->route('category'))]];
    }
}
