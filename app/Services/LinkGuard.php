<?php

namespace App\Services;

use App\Models\ShortLink;

/** Проверки доступа к опросу строго в порядке таблицы из п. 5. */
class LinkGuard
{
    /**
     * @return array{status: int, view: string, data: array}|null null — можно показывать форму
     */
    public function check(?ShortLink $link, bool $alreadyPassed): ?array
    {
        $poll = $link?->poll;
        $stop = fn (int $status, string $message, array $data = []) => [
            'status' => $status, 'view' => 'public.message', 'data' => ['message' => $message] + $data,
        ];

        if (! $link || $poll->status === 'draft') {
            return ['status' => 404, 'view' => 'errors.404', 'data' => []];
        }
        if ($link->trashed() || $poll->trashed()) {
            return $stop(410, 'Опрос больше не доступен');
        }
        if (! $link->is_active || $link->isExpired()) {
            return $stop(403, 'Ссылка недействительна');
        }
        $notStarted = $poll->starts_at?->isFuture() ?? false;
        if ($poll->status === 'closed' || $notStarted || ($poll->ends_at?->isPast() ?? false)) {
            return $stop(403, 'Опрос не проводится', [
                'startsAt' => $poll->status !== 'closed' && $notStarted ? $poll->starts_at : null,
            ]);
        }
        if ($link->max_completions !== null && $link->responses()->count() >= $link->max_completions) {
            return $stop(403, 'Лимит прохождений исчерпан');
        }
        if ($alreadyPassed) {
            return $stop(200, 'Вы уже прошли этот опрос');
        }

        return null;
    }
}
