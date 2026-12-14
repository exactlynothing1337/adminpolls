<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Poll extends Model
{
    use SoftDeletes;

    public const STATUSES = ['draft' => 'Черновик', 'published' => 'Опубликован', 'closed' => 'Закрыт'];

    // status намеренно не входит в fillable: меняется только через PollService.
    protected $fillable = ['category_id', 'title', 'description', 'starts_at', 'ends_at', 'auto_publish'];

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'auto_publish' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position')->orderBy('id');
    }

    public function links(): HasMany
    {
        return $this->hasMany(ShortLink::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(Response::class);
    }
}
