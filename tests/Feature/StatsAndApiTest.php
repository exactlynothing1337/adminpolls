<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Services\FakeResponseGenerator;
use App\Services\StatsService;
use App\Support\Format;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StatsAndApiTest extends TestCase
{
    use RefreshDatabase;

    private function token(): string
    {
        $this->actingAs($this->user())->post('/admin/tokens', ['name' => 'CI']);
        $plain = session('plain_token');
        auth()->logout();

        return $plain;
    }

    public function test_largest_remainder_and_declension(): void
    {
        $this->assertSame([34, 33, 33], StatsService::largestRemainder([1, 1, 1]));
        $this->assertSame([26, 53, 13, 8], StatsService::largestRemainder([10, 20, 5, 3]));
        $this->assertSame([0, 0], StatsService::largestRemainder([0, 0]));
        $this->assertSame(['1 ответ', '3 ответа', '5 ответов', '21 ответ', '111 ответов'],
            array_map(Format::answers(...), [1, 3, 5, 21, 111]));
    }

    public function test_api_requires_valid_token(): void
    {
        $poll = $this->poll();
        $url = "/api/polls/{$poll->id}/stats";

        $this->getJson($url)->assertUnauthorized();
        $this->withToken('wrong')->getJson($url)->assertUnauthorized();

        $plain = $this->token();
        $this->assertDatabaseMissing('api_tokens', ['token_hash' => $plain]);
        $this->withToken($plain)->getJson($url)->assertOk();

        $this->actingAs($this->user())->delete('/admin/tokens/'.ApiToken::sole()->id);
        auth()->logout();
        $this->withToken($plain)->getJson($url)->assertUnauthorized();
    }

    public function test_api_returns_documented_structure_and_values(): void
    {
        $link = $this->shortLink($this->poll());
        [$single, , $scale] = $link->poll->load('questions.options')->questions->all();
        foreach ([[0, 2], [1, 4], [2, 5]] as [$option, $mark]) {
            $this->defaultCookies = [];
            $this->post('/'.$link->code, $this->payload($link, [
                $single->id => $single->options[$option]->id, $scale->id => $mark,
            ]));
        }

        $json = $this->withToken($this->token())->getJson("/api/polls/{$link->poll_id}/stats")->json();

        $this->assertSame(['id', 'title', 'status', 'responses_count'], array_keys($json['poll']));
        $this->assertSame(['id', 'type', 'text', 'answered', 'options'], array_keys($json['questions'][0]));
        $this->assertSame(['id', 'text', 'count', 'percent'], array_keys($json['questions'][0]['options'][0]));
        $this->assertSame(['id', 'type', 'text', 'answered', 'average', 'median', 'distribution'],
            array_keys($json['questions'][2]));
        $this->assertSame(3, $json['poll']['responses_count']);
        $this->assertSame([34, 33, 33], array_column($json['questions'][0]['options'], 'percent'));
        $this->assertSame(3.67, $json['questions'][2]['average']);
        $this->assertSame(4, $json['questions'][2]['median']);
        $this->assertSame(['1' => 0, '2' => 1, '3' => 0, '4' => 1, '5' => 1], $json['questions'][2]['distribution']);
    }

    public function test_api_returns_404_for_deleted_poll_and_429_over_limit(): void
    {
        $poll = $this->poll();
        $plain = $this->token();
        $this->withToken($plain)->getJson('/api/polls/999999/stats')->assertNotFound();
        $poll->delete();
        for ($i = 0; $i < 59; $i++) {
            $this->withToken($plain)->getJson("/api/polls/{$poll->id}/stats")->assertNotFound();
        }
        $this->withToken($plain)->getJson("/api/polls/{$poll->id}/stats")->assertStatus(429);
    }

    public function test_excluded_responses_are_not_counted_and_query_count_is_constant(): void
    {
        $poll = $this->poll();
        app(FakeResponseGenerator::class)->generate($poll, $this->shortLink($poll), 30);
        $poll->responses()->first()->forceFill(['is_excluded' => true])->save();

        DB::enableQueryLog();
        $stats = app(StatsService::class)->forPoll($poll->fresh());
        $small = count(DB::getQueryLog());
        $this->assertSame(29, $stats['total']);

        $big = $this->poll('published', ['questions' => array_merge($this->questions(), $this->questions())]);
        DB::flushQueryLog();
        app(StatsService::class)->forPoll($big->fresh());
        $this->assertCount($small, DB::getQueryLog());
    }
}
