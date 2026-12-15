<?php

namespace App\Console\Commands;

use App\Models\Poll;
use App\Services\FakeResponseGenerator;
use App\Services\PollService;
use App\Services\ShortLinkService;
use Illuminate\Console\Command;

class FakeResponses extends Command
{
    protected $signature = 'polls:fake-responses {poll : ID опроса} {count : количество прохождений}';

    protected $description = 'Генерирует корректные случайные ответы';

    public function handle(FakeResponseGenerator $generator, ShortLinkService $links, PollService $polls): int
    {
        $poll = Poll::find($this->argument('poll'));
        $count = filter_var($this->argument('count'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if (! $poll || $count === false || ! $polls->isPublishable($poll)) {
            $this->error('Нужен существующий опрос с корректными вопросами и положительное количество.');

            return self::FAILURE;
        }
        if ($poll->status === 'draft') {
            $this->error('У черновика не может быть ответов: сначала опубликуйте опрос.');

            return self::FAILURE;
        }

        $link = $poll->links()->where('title', 'Тестовые данные')->first()
            ?? $links->create($poll, ['title' => 'Тестовые данные']);
        $generator->generate($poll, $link, $count);
        $this->info("Создано прохождений: $count.");

        return self::SUCCESS;
    }
}
