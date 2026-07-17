<?php

namespace App\Enums;

enum ParkingLotVerificationStatus: int
{
    case Pending = 10;
    case Verified = 20;
    case Rejected = 30;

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
