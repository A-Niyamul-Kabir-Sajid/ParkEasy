<?php

declare(strict_types=1);

use App\Rules\QuarterHour;
use Illuminate\Support\Carbon;

it('passes for values on a 15-minute boundary', function (string $time): void {
    $rule = new QuarterHour;
    $failed = false;

    $rule->validate('start_time', $time, function () use (&$failed): void {
        $failed = true;
    });

    expect($failed)->toBeFalse();
})->with([
    'top of hour' => '08:00',
    'quarter past' => '08:15',
    'half past' => '08:30',
    'quarter to' => '08:45',
]);

it('fails for values off a 15-minute boundary', function (string $time): void {
    $rule = new QuarterHour;
    $failed = false;

    $rule->validate('start_time', $time, function () use (&$failed): void {
        $failed = true;
    });

    expect($failed)->toBeTrue();
})->with([
    'one minute past' => '08:01',
    'seven minutes past' => '08:07',
    'twenty minutes past' => '08:20',
    'forty minutes past' => '08:40',
]);

it('accepts full datetime strings as well as HH:MM', function (): void {
    $rule = new QuarterHour;
    $failed = false;

    $rule->validate('start_time', Carbon::now()->minute(45)->second(0)->format('Y-m-d\TH:i'), function () use (&$failed): void {
        $failed = true;
    });

    expect($failed)->toBeFalse();
});
