<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Support\AuditActor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/** Единая точка записи журнала для всех изменяющих действий. */
class AuditObserver
{
    private const HIDDEN = ['id', 'created_at', 'updated_at', 'token_hash', 'password', 'remember_token', 'visits_count', 'last_used_at'];

    public function created(Model $model): void
    {
        $this->write($model, 'created', null, Arr::except($model->getAttributes(), self::HIDDEN));
    }

    public function updated(Model $model): void
    {
        $new = Arr::except($model->getChanges(), self::HIDDEN);

        if ($new !== []) {
            $old = [];
            foreach (array_keys($new) as $key) {
                $old[$key] = $model->getRawOriginal($key);
            }
            $this->write($model, 'updated', $old, $new);
        }
    }

    public function deleted(Model $model): void
    {
        $this->write($model, 'deleted', Arr::except($model->getAttributes(), self::HIDDEN), null);
    }

    private function write(Model $model, string $action, ?array $old, ?array $new): void
    {
        $user = AuditActor::$override === null ? auth()->user() : null;
        $actor = AuditActor::$override ?? $user?->login;

        // Сидер и анонимное прохождение — не действия админ-панели.
        if ($actor === null) {
            return;
        }

        AuditLog::create([
            'user_id' => $user?->id,
            'actor' => $actor,
            'ip' => $user ? request()->ip() : null,
            'action' => $action,
            'entity_type' => class_basename($model),
            'entity_id' => $model->getKey(),
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }
}
