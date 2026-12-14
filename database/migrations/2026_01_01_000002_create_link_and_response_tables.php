<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('short_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('poll_id')->constrained()->restrictOnDelete();
            $t->char('code', 12)->charset('ascii')->collation('ascii_bin')->unique();
            $t->string('title', 64);
            $t->unsignedInteger('max_completions')->nullable();
            $t->dateTime('expires_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedBigInteger('visits_count')->default(0);
            $t->timestamps();
            // Мягкое удаление: код остаётся занят, ответы сохраняют ссылку.
            $t->softDeletes();
        });

        Schema::create('responses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('poll_id')->constrained()->restrictOnDelete();
            $t->foreignId('short_link_id')->constrained()->restrictOnDelete();
            $t->uuid('form_token')->unique();
            $t->string('ip', 45);
            $t->string('user_agent', 1000);
            $t->dateTime('submitted_at');
            $t->unsignedInteger('duration_seconds');
            $t->boolean('is_suspicious')->default(false);
            $t->boolean('is_excluded')->default(false);
            $t->index(['poll_id', 'submitted_at']);
            $t->index(['poll_id', 'is_excluded', 'short_link_id', 'submitted_at'], 'responses_stats_index');
        });

        Schema::create('answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('response_id')->constrained()->cascadeOnDelete();
            $t->foreignId('question_id')->constrained()->restrictOnDelete();
            $t->string('question_text'); // снимок: что видел пользователь
            $t->boolean('is_answered');
            $t->unsignedTinyInteger('scale_value')->nullable();
            $t->string('text_value', 500)->nullable();
            $t->unique(['response_id', 'question_id']);
            $t->index(['question_id', 'scale_value']);
        });

        Schema::create('answer_options', function (Blueprint $t) {
            $t->foreignId('answer_id')->constrained()->cascadeOnDelete();
            $t->foreignId('option_id')->constrained()->restrictOnDelete();
            $t->string('option_text', 128); // снимок
            $t->primary(['answer_id', 'option_id']);
        });
    }

    public function down(): void
    {
        foreach (['answer_options', 'answers', 'responses', 'short_links'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
