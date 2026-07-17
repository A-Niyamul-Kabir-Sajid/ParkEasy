<?php

namespace App\Rules;

use App\Models\ParkingLot;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Carbon;

/**
 * Validates that the value (a datetime) falls within the lot's operating window
 * for its date, taking per-date overrides into account.
 */
class WithinOperatingHours implements ValidationRule
{
    public function __construct(
        private readonly int $parkingLotId,
        private readonly string $dateField = 'date',
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        try {
            $moment = Carbon::parse((string) $value);
        } catch (\Throwable) {
            // The QuarterHour rule (or 'date' rule) will surface the format error.
            return;
        }

        $lot = ParkingLot::query()->find($this->parkingLotId);
        if ($lot === null) {
            return;
        }

        $date = $this->resolveDate($moment);

        if (! $lot->isOpenOn($date)) {
            $fail('The lot is closed on :date.');

            return;
        }

        $window = $lot->operatingWindowFor($date);
        if ($window === null) {
            $fail('The lot is closed on :date.');

            return;
        }

        [$open, $close] = $window;

        if ($moment->lt($open) || $moment->gt($close)) {
            $fail('The :attribute must be between '.self::fmt($open).' and '.self::fmt($close).' for the selected date.');
        }
    }

    private function resolveDate(Carbon $moment): Carbon
    {
        $raw = $this->data[$this->dateField] ?? null;
        if (is_string($raw) && $raw !== '') {
            try {
                return Carbon::parse($raw);
            } catch (\Throwable) {
                // Fall through to the moment's own date.
            }
        }

        return $moment->copy()->startOfDay();
    }

    /** @var array<string, mixed> */
    private array $data = [];

    public function setData(array $data): void
    {
        $this->data = $data;
    }

    private static function fmt(Carbon $moment): string
    {
        return $moment->format('H:i');
    }
}
