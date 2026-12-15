<?php

namespace Tests;

use App\Models\Category;
use App\Models\Poll;
use App\Models\ShortLink;
use App\Models\User;
use App\Services\FormToken;
use App\Services\PollService;
use App\Services\ShortLinkService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function user(string $role = 'admin'): User
    {
        $user = User::firstOrNew(['login' => $role]);
        $user->password = 'secret';
        $user->role = $role;
        $user->save();

        return $user;
    }

    protected function category(string $title = 'Спорт'): Category
    {
        return Category::firstOrCreate(['title' => $title]);
    }

    protected function questions(): array
    {
        return [
            ['type' => 'single', 'text' => 'Выбор одного', 'is_required' => 1,
                'options' => [['text' => 'А'], ['text' => 'Б'], ['text' => 'В']]],
            ['type' => 'multiple', 'text' => 'Выбор нескольких', 'is_required' => 0, 'min_choices' => 1,
                'max_choices' => 2, 'options' => [['text' => 'X'], ['text' => 'Y']]],
            ['type' => 'scale', 'text' => 'Оценка', 'is_required' => 0, 'scale_max' => 5],
            ['type' => 'text', 'text' => 'Комментарий', 'is_required' => 0],
        ];
    }

    protected function pollData(array $override = []): array
    {
        return $override + [
            'title' => 'Тестовый опрос', 'description' => 'Описание', 'category_id' => $this->category()->id,
            'starts_at' => null, 'ends_at' => null, 'questions' => $this->questions(),
        ];
    }

    protected function poll(string $status = 'published', array $override = []): Poll
    {
        $poll = app(PollService::class)->create($this->pollData($override));
        $poll->status = $status;
        $poll->save();

        return $poll->load('questions.options');
    }

    protected function shortLink(Poll $poll, array $data = []): ShortLink
    {
        return app(ShortLinkService::class)->create($poll, $data + ['title' => 'Ссылка']);
    }

    /** Корректные ответы на обязательный вопрос + токен, как после GET формы. */
    protected function payload(ShortLink $link, ?array $answers = null): array
    {
        $poll = $link->poll->load('questions.options');
        $first = $poll->questions[0];

        return [
            'form_token' => app(FormToken::class)->issue($link, $poll),
            'answers' => $answers ?? [$first->id => $first->options[0]->id],
        ];
    }
}
