<?php

use App\Enums\BookingStatus;
use App\Enums\ParkingLotVerificationStatus;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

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

it('stages a pending-payment booking without decrementing counter', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create([
        'total_capacity' => 5,
        'available_spots' => 5,
        'hourly_rate' => 50,
    ]);
    $start = futureQuarterHourStart();

    $response = $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 180));

    $booking = Booking::query()->where('user_id', $driver->user_id)->first();

    expect($booking)->not->toBeNull();
    expect($booking->status)->toBe(BookingStatus::PendingPayment);
    expect((int) $booking->space->space_number)->toBe(1);
    expect($booking->hours())->toBe(3.0);
    expect($booking->totalCost())->toBe(150.0);

    expect((int) $lot->fresh()->available_spots)->toBe(5);

    $response->assertRedirect(route('driver.bookings.pay', $booking));
});

it('does not send the notification on the initial booking POST', function (): void {
    Notification::fake();

    $driver = User::factory()->asDriver()->create();
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'total_capacity' => 5,
        'available_spots' => 5,
        'hourly_rate' => 50,
    ]);
    $start = futureQuarterHourStart();

    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 120));

    Notification::assertNothingSent();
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

it('rejects overlapping bookings on the same space even when one is still pending payment', function (): void {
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
    expect($lot->fresh()->available_spots)->toBe($lot->total_capacity);

    $overlap = bookingPayload($start, 60, 1, 30);
    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), $overlap)
        ->assertSessionHasErrors(['start_time']);

    expect(Booking::count())->toBe(1);

    $adjacent = bookingPayload($start, 60, 1, 60);
    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), $adjacent)
        ->assertSessionHasErrors(['start_time']);

    expect(Booking::count())->toBe(1);

    $first = Booking::query()->first();
    $this->actingAs($driver)
        ->post(route('driver.bookings.pay.store', $first))
        ->assertRedirect();

    expect($first->fresh()->status)->toBe(BookingStatus::Active);
    expect($lot->fresh()->available_spots)->toBe($lot->total_capacity - 1);

    $laterSameSpace = bookingPayload($start, 60, 1, 75);
    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), $laterSameSpace)
        ->assertRedirect();

    expect(Booking::count())->toBe(2);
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

    $this->actingAs($driver)
        ->post(route('driver.bookings.pay.store', Booking::query()->first()))
        ->assertRedirect();

    $backToBackOtherSpace = bookingPayload($start, 60, 2, 60);
    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), $backToBackOtherSpace)
        ->assertSessionHasErrors(['start_time']);

    expect(Booking::count())->toBe(1);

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

    $this->actingAs($alice)
        ->post(route('driver.bookings.pay.store', Booking::query()->first()))
        ->assertRedirect();

    $this->actingAs($bob)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 60, 2))
        ->assertSessionHasErrors(['start_time']);

    expect(Booking::count())->toBe(1);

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

    $this->actingAs($bob)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 60, 2))
        ->assertRedirect();

    expect(Booking::count())->toBe(2);
});

it('lists only the driver\'s bookings on the my-bookings page', function (): void {
    $driver = User::factory()->asDriver()->create();
    $other = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    $lot->refresh();
    Booking::factory()->for($driver, 'driver')->create(['space_id' => $lot->spaces()->first()->space_id]);
    Booking::factory()->for($other, 'driver')->create(['space_id' => $lot->spaces()->first()->space_id]);

    $this->actingAs($driver)
        ->get(route('driver.bookings.index'))
        ->assertOk()
        ->assertViewIs('driver.bookings.index')
        ->assertViewHas('bookings', function ($bookings) use ($driver): bool {
            return $bookings->count() === 1 && (int) $bookings->first()->user_id === $driver->user_id;
        });
});

it('shows the booking detail to its driver', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    $lot->refresh();
    $booking = Booking::factory()->for($driver, 'driver')->create([
        'space_id' => $lot->spaces()->first()->space_id,
    ]);

    $this->actingAs($driver)
        ->get(route('driver.bookings.show', $booking))
        ->assertOk()
        ->assertViewIs('driver.bookings.show')
        ->assertViewHas('booking', $booking);
});

it('returns can_review metadata for completed bookings in the bookings JSON response', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    $booking = Booking::factory()->completed()->create([
        'user_id' => $driver->user_id,
        'space_id' => $lot->spaces()->first()->space_id,
    ]);

    $this->actingAs($driver)
        ->getJson(route('driver.bookings.index', ['page' => 1]))
        ->assertOk()
        ->assertJsonFragment([
            'can_review' => true,
            'review_url' => route('driver.reviews.create', $lot),
            'status' => BookingStatus::Completed->name,
        ]);
});

it('shows the review button for completed and unreviewed bookings on the bookings index', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    Booking::factory()->completed()->create([
        'user_id' => $driver->user_id,
        'space_id' => $lot->spaces()->first()->space_id,
    ]);

    $this->actingAs($driver)
        ->get(route('driver.bookings.index'))
        ->assertOk()
        ->assertSee(route('driver.reviews.create', $lot));
});

it('shows a disabled review button for active bookings on the bookings index', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    Booking::factory()->create([
        'user_id' => $driver->user_id,
        'space_id' => $lot->spaces()->first()->space_id,
        'status' => BookingStatus::Active,
    ]);

    $this->actingAs($driver)
        ->get(route('driver.bookings.index'))
        ->assertOk()
        ->assertSee('Review')
        ->assertSee('disabled')
        ->assertDontSee(route('driver.reviews.create', $lot));
});

it('blocks another driver from viewing someone else\'s booking', function (): void {
    $driver = User::factory()->asDriver()->create();
    $other = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    $lot->refresh();
    $booking = Booking::factory()->for($other, 'driver')->create([
        'space_id' => $lot->spaces()->first()->space_id,
    ]);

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

    $booking = Booking::where('user_id', $driver->user_id)->first();

    $this->actingAs($driver)
        ->post(route('driver.bookings.pay.store', $booking))
        ->assertRedirect();

    $lot->refresh();
    $spotsAfterPay = $lot->available_spots;

    $this->actingAs($driver)
        ->post(route('driver.bookings.cancel', $booking))
        ->assertRedirect();

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled);
    expect($lot->fresh()->available_spots)->toBe($spotsAfterPay + 1);
});

it('cancels a pending-payment booking without touching the spot counter', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create([
        'total_capacity' => 5,
        'available_spots' => 5,
    ]);
    $start = futureQuarterHourStart();

    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 60))
        ->assertRedirect();

    $booking = Booking::where('user_id', $driver->user_id)->first();
    expect($booking->status)->toBe(BookingStatus::PendingPayment);

    $initialSpots = $lot->fresh()->available_spots;
    expect($initialSpots)->toBe(5);

    $this->actingAs($driver)
        ->post(route('driver.bookings.cancel', $booking))
        ->assertRedirect();

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled);
    expect($lot->fresh()->available_spots)->toBe($initialSpots);
});

it('refuses to cancel a booking that has already started', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    $start = Carbon::now()->subMinutes(15);

    $lot->refresh();
    $booking = Booking::factory()->for($driver, 'driver')->create([
        'space_id' => $lot->spaces()->first()->space_id,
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

it('debugs booking authorization IDs', function (): void {
    $driver = User::factory()->asDriver()->create();
    $other = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    $lot->refresh();
    $booking = Booking::factory()->for($other, 'driver')->create([
        'space_id' => $lot->spaces()->first()->space_id,
    ]);

    dump('Driver user_id: '.$driver->user_id);
    dump('Other user_id: '.$other->user_id);
    dump('Booking user_id: '.$booking->user_id);
    dump('Booking driver relation: '.($booking->driver ? $booking->driver->user_id : 'null'));
    dump('Driver isDriver(): '.($driver->isDriver() ? 'true' : 'false'));
    dump('Booking policy view check: '.(Gate::forUser($driver)->allows('view', $booking) ? 'true' : 'false'));
});
