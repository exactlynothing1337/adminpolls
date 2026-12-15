<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Option;
use App\Models\Poll;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class CategoryAndPollTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_title_is_unique_ignoring_case_and_spaces(): void
    {
        $this->category('Спорт');
        $this->actingAs($this->user())->post('/admin/categories', ['title' => '  спорт '])
            ->assertSessionHasErrors('title');
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_category_with_polls_including_deleted_cannot_be_removed(): void
    {
        $poll = $this->poll();
        $poll->delete();

        $this->actingAs($this->user())->delete("/admin/categories/{$poll->category_id}")
            ->assertSessionHas('error', fn ($m) => str_contains($m, ': 1'));
        $this->assertDatabaseHas('categories', ['id' => $poll->category_id]);
    }

    public function test_poll_is_created_as_draft_with_questions(): void
    {
        $this->actingAs($this->user())->post('/admin/polls', $this->pollData(['status' => 'published']))
            ->assertSessionHas('success');

        $this->assertSame('draft', Poll::sole()->status);
        $this->assertSame(4, Question::count());
        $this->assertSame(5, Option::count());
    }

    public function test_poll_creation_is_rolled_back_completely(): void
    {
        $data = $this->pollData();
        // Сбой на последнем варианте ответа, когда остальное уже вставлено.
        Option::creating(fn (Option $o) => $o->text === 'Y' ? throw new RuntimeException('boom') : null);

        $this->actingAs($this->user())->post('/admin/polls', $data)->assertStatus(500);

        $this->assertSame([0, 0, 0], [Poll::count(), Question::count(), Option::count()]);
    }

    public function test_validation_errors_point_to_the_exact_field_and_keep_input(): void
    {
        $questions = $this->questions();
        $questions[0]['options'][1]['text'] = 'а';

        $this->actingAs($this->user())->post('/admin/polls', $this->pollData(['questions' => $questions]))
            ->assertSessionHasErrors('questions.0.options.1.text')
            ->assertSessionHasInput('questions.1.text', 'Выбор нескольких');
        $this->assertDatabaseCount('polls', 0);
    }

    public function test_question_cannot_be_added_to_published_poll(): void
    {
        $poll = $this->poll();
        $questions = $poll->questions->map(fn ($q) => $q->toArray())->all();
        $questions[] = ['type' => 'text', 'text' => 'Лишний вопрос', 'is_required' => 1];

        $this->actingAs($this->user())
            ->put("/admin/polls/{$poll->id}", $this->pollData(['title' => 'Новый', 'questions' => $questions]))
            ->assertSessionHasErrors('questions');

        $this->assertSame(4, $poll->questions()->count());
        $this->assertSame('Тестовый опрос', $poll->fresh()->title);
    }

    public function test_texts_of_published_poll_can_be_edited_including_option_swap(): void
    {
        $poll = $this->poll();
        $questions = $poll->questions->map(fn ($q) => $q->toArray())->all();
        $questions[0]['options'][0]['text'] = 'Б';
        $questions[0]['options'][1]['text'] = 'А';

        $this->actingAs($this->user())
            ->put("/admin/polls/{$poll->id}", $this->pollData(['questions' => $questions]))
            ->assertSessionHasNoErrors();

        $this->assertSame(['Б', 'А', 'В'], $poll->questions()->first()->options->pluck('text')->all());
    }

    public function test_copy_gets_numbered_titles(): void
    {
        $poll = $this->poll();
        $this->shortLink($poll);
        $this->actingAs($this->user());
        $this->post("/admin/polls/{$poll->id}/copy");
        $this->post("/admin/polls/{$poll->id}/copy");

        $this->assertSame(['Тестовый опрос', 'Тестовый опрос (копия)', 'Тестовый опрос (копия 2)'],
            Poll::orderBy('id')->pluck('title')->all());
        $this->assertDatabaseCount('short_links', 1);
        $this->assertSame(12, Question::count());
    }

    public function test_closed_poll_with_past_end_date_cannot_be_republished(): void
    {
        $poll = $this->poll('closed', ['ends_at' => now()->subDay()]);

        $this->actingAs($this->user())->post("/admin/polls/{$poll->id}/status", ['status' => 'published'])
            ->assertSessionHasErrors('status');
        $this->assertSame('closed', $poll->fresh()->status);
    }

    public function test_scheduler_closes_and_publishes_polls_as_system(): void
    {
        $expired = $this->poll('published', ['ends_at' => now()->subMinute()]);
        $auto = $this->poll('draft', ['starts_at' => now()->subMinute(), 'auto_publish' => true]);

        $this->artisan('polls:auto-status')->assertSuccessful();

        $this->assertSame('closed', $expired->fresh()->status);
        $this->assertSame('published', $auto->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'actor' => 'system', 'entity_type' => 'Poll', 'entity_id' => $expired->id, 'action' => 'updated',
        ]);
    }

    public function test_audit_stores_only_changed_fields(): void
    {
        $category = Category::create(['title' => 'Старое']);
        $this->actingAs($this->user())->put("/admin/categories/{$category->id}", ['title' => 'Новое']);

        $log = \App\Models\AuditLog::sole();
        $this->assertSame(['title' => 'Старое'], $log->old_values);
        $this->assertSame(['title' => 'Новое'], $log->new_values);
        $this->expectException(\LogicException::class);
        $log->delete();
    }

    public function test_line_breaks_count_as_one_character_in_description(): void
    {
        $text = str_repeat("a\r\n", 999).'ab'; // 2000 символов с точки зрения пользователя

        $this->actingAs($this->user())->post('/admin/polls', $this->pollData(['description' => $text]))
            ->assertSessionHasNoErrors();
        $this->assertSame(2000, mb_strlen(Poll::sole()->description));
    }
}
