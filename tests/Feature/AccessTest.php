<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        foreach (['/admin/polls', '/admin/categories', '/admin/audit', '/admin/tokens'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
        $this->post('/admin/categories', ['title' => 'Хак'])->assertRedirect('/admin/login');
        $this->assertDatabaseCount('categories', 0);
    }

    public function test_analyst_gets_403_on_every_mutating_route(): void
    {
        $poll = $this->poll();
        $link = $this->shortLink($poll);
        $p = "/admin/polls/{$poll->id}";
        $c = "/admin/categories/{$poll->category_id}";
        $routes = [
            ['post', '/admin/categories'], ['put', $c], ['delete', $c],
            ['post', '/admin/polls'], ['put', $p], ['delete', $p], ['post', "$p/copy"], ['post', "$p/status"],
            ['post', "$p/links"], ['patch', "$p/links/{$link->id}"], ['delete', "$p/links/{$link->id}"],
            ['post', '/admin/tokens'],
        ];
        $this->actingAs($this->user('analyst'));

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }
        $this->assertDatabaseCount('polls', 1);
        $this->assertNull($link->fresh()->deleted_at);
        $this->get($p)->assertOk();
        $this->get("$p/stats")->assertOk();
        $this->get('/admin/audit')->assertOk();
    }

    public function test_login_is_blocked_after_five_failures(): void
    {
        $this->user();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['login' => 'admin', 'password' => 'wrong']);
        }
        // Даже верный пароль не принимается до истечения блокировки.
        $this->post('/admin/login', ['login' => 'admin', 'password' => 'secret'])->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertStringContainsString('сек.', session('errors')->first('login'));

        $this->travel(61)->seconds();
        $this->post('/admin/login', ['login' => 'admin', 'password' => 'secret'])->assertRedirect('/admin/polls');
        $this->assertAuthenticated();
    }
}
