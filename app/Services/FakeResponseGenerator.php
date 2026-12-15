<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\ShortLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Корректные случайные ответы пакетными вставками (для проверки экспорта и статистики). */
class FakeResponseGenerator
{
    private const CHUNK = 500;

    public function generate(Poll $poll, ShortLink $link, int $count): void
    {
        $questions = $poll->questions()->with('options')->get();

        for ($left = $count; $left > 0; $left -= self::CHUNK) {
            DB::transaction(fn () => $this->chunk($poll, $link, $questions, min($left, self::CHUNK)));
        }
    }

    private function chunk(Poll $poll, ShortLink $link, $questions, int $size): void
    {
        $threshold = config('polls.seconds_per_question') * $questions->count();
        $responses = [];
        for ($i = 0; $i < $size; $i++) {
            $duration = random_int(1, 300);
            $responses[] = [
                'poll_id' => $poll->id,
                'short_link_id' => $link->id,
                'form_token' => (string) Str::uuid(),
                'ip' => '10.'.random_int(0, 255).'.'.random_int(0, 255).'.'.random_int(1, 254),
                'user_agent' => 'FakeAgent/1.0',
                'submitted_at' => now()->subSeconds(random_int(0, 30 * 86400)),
                'duration_seconds' => $duration,
                'is_suspicious' => $duration < $threshold,
            ];
        }
        DB::table('responses')->insert($responses);
        $responseIds = DB::table('responses')->whereIn('form_token', array_column($responses, 'form_token'))->pluck('id');

        $answers = $chosen = [];
        foreach ($responseIds as $responseId) {
            foreach ($questions as $q) {
                $answered = $q->is_required || random_int(0, 1) === 1;
                $answers[] = [
                    'response_id' => $responseId,
                    'question_id' => $q->id,
                    'question_text' => $q->text,
                    'is_answered' => $answered,
                    'scale_value' => $answered && $q->type === 'scale' ? random_int(1, $q->scale_max) : null,
                    'text_value' => $answered && $q->type === 'text' ? 'Случайный ответ '.random_int(1, 9999) : null,
                ];
                if ($answered && $q->hasOptions()) {
                    $amount = $q->type === 'single' ? 1 : random_int($q->min_choices, $q->max_choices);
                    $chosen["$responseId:{$q->id}"] = $q->options->shuffle()->take($amount);
                }
            }
        }
        DB::table('answers')->insert($answers);

        $rows = [];
        foreach (DB::table('answers')->whereIn('response_id', $responseIds)->get(['id', 'response_id', 'question_id']) as $a) {
            foreach ($chosen["{$a->response_id}:{$a->question_id}"] ?? [] as $option) {
                $rows[] = ['answer_id' => $a->id, 'option_id' => $option->id, 'option_text' => $option->text];
            }
        }
        if ($rows) {
            DB::table('answer_options')->insert($rows);
        }
    }
}
