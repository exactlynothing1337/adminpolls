<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            // Без учёта регистра, но с учётом диакритики («е» и «ё» различаются).
            $t->string('title')->collation('utf8mb4_0900_as_ci')->unique();
            $t->timestamps();
        });

        Schema::create('polls', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->string('title')->index();
            $t->string('description', 2000);
            $t->enum('status', ['draft', 'published', 'closed'])->default('draft');
            $t->dateTime('starts_at')->nullable();
            $t->dateTime('ends_at')->nullable();
            $t->boolean('auto_publish')->default(false);
            $t->timestamps();
            $t->softDeletes();
            $t->index(['deleted_at', 'created_at']);
            $t->index(['status', 'ends_at']);
        });

        Schema::create('questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $t->enum('type', ['single', 'multiple', 'scale', 'text']);
            $t->string('text');
            $t->boolean('is_required')->default(true);
            $t->unsignedInteger('position');
            $t->unsignedTinyInteger('min_choices')->nullable();
            $t->unsignedTinyInteger('max_choices')->nullable();
            $t->unsignedTinyInteger('scale_max')->nullable();
            $t->timestamps();
            $t->index(['poll_id', 'position']);
        });

        Schema::create('options', function (Blueprint $t) {
            $t->id();
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->string('text', 128)->collation('utf8mb4_0900_as_ci');
            $t->unsignedTinyInteger('position');
            $t->timestamps();
            $t->unique(['question_id', 'text']);
        });
    }

    public function down(): void
    {
        foreach (['options', 'questions', 'polls', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
