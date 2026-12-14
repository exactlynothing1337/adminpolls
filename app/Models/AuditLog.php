<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'datetime'];
    }

    /** Журнал только дополняется: средствами приложения запись не изменить и не удалить. */
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Записи журнала нельзя изменять.'));
        static::deleting(fn () => throw new LogicException('Записи журнала нельзя удалять.'));
    }
}
