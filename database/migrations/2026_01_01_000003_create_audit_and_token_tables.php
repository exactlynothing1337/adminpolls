<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('actor', 64); // логин или «system»
            $t->string('ip', 45)->nullable();
            $t->string('action', 32);
            $t->string('entity_type', 32);
            $t->unsignedBigInteger('entity_id');
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->dateTime('created_at')->index();
            $t->index(['entity_type', 'entity_id']);
            $t->index(['actor', 'created_at']);
        });

        Schema::create('api_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('name', 64);
            $t->char('token_hash', 64)->unique();
            $t->dateTime('last_used_at')->nullable();
            $t->dateTime('revoked_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_tokens');
        Schema::dropIfExists('audit_logs');
    }
};
