<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Build the new (space_index, date, start_time, end_time) booking payload
 * anchored to a Carbon start. The start is rounded DOWN to the previous
 * 15-minute boundary, then optionally bumped forward by `$bumpMinutes`.
 *
 * @return array<string, mixed>
 */
function bookingPayload(Carbon $start, int $durationMinutes = 60, int $spaceIndex = 1, int $bumpMinutes = 0): array
{
    $minute = (int) $start->format('i');
    $rounded = (int) (floor($minute / 15) * 15);
    $start = $start->copy()->minute($rounded)->second(0);
    if ($bumpMinutes > 0) {
        $start->addMinutes($bumpMinutes);
    }
    $end = $start->copy()->addMinutes($durationMinutes);

    return [
        'space_index' => $spaceIndex,
        'date' => $start->toDateString(),
        'start_time' => $start->format('Y-m-d\TH:i'),
        'end_time' => $end->format('Y-m-d\TH:i'),
        'vehicle_id' => 'DH-K-11-2222',
    ];
}

/**
 * Return a Carbon start that is at least the given minutes ahead, on a
 * 15-minute boundary (rounded up), and safely inside a parking lot's
 * 06:00-23:00 operating window — wrapping into the next day at 06:00 if
 * the natural slot would land outside business hours.
 */
function futureQuarterHourStart(int $minimumMinutesAhead = 90): Carbon
{
    $base = Carbon::now()->addMinutes($minimumMinutesAhead)->startOfMinute()->second(0);
    $minute = (int) $base->format('i');
    $rounded = (int) (ceil($minute / 15) * 15);

    if ($rounded >= 60) {
        $base->addHour()->minute(0);
    } else {
        $base->minute($rounded);
    }

    // The default operating window is 06:00-23:00. A 60-min booking must
    // start no later than 22:00; we cap at 21:00 for safety.
    if ($base->hour >= 21) {
        $base->addDay()->setTime(6, 0, 0);
    } elseif ($base->hour < 6) {
        $base->setTime(6, 0, 0);
    }

    return $base;
}
