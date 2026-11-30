<?php

namespace App\Models\Concerns;

use LogicException;

/** History rows can be inserted, never changed or removed (paper: Data integrity). */
trait Immutable
{
    public static function bootImmutable(): void
    {
        static::updating(function () {
            throw new LogicException(static::class . ' rows are read-only.');
        });
        static::deleting(function () {
            throw new LogicException(static::class . ' rows cannot be deleted.');
        });
    }
}
