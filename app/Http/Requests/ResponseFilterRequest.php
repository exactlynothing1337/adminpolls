<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Общие фильтры ответов, CSV и статистики. */
class ResponseFilterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'link' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'suspicious' => ['nullable', 'boolean'],
        ];
    }

    /** Ошибочный фильтр в GET не должен зацикливать редирект. */
    protected function getRedirectUrl(): string
    {
        return $this->url();
    }
}
