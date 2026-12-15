<?php

namespace App\Console\Commands;

use App\Models\Poll;
use App\Services\PollService;
use App\Support\AuditActor;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

/** Дополнительная функция G: автопубликация и автозакрытие по расписанию. */
class PollsSchedule extends Command
{
    protected $signature = 'polls:auto-status';

    protected $description = 'Закрывает опросы с истёкшим периодом и публикует черновики с автопубликацией';

    public function handle(PollService $polls): int
    {
        [$closed, $published] = AuditActor::runAs('system', function () use ($polls) {
            $closed = $this->apply($polls, 'closed', Poll::where('status', 'published')->where('ends_at', '<=', now()));
            $published = $this->apply($polls, 'published', Poll::where('status', 'draft')
                ->where('auto_publish', true)
                ->where('starts_at', '<=', now())
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now())));

            return [$closed, $published];
        });

        $this->info("Закрыто: $closed, опубликовано: $published.");

        return self::SUCCESS;
    }

    private function apply(PollService $polls, string $status, $query): int
    {
        $done = 0;
        foreach ($query->get() as $poll) {
            try {
                $polls->changeStatus($poll, $status);
                $done++;
            } catch (ValidationException $e) {
                // Один неподходящий опрос не должен останавливать остальные.
                $this->warn("Опрос #{$poll->id}: ".$e->getMessage());
            }
        }

        return $done;
    }
}
