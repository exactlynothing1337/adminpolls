<?php

namespace Tests\Feature;

use App\Models\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PassingTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_code_and_draft_give_404(): void
    {
        $this->get('/000000000000')->assertNotFound();
        $this->get('/'.$this->shortLink($this->poll('draft'))->code)->assertNotFound();
    }

    public function test_deleted_link_or_poll_give_410(): void
    {
        $link = $this->shortLink($this->poll());
        $link->is_active = false; // удаление проверяется раньше деактивации
        $link->save();
        $link->delete();
        $this->get('/'.$link->code)->assertStatus(410)->assertSee('Опрос больше не доступен');

        $other = $this->shortLink($this->poll());
        $other->poll->delete();
        $this->get('/'.$other->code)->assertStatus(410);
    }

    public function test_inactive_or_expired_link_gives_403_before_poll_state(): void
    {
        $link = $this->shortLink($this->poll('closed'));
        $link->is_active = false;
        $link->save();
        $this->get('/'.$link->code)->assertForbidden()->assertSee('Ссылка недействительна');

        $expired = $this->shortLink($this->poll(), ['expires_at' => now()->subMinute()]);
        $this->get('/'.$expired->code)->assertForbidden()->assertSee('Ссылка недействительна');
    }

    public function test_closed_or_not_started_poll_gives_403(): void
    {
        $this->get('/'.$this->shortLink($this->poll('closed'))->code)
            ->assertForbidden()->assertSee('Опрос не проводится');

        $future = $this->shortLink($this->poll('published', ['starts_at' => now()->addDay()]));
        $this->get('/'.$future->code)->assertForbidden()->assertSee('Начало:');
    }

    public function test_limit_is_never_exceeded(): void
    {
        $link = $this->shortLink($this->poll(), ['max_completions' => 1]);
        $second = $this->payload($link); // форма выдана до того, как лимит кончился

        $this->post('/'.$link->code, $this->payload($link))->assertRedirect();
        $this->defaultCookies = [];
        $this->post('/'.$link->code, $second)->assertForbidden()->assertSee('Лимит прохождений исчерпан');
        $this->assertDatabaseCount('responses', 1);
    }

    public function test_same_browser_cannot_pass_twice(): void
    {
        $link = $this->shortLink($this->poll());
        $response = $this->post('/'.$link->code, $this->payload($link));
        $response->assertRedirect('/'.$link->code)->assertCookie("passed_{$link->id}");

        $cookie = $response->getCookie("passed_{$link->id}")->getValue();
        $this->flushSession();
        $this->withCookie("passed_{$link->id}", $cookie)->get('/'.$link->code)
            ->assertOk()->assertSee('Вы уже прошли этот опрос');
        $this->withCookie("passed_{$link->id}", $cookie)->post('/'.$link->code, $this->payload($link))->assertOk();
        $this->assertDatabaseCount('responses', 1);
    }

    public function test_resubmitting_the_same_form_saves_once(): void
    {
        $link = $this->shortLink($this->poll(), ['max_completions' => 1]);
        $data = $this->payload($link);

        $this->post('/'.$link->code, $data)->assertRedirect();
        $this->post('/'.$link->code, $data)->assertRedirect();
        $this->assertDatabaseCount('responses', 1);
    }

    public function test_option_of_another_question_is_a_validation_error(): void
    {
        $link = $this->shortLink($this->poll());
        [$single, $multiple] = $link->poll->load('questions.options')->questions->all();
        $foreign = $multiple->options[0]->id;

        $this->post('/'.$link->code, $this->payload($link, [$single->id => $foreign]))
            ->assertRedirect('/'.$link->code)->assertSessionHasErrors("answers.{$single->id}");
        $this->postJson('/'.$link->code, $this->payload($link, [$single->id => $single->options[0]->id, 999999 => 1]))
            ->assertStatus(422)->assertJsonValidationErrors('answers');
        $this->assertDatabaseCount('responses', 0);
    }

    public function test_changing_option_text_keeps_old_answers(): void
    {
        $link = $this->shortLink($this->poll());
        $data = $this->payload($link);
        $option = $link->poll->questions()->first()->options()->first();
        $option->update(['text' => 'Переименован после выдачи формы']);

        $this->post('/'.$link->code, $data)->assertRedirect();

        $this->actingAs($this->user());
        $this->get("/admin/polls/{$link->poll_id}/responses")->assertSee('А')->assertDontSee('Переименован');
        $csv = $this->get("/admin/polls/{$link->poll_id}/responses/export")->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString(';А;', $csv);
        $this->assertStringNotContainsString('Переименован', $csv);
    }

    public function test_visits_are_counted_once_per_browser_window_and_fast_answers_are_suspicious(): void
    {
        $link = $this->shortLink($this->poll());
        $first = $this->get('/'.$link->code)->assertOk();
        $this->withCookie("visit_{$link->id}", $first->getCookie("visit_{$link->id}")->getValue())->get('/'.$link->code);
        $this->assertSame(1, (int) $link->fresh()->visits_count);

        $this->post('/'.$link->code, $this->payload($link));
        $this->assertTrue(Response::sole()->is_suspicious);
    }

    public function test_more_than_ten_submissions_per_minute_give_429(): void
    {
        $link = $this->shortLink($this->poll());
        for ($i = 0; $i < 10; $i++) {
            $this->post('/'.$link->code, [])->assertRedirect();
        }
        $this->post('/'.$link->code, [])->assertStatus(429);
    }
}
