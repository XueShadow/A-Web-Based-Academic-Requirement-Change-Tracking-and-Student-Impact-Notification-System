<?php

namespace App\Support;

use Carbon\Carbon;

/** The fields whose changes create a new requirement version. */
final class Fields
{
    public const TRACKED = ['description', 'instructions', 'deadline', 'submission_format', 'submission_method'];

    /** Normalize so "same value, different formatting" is not treated as a change. */
    public static function normalize(string $field, mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if ($field === 'deadline') {
            return Carbon::parse($value)->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        }
        $v = trim((string) $value);

        return $v === '' ? null : $v;
    }
}
