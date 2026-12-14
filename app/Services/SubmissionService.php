<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\Response;
use App\Models\ShortLink;
use Illuminate\Support\Facades\DB;

class SubmissionService
{
    public function __construct(private LinkGuard $guard) {}

    public function isDuplicate(string $formToken): bool
    {
        return Response::where('form_token', $formToken)->exists();
    }

    /**
     * Атомарно проверяет лимит и сохраняет прохождение.
     *
     * @param  array  $token  содержимое FormToken
     * @param  array  $answers  проверенные ответы [question_id => значение]
     * @return array|null null — сохранено (или это повтор той же формы), иначе отказ LinkGuard
     */
    public function submit(int $linkId, array $token, array $answers, string $ip, string $userAgent): ?array
    {
        return DB::transaction(function () use ($linkId, $token, $answers, $ip, $userAgent) {
            // Блокируем строку ссылки: параллельные отправки выстраиваются в очередь,
            // и следующая увидит уже увеличенное число прохождений.
            $link = ShortLink::withTrashed()->lockForUpdate()->findOrFail($linkId);
            $poll = Poll::withTrashed()->sharedLock()->findOrFail($link->poll_id);
            $link->setRelation('poll', $poll);

            if ($this->isDuplicate($token['id'])) {
                return null;
            }
            if ($denied = $this->guard->check($link, false)) {
                return $denied;
            }

            $questions = $poll->questions()->with('options')->get();
            $duration = max(0, now()->getTimestamp() - $token['issued']);

            $response = Response::create([
                'poll_id' => $poll->id,
                'short_link_id' => $link->id,
                'form_token' => $token['id'],
                'ip' => $ip,
                'user_agent' => mb_substr($userAgent, 0, 1000),
                'submitted_at' => now(),
                'duration_seconds' => $duration,
                'is_suspicious' => $duration < config('polls.seconds_per_question') * $questions->count(),
            ]);

            foreach ($questions as $question) {
                $value = $answers[$question->id] ?? null;
                $answered = $value !== null && $value !== [] && $value !== '';
                $answer = $response->answers()->create([
                    'question_id' => $question->id,
                    'question_text' => $token['questions'][$question->id] ?? $question->text,
                    'is_answered' => $answered,
                    'scale_value' => $answered && $question->type === 'scale' ? (int) $value : null,
                    'text_value' => $answered && $question->type === 'text' ? $value : null,
                ]);

                if ($answered && $question->hasOptions()) {
                    foreach ($question->options->whereIn('id', array_map('intval', (array) $value)) as $option) {
                        $answer->options()->create([
                            'option_id' => $option->id,
                            'option_text' => $token['options'][$option->id] ?? $option->text,
                        ]);
                    }
                }
            }

            return null;
        }, 3);
    }
}
