<?php

namespace App\Http\Requests;

use App\Models\ShortLink;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Разрешается из контейнера только после проверок LinkGuard. */
class SubmitPollRequest extends FormRequest
{
    private $questions;

    private function questions()
    {
        return $this->questions ??= ShortLink::where('code', $this->route('code'))->firstOrFail()
            ->poll->questions()->with('options')->get();
    }

    protected function prepareForValidation(): void
    {
        $answers = $this->input('answers');
        if (is_array($answers)) {
            // Браузер шлёт переводы строк как CRLF — считаем их одним символом.
            $this->merge(['answers' => array_map(
                fn ($a) => is_string($a) ? str_replace("\r\n", "\n", $a) : $a, $answers)]);
        }
    }

    public function rules(): array
    {
        $rules = ['answers' => ['nullable', 'array']];

        foreach ($this->questions() as $q) {
            $key = "answers.{$q->id}";
            $presence = $q->is_required ? 'required' : 'nullable';
            $ids = $q->options->modelKeys();

            $rules[$key] = match ($q->type) {
                'single' => [$presence, 'integer', Rule::in($ids)],
                'multiple' => [$presence, 'array', "min:{$q->min_choices}", "max:{$q->max_choices}"],
                'scale' => [$presence, 'integer', "between:1,{$q->scale_max}"],
                'text' => [$presence, 'string', 'max:500'],
            };
            if ($q->type === 'multiple') {
                $rules["$key.*"] = ['integer', 'distinct', Rule::in($ids)];
            }
        }

        return $rules;
    }

    public function after(): array
    {
        return [function (Validator $v) {
            $answers = $this->input('answers');
            if (is_array($answers) && array_diff(array_keys($answers), $this->questions()->modelKeys()) !== []) {
                $v->errors()->add('answers', 'В запросе есть вопрос, которого нет в этом опросе.');
            }
        }];
    }

    public function answers(): array
    {
        return (array) $this->input('answers', []);
    }

    protected function getRedirectUrl(): string
    {
        return route('poll.show', $this->route('code'));
    }
}
