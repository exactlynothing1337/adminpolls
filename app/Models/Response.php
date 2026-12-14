<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Response extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'poll_id', 'short_link_id', 'form_token', 'ip', 'user_agent',
        'submitted_at', 'duration_seconds', 'is_suspicious',
    ];

    protected $attributes = ['is_excluded' => false];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'is_suspicious' => 'boolean', 'is_excluded' => 'boolean'];
    }

    public function link(): BelongsTo
    {
        return $this->belongsTo(ShortLink::class, 'short_link_id')->withTrashed();
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    /**
     * Общие фильтры списка, CSV и статистики. Даты «с — по» включительны
     * и понимаются в часовом поясе варианта.
     *
     * @param array{link?: mixed, from?: ?string, to?: ?string, suspicious?: mixed} $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $zone = config('polls.timezone');

        $query
            ->when($filters['link'] ?? null, fn (Builder $q, $id) => $q->where('responses.short_link_id', $id))
            ->when($filters['from'] ?? null, fn (Builder $q, $date) => $q->where(
                'responses.submitted_at', '>=', \Carbon\CarbonImmutable::parse($date, $zone)->startOfDay()->utc()))
            ->when($filters['to'] ?? null, fn (Builder $q, $date) => $q->where(
                'responses.submitted_at', '<', \Carbon\CarbonImmutable::parse($date, $zone)->startOfDay()->addDay()->utc()))
            ->when($filters['suspicious'] ?? null, fn (Builder $q) => $q->where('responses.is_suspicious', true));
    }
}
