<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShortLink extends Model
{
    use SoftDeletes;

    protected $fillable = ['title', 'max_completions', 'expires_at'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'is_active' => 'boolean', 'max_completions' => 'integer'];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class)->withTrashed();
    }

    public function responses(): HasMany
    {
        return $this->hasMany(Response::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function url(): string
    {
        return url($this->code);
    }

    /** Требует предварительного withCount('responses'). */
    public function statusLabel(): string
    {
        return match (true) {
            ! $this->is_active => 'неактивна',
            $this->isExpired() => 'истёк срок',
            $this->max_completions !== null && $this->responses_count >= $this->max_completions => 'лимит исчерпан',
            default => 'активна',
        };
    }
}
