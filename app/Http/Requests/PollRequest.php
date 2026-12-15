<?php

namespace App\Http\Requests;

use App\Models\Question;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PollRequest extends FormRequest
{
    public function authorize(): bool
    {
        $poll = $this->route('poll');

        return $poll ? $this->user()->can('update', $poll) : $this->user()->can('create', \App\Models\Poll::class);
    }

    protected function prepareForValidation(): void
    {
        // Интерфейс шлёт вопросы одной JSON-строкой, чтобы не упираться в max_input_vars.
        $json = $this->input('questions_json');
        $questions = is_string($json) && $json !== '' ? json_decode($json, true) : $this->input('questions');

        $trim = fn ($v) => is_string($v) ? trim($v) : $v;
        if (is_array($questions)) {
            $questions = array_values(array_map(function ($q) use ($trim) {
                if (! is_array($q)) {
                    return $q;
                }
                $q = array_map($trim, $q);
                if (isset($q['options']) && is_array($q['options'])) {
                    $q['options'] = array_values(array_map(
                        fn ($o) => is_array($o) ? array_map($trim, $o) : $o, $q['options']));
                }

                return $q;
            }, $questions));
        }

        $this->merge(['questions' => $questions]);

        // Браузер шлёт переводы строк как CRLF: без нормализации лимит 2000 срабатывал бы раньше.
        if (is_string($description = $this->input('description'))) {
            $this->merge(['description' => str_replace("\r\n", "\n", $description)]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'auto_publish' => ['nullable', 'boolean'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*' => ['array'],
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.type' => ['required', Rule::in(array_keys(Question::TYPES))],
            'questions.*.text' => ['required', 'string', 'min:3', 'max:255'],
            'questions.*.is_required' => ['required', 'boolean'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*' => ['array'],
            'questions.*.options.*.id' => ['nullable', 'integer'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            $start = $this->input('starts_at');
            $end = $this->input('ends_at');
            if ($start && $end && ! $v->errors()->hasAny(['starts_at', 'ends_at']) && $end <= $start) {
                $v->errors()->add('ends_at', 'Окончание должно быть позже начала.');
            }
            if ($this->boolean('auto_publish') && ! $start) {
                $v->errors()->add('starts_at', 'Для автопубликации укажите время начала.');
            }
            foreach ((array) $this->input('questions') as $i => $question) {
                if (is_array($question)) {
                    $this->checkTypeRules($v, "questions.$i", $question);
                }
            }
        }];
    }

    private function checkTypeRules(Validator $v, string $path, array $q): void
    {
        $type = $q['type'] ?? null;
        $int = fn ($value) => filter_var($value, FILTER_VALIDATE_INT);

        if ($type === 'scale' && ! in_array($int($q['scale_max'] ?? null), [5, 10], true)) {
            $v->errors()->add("$path.scale_max", 'N должно быть 5 или 10.');
        }
        if ($type !== 'single' && $type !== 'multiple') {
            return;
        }

        $options = is_array($q['options'] ?? null) ? $q['options'] : [];
        if (count($options) < 2 || count($options) > 6) {
            $v->errors()->add("$path.options", 'Нужно от 2 до 6 вариантов ответа.');
        }

        $seen = [];
        foreach ($options as $j => $option) {
            $text = $option['text'] ?? '';
            if (! is_string($text) || $text === '') {
                $v->errors()->add("$path.options.$j.text", 'Заполните вариант ответа.');
            } elseif (mb_strlen($text) > 128) {
                $v->errors()->add("$path.options.$j.text", 'Не длиннее 128 символов.');
            } elseif (isset($seen[mb_strtolower($text)])) {
                $v->errors()->add("$path.options.$j.text", 'Такой вариант уже есть в этом вопросе.');
            } else {
                $seen[mb_strtolower($text)] = true;
            }
        }

        if ($type === 'multiple') {
            $min = $int($q['min_choices'] ?? null);
            $max = $int($q['max_choices'] ?? null);
            if ($min === false || $min < 1) {
                $v->errors()->add("$path.min_choices", 'Минимум — целое число от 1.');
            }
            if ($max === false || $max < (int) $min || $max > count($options)) {
                $v->errors()->add("$path.max_choices", 'Максимум — не меньше минимума и не больше числа вариантов.');
            }
        }
    }

    /** Данные для сервиса; даты переведены из пояса варианта в UTC. */
    public function payload(): array
    {
        $utc = fn (?string $v) => $v
            ? CarbonImmutable::createFromFormat('Y-m-d\TH:i', $v, config('polls.timezone'))->startOfMinute()->utc()
            : null;

        return [
            'title' => $this->input('title'),
            'description' => $this->input('description'),
            'category_id' => (int) $this->input('category_id'),
            'starts_at' => $utc($this->input('starts_at')),
            'ends_at' => $utc($this->input('ends_at')),
            'auto_publish' => $this->boolean('auto_publish'),
            'questions' => $this->input('questions'),
        ];
    }
}
