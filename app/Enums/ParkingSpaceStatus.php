<?php

namespace App\Enums;

enum ParkingSpaceStatus: int
{
    case Open = 10;
    case Maintenance = 20;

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

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Maintenance => 'Maintenance',
        };
    }
}
