<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ShortLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('poll'));
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:64'],
            'max_completions' => ['nullable', 'integer', 'min:1', 'max:4000000000'],
            'expires_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($this->filled('expires_at') && ! $v->errors()->has('expires_at') && $this->expiresAt()->isPast()) {
                $v->errors()->add('expires_at', 'Срок действия должен быть в будущем.');
            }
        }];
    }

    private function expiresAt(): ?CarbonImmutable
    {
        return $this->filled('expires_at')
            ? CarbonImmutable::createFromFormat('Y-m-d\TH:i', $this->input('expires_at'), config('polls.timezone'))
                ->startOfMinute()->utc()
            : null;
    }

    public function payload(): array
    {
        return ['expires_at' => $this->expiresAt()] + $this->safe()->only(['title', 'max_completions']);
    }
}
