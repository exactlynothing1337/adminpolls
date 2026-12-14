<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['title'];

    protected function title(): Attribute
    {
        return Attribute::set(fn (string $value) => trim($value));
    }

    public function polls(): HasMany
    {
        return $this->hasMany(Poll::class);
    }
}
