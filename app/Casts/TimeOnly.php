<?php

namespace App\Casts;

use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;

class TimeOnly implements CastsAttributes
{
    /**
     * Cast the stored value to a Carbon time instance.
     */
    public function get($model, string $key, $value, array $attributes): ?Carbon
    {
        if ($value === null) {
            return null;
        }

        return Carbon::parse($value);
    }

    /**
     * Prepare the value for storage.
     */
    public function set($model, string $key, $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return $value instanceof Carbon ? $value->format('H:i:s') : (string) $value;
    }
}
