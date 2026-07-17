<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Carbon;

/**
 * Ensures the value is a 15-minute interval (minute ∈ {0,15,30,45}, seconds = 0).
 *
 * Accepts any string parseable by Carbon, or a Carbon/DateTimeInterface.
 */
class QuarterHour implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        try {
            $carbon = $value instanceof \DateTimeInterface
                ? Carbon::instance($value)
                : Carbon::parse((string) $value);
        } catch (\Throwable) {
            $fail('The :attribute must be a valid datetime on a 15-minute interval.');

            return;
        }

        $minute = (int) $carbon->format('i');
        $second = (int) $carbon->format('s');

        if (! in_array($minute, [0, 15, 30, 45], true) || $second !== 0) {
            $fail('The :attribute must align to a 15-minute interval (e.g. 09:00, 09:15, 09:30, 09:45).');
        }
    }
}
