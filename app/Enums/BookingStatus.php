<?php

namespace App\Enums;

enum BookingStatus: int
{
    case Active = 10;
    case Completed = 20;
    case Cancelled = 30;
    case PendingPayment = 40;

    /**
     * @return array<int, int>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): int => $case->value, self::cases());
    }

    /**
     * @return array<int, string>
     */
    public static function names(): array
    {
        return array_map(static fn (self $case): string => $case->name, self::cases());
    }
}
