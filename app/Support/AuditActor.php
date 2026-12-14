<?php

namespace App\Support;

use Closure;

/** Позволяет фоновым задачам писать в журнал от имени «system». */
class AuditActor
{
    public static ?string $override = null;

    public static function runAs(string $actor, Closure $callback): mixed
    {
        [$previous, self::$override] = [self::$override, $actor];

        try {
            return $callback();
        } finally {
            self::$override = $previous;
        }
    }
}
