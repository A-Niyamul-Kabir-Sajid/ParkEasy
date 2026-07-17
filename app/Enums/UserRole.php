<?php

namespace App\Enums;

enum UserRole: int
{
    case Admin = 10;
    case Owner = 20;
    case Driver = 30;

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

    public function dashboardRouteName(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Owner => 'owner.dashboard',
            self::Driver => 'driver.dashboard',
        };
    }
}
