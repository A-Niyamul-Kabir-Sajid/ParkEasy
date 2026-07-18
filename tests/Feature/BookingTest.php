<?php

use App\Enums\BookingStatus;
use App\Enums\ParkingLotVerificationStatus;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\ParkingLotHour;
use App\Models\User;
use App\Notifications\BookingConfirmedNotification;
use App\Notifications\BookingReceivedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

/**
 * Build the new (space_index, date, start_time, end_time) booking payload
 * anchored to a Carbon start.  The start is rounded DOWN to the previous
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
    ];
}

/**
 * Return a Carbon start that is at least 90 minutes in the future and on a
 * 15-minute boundary (rounded up).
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

    return $base;
}

it('blocks guests from the booking form', function (): void {
    $lot = ParkingLot::factory()->verified()->create();

    $this->get(route('driver.bookings.create', $lot))->assertRedirect(route('login'));
    $this->post(route('driver.bookings.store', $lot), [])->assertRedirect(route('login'));
});

it('blocks owners and admins from creating a booking', function (): void {
    $lot = ParkingLot::factory()->verified()->create();
    $owner = User::factory()->asOwner()->create();

    $this->actingAs($owner)
        ->get(route('driver.bookings.create', $lot))
        ->assertForbidden();

    $admin = User::factory()->asAdmin()->create();

    $this->actingAs($admin)
        ->get(route('driver.bookings.create', $lot))
        ->assertForbidden();
});

it('returns 404 when a driver tries to book an unverified lot', function (): void {
    $driver = User::factory()->asDriver()->create();
    $pending = ParkingLot::factory()->create(['verification_status' => ParkingLotVerificationStatus::Pending->value]);
    $rejected = ParkingLot::factory()->create(['verification_status' => ParkingLotVerificationStatus::Rejected->value]);

    $this->actingAs($driver)
        ->get(route('driver.bookings.create', $pending))
        ->assertNotFound();

    $this->actingAs($driver)
        ->get(route('driver.bookings.create', $rejected))
        ->assertNotFound();
});

it('renders the booking form for a driver on a verified lot', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create(['name' => 'Bookable Spot']);

    $this->actingAs($driver)
        ->get(route('driver.bookings.create', $lot))
        ->assertOk()
        ->assertSee('Book a spot')
        ->assertSee('Bookable Spot');
});

it('shows the unavailable page when no spots remain', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create(['total_capacity' => 5, 'available_spots' => 0]);

    $this->actingAs($driver)
        ->get(route('driver.bookings.create', $lot))
        ->assertOk()
        ->assertSee('No spots available right now');
});

it('creates a booking and decrements available spots', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create(['total_capacity' => 5, 'available_spots' => 5, 'hourly_rate' => 50]);

    $start = futureQuarterHourStart();

    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 180))
        ->assertRedirect();

    $booking = Booking::query()->where('driver_id', $driver->id)->first();

    expect($booking)->not->toBeNull();
    expect($booking->status)->toBe(BookingStatus::Active);
    expect((int) $booking->space_index)->toBe(1);
    expect($booking->hours())->toBe(3.0);
    expect($booking->totalCost())->toBe(150.0);

    $lot->refresh();

    expect((int) $lot->available_spots)->toBe(4);
});

it('sends a booking confirmation notification to the driver', function (): void {
    Notification::fake();

    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create(['total_capacity' => 5, 'available_spots' => 5, 'hourly_rate' => 50]);

    $start = futureQuarterHourStart();

    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 120))
        ->assertRedirect();

    Notification::assertSentTo(
        $driver,
        BookingConfirmedNotification::class,
        function (BookingConfirmedNotification $notification) use ($driver): bool {
            return $notification->booking->driver_id === $driver->id;
        },
    );
});

it('does not send the notification when booking creation fails', function (): void {
    Notification::fake();

    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    $payload = bookingPayload(Carbon::now()->subHour(), 60);

    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), $payload)
        ->assertSessionHasErrors(['start_time']);

    Notification::assertNothingSent();
});

it('sends a booking received notification to the lot owner', function (): void {
    Notification::fake();

    $owner = User::factory()->asOwner()->create();
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'total_capacity' => 5,
        'available_spots' => 5,
        'hourly_rate' => 50,
    ]);

    $start = futureQuarterHourStart();

    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 120))
        ->assertRedirect();

    Notification::assertSentTo(
        $owner,
        BookingReceivedNotification::class,
        function (BookingReceivedNotification $notification) use ($lot): bool {
            return $notification->booking->parking_lot_id === $lot->id;
        },
    );

    Notification::assertSentTo($driver, BookingConfirmedNotification::class);
});

it('rejects invalid booking input', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), [
            'space_index' => 1,
            'date' => 'not-a-date',
            'start_time' => 'not-a-date',
            'end_time' => 'not-a-date',
        ])
        ->assertRedirect(route('driver.bookings.create', $lot))
        ->assertSessionHasErrors(['date', 'start_time', 'end_time']);

    expect(Booking::count())->toBe(0);
});

it('rejects start_time in the past', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    $payload = bookingPayload(Carbon::now()->subHour(), 60);

    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), $payload)
        ->assertSessionHasErrors(['start_time']);

    expect(Booking::count())->toBe(0);
});

it('rejects bookings that are not on a 15-minute boundary', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    $start = Carbon::now()->addHours(2)->minute(7)->second(0);
    $end = $start->copy()->addHour();

    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), [
            'space_index' => 1,
            'date' => $start->toDateString(),
            'start_time' => $start->format('Y-m-d\TH:i'),
            'end_time' => $end->format('Y-m-d\TH:i'),
        ])
        ->assertSessionHasErrors(['start_time']);

    expect(Booking::count())->toBe(0);
});

it('rejects bookings shorter than 15 minutes', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    $start = futureQuarterHourStart();

    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 5))
        ->assertSessionHasErrors(['end_time']);

    expect(Booking::count())->toBe(0);
});

it('rejects bookings with a duration that is not a multiple of 15', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    $start = futureQuarterHourStart();

    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 20))
        ->assertSessionHasErrors(['end_time']);

    expect(Booking::count())->toBe(0);
});

it('rejects bookings on a closed date', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    $start = futureQuarterHourStart();

    ParkingLotHour::factory()->for($lot)->closed($start->toDateString())->create();

    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 60))
        ->assertSessionHasErrors();

    expect(Booking::count())->toBe(0);
});

it('rejects bookings outside operating hours', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create([
        'default_open_time' => '09:00:00',
        'default_close_time' => '18:00:00',
    ]);

    $start = futureQuarterHourStart();
    $date = $start->toDateString();

    $early = Carbon::parse($date.' 07:00');
    $earlyStart = $early->copy()->minute(0)->second(0);

    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), bookingPayload($earlyStart, 30))
        ->assertSessionHasErrors();

    expect(Booking::count())->toBe(0);
});

it('rejects bookings where end_time exceeds operating hours', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create([
        'default_open_time' => '09:00:00',
        'default_close_time' => '18:00:00',
    ]);

    $start = futureQuarterHourStart();
    $date = $start->toDateString();

    $lateStart = Carbon::parse($date.' 17:30');
    $payload = bookingPayload($lateStart, 60);

    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), $payload)
        ->assertSessionHasErrors(['end_time']);

    expect(Booking::count())->toBe(0);
});

it('rejects bookings on an invalid space_index', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create([
        'total_capacity' => 5,
        'available_spots' => 5,
    ]);

    $start = futureQuarterHourStart();

    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 60, 99))
        ->assertSessionHasErrors(['space_index']);

    expect(Booking::count())->toBe(0);
});

it('rejects bookings that overlap on the same space but allows sufficiently spaced bookings', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create([
        'hourly_rate' => 50,
        'total_capacity' => 5,
        'available_spots' => 5,
    ]);

    $start = futureQuarterHourStart();
    $date = $start->toDateString();

    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 60))
        ->assertRedirect();

    expect(Booking::count())->toBe(1);
    expect($lot->fresh()->available_spots)->toBe($lot->total_capacity - 1);

    $overlap = bookingPayload($start, 60, 1, 30);
    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), $overlap)
        ->assertSessionHasErrors(['start_time']);

    expect(Booking::count())->toBe(1);

    // Back-to-back (0 min gap) on the same space: blocked by the 15-minute
    // driver gap rule that applies across every space in the lot.
    $adjacent = bookingPayload($start, 60, 1, 60);
    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), $adjacent)
        ->assertSessionHasErrors(['start_time']);

    expect(Booking::count())->toBe(1);

    // Far enough (>= 15 min after the first booking ends) on the same space: ok.
    $laterSameSpace = bookingPayload($start, 60, 1, 75);
    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), $laterSameSpace)
        ->assertRedirect();

    expect(Booking::count())->toBe(2);

    // Parallel on a different space at the same time: blocked by the
    // 15-minute driver gap rule (any booking at the same lot).
    $otherSpace = bookingPayload($start, 60, 2);
    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), $otherSpace)
        ->assertSessionHasErrors(['start_time']);

    expect(Booking::count())->toBe(2);

    // Parallel on a different space at a safe distance: ok. Needs to be at
    // least 15 minutes after the previous same-driver booking at this lot
    // (`$laterSameSpace` ends at start + 135).
    $otherSpaceLater = bookingPayload($start, 60, 2, 150);
    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), $otherSpaceLater)
        ->assertRedirect();

    expect(Booking::count())->toBe(3);

    expect(Booking::all()->pluck('space_index')->sort()->values()->all())
        ->toBe([1, 1, 2]);
    $laterBooking = Booking::query()
        ->where('space_index', 1)
        ->where('start_time', Carbon::parse($laterSameSpace['start_time']))
        ->first();
    expect($laterBooking)->not->toBeNull();
    $this->assertSame(
        Carbon::parse($laterSameSpace['start_time'])->toIso8601String(),
        $laterBooking->start_time->toIso8601String(),
    );
});

it('rejects back-to-back bookings from the same driver on different spaces within 15 minutes', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create([
        'total_capacity' => 5,
        'available_spots' => 5,
    ]);

    $start = futureQuarterHourStart();

    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 60, 1))
        ->assertRedirect();

    expect(Booking::count())->toBe(1);

    // Same driver, different space, ends exactly 15 minutes after the first
    // booking ends — still inside the gap window, must be rejected.
    $backToBackOtherSpace = bookingPayload($start, 60, 2, 60);
    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), $backToBackOtherSpace)
        ->assertSessionHasErrors(['start_time']);

    expect(Booking::count())->toBe(1);

    // Same driver, different space, starts 15 minutes after the first booking
    // ends — outside the gap window, allowed.
    $afterGapOtherSpace = bookingPayload($start, 60, 2, 75);
    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), $afterGapOtherSpace)
        ->assertRedirect();

    expect(Booking::count())->toBe(2);
});

it('does not apply the driver gap rule across different lots', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lotA = ParkingLot::factory()->verified()->create([
        'total_capacity' => 5,
        'available_spots' => 5,
    ]);
    $lotB = ParkingLot::factory()->verified()->create([
        'total_capacity' => 5,
        'available_spots' => 5,
    ]);

    $start = futureQuarterHourStart();

    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lotA), bookingPayload($start, 60))
        ->assertRedirect();

    expect(Booking::count())->toBe(1);

    // The 15-minute gap only scopes to the same lot, so a different lot at the
    // same time is permitted.
    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lotB), bookingPayload($start, 60))
        ->assertRedirect();

    expect(Booking::count())->toBe(2);
});

it('applies the lot-wide 15-minute buffer across different drivers', function (): void {
    $alice = User::factory()->asDriver()->create();
    $bob = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create([
        'total_capacity' => 5,
        'available_spots' => 5,
    ]);

    $start = futureQuarterHourStart();

    $this->actingAs($alice)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 60, 1))
        ->assertRedirect();

    // Different driver, different space, same start time — overlapping the
    // 15-minute buffer enforced across every active booking on the lot.
    $this->actingAs($bob)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 60, 2))
        ->assertSessionHasErrors(['start_time']);

    expect(Booking::count())->toBe(1);

    // Bob can still book once he is at least 15 minutes away from Alice's
    // booking on a different space.
    $later = bookingPayload($start, 60, 2, 75);
    $this->actingAs($bob)
        ->post(route('driver.bookings.store', $lot), $later)
        ->assertRedirect();

    expect(Booking::count())->toBe(2);
});

it('does not apply the lot-wide 15-minute buffer to cancelled bookings', function (): void {
    $alice = User::factory()->asDriver()->create();
    $bob = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create([
        'total_capacity' => 5,
        'available_spots' => 5,
    ]);

    $start = futureQuarterHourStart();

    $this->actingAs($alice)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 60, 1))
        ->assertRedirect();

    Booking::query()->first()->update(['status' => BookingStatus::Cancelled->value]);

    // Cancelled bookings do not occupy a buffer slot, so Bob is free to
    // book the exact same window on a different space.
    $this->actingAs($bob)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 60, 2))
        ->assertRedirect();

    expect(Booking::count())->toBe(2);
});

it('lists only the driver\'s bookings on the my-bookings page', function (): void {
    $driver = User::factory()->asDriver()->create();
    $other = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    Booking::factory()->for($driver, 'driver')->for($lot, 'parkingLot')->create();
    Booking::factory()->for($other, 'driver')->for($lot, 'parkingLot')->create();

    $this->actingAs($driver)
        ->get(route('driver.bookings.index'))
        ->assertOk()
        ->assertViewIs('driver.bookings.index')
        ->assertViewHas('bookings', function ($bookings) use ($driver): bool {
            return $bookings->count() === 1 && (int) $bookings->first()->driver_id === $driver->id;
        });
});

it('shows the booking detail to its driver', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();
    $booking = Booking::factory()->for($driver, 'driver')->for($lot, 'parkingLot')->create();

    $this->actingAs($driver)
        ->get(route('driver.bookings.show', $booking))
        ->assertOk()
        ->assertViewIs('driver.bookings.show')
        ->assertViewHas('booking', $booking);
});

it('blocks another driver from viewing someone else\'s booking', function (): void {
    $driver = User::factory()->asDriver()->create();
    $other = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();
    $booking = Booking::factory()->for($other, 'driver')->for($lot, 'parkingLot')->create();

    $this->actingAs($driver)
        ->get(route('driver.bookings.show', $booking))
        ->assertForbidden();
});

it('cancels an active future booking and restores a spot', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    $start = futureQuarterHourStart();
    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 60))
        ->assertRedirect();

    $booking = Booking::where('driver_id', $driver->id)->first();
    $lot->refresh();
    $initialSpots = $lot->available_spots;

    $this->actingAs($driver)
        ->post(route('driver.bookings.cancel', $booking))
        ->assertRedirect();

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled);
    expect($lot->fresh()->available_spots)->toBe($initialSpots + 1);
});

it('refuses to cancel a booking that has already started', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    $start = Carbon::now()->subMinutes(15);
    $booking = Booking::factory()->for($driver, 'driver')->for($lot, 'parkingLot')->create([
        'space_index' => 1,
        'start_time' => $start,
        'end_time' => $start->copy()->addHour(),
        'status' => BookingStatus::Active,
    ]);

    $lot->refresh();
    $before = $lot->available_spots;

    $this->actingAs($driver)
        ->post(route('driver.bookings.cancel', $booking))
        ->assertForbidden();

    expect($booking->fresh()->status)->toBe(BookingStatus::Active);
    expect($lot->fresh()->available_spots)->toBe($before);
});
//
