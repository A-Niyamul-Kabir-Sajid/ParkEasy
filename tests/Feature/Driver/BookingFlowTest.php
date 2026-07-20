<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\User;
use App\Notifications\BookingConfirmedNotification;
use App\Notifications\BookingReceivedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

function rawAvailableSpots(ParkingLot $lot): int
{
    return (int) DB::table('parking_lots')->where('lot_id', $lot->lot_id)->value('available_spots');
}

it('stages a pending-payment booking without decrementing the counter or sending notifications', function (): void {
    Notification::fake();

    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create(['available_spots' => 5]);

    $start = futureQuarterHourStart();

    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start))
        ->assertRedirect(route('driver.bookings.pay', Booking::query()->latest('booking_id')->first()));

    $booking = Booking::query()->where('user_id', $driver->user_id)->first();

    expect($booking)->not->toBeNull()
        ->and($booking->status)->toBe(BookingStatus::PendingPayment)
        ->and(rawAvailableSpots($lot))->toBe(5);

    Notification::assertNothingSent();
});

it('renders the pay page for a pending-payment booking', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create([
        'hourly_rate' => 80,
        'available_spots' => 5,
    ]);

    $start = futureQuarterHourStart();

    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 60))
        ->assertRedirect();

    $booking = Booking::query()->where('user_id', $driver->user_id)->firstOrFail();

    $this->actingAs($driver)
        ->get(route('driver.bookings.pay', $booking))
        ->assertOk()
        ->assertViewIs('driver.bookings.pay')
        ->assertViewHas('booking.booking_id', $booking->booking_id)
        ->assertViewHas('total', 80.0);
});

it('returns 404 when viewing the pay page for a booking that is not pending', function (): void {
    $driver = User::factory()->asDriver()->create();

    $activeBooking = Booking::factory()->for($driver, 'driver')->create([
        'status' => BookingStatus::Active->value,
        'start_time' => Carbon::now()->addHours(3),
    ]);
    $cancelledBooking = Booking::factory()->for($driver, 'driver')->cancelled()->create();
    $completedBooking = Booking::factory()->for($driver, 'driver')->completed()->create();

    $this->actingAs($driver)
        ->get(route('driver.bookings.pay', $activeBooking))
        ->assertNotFound();

    $this->actingAs($driver)
        ->get(route('driver.bookings.pay', $cancelledBooking))
        ->assertNotFound();

    $this->actingAs($driver)
        ->get(route('driver.bookings.pay', $completedBooking))
        ->assertNotFound();
});

it('confirms payment, flips status to active, decrements the counter, and dispatches both notifications', function (): void {
    Notification::fake();

    $owner = User::factory()->asOwner()->create();
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->forOwner($owner)->create(['available_spots' => 5]);

    $start = futureQuarterHourStart();

    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 60))
        ->assertRedirect();

    $booking = Booking::query()->where('user_id', $driver->user_id)->firstOrFail();
    expect($booking->status)->toBe(BookingStatus::PendingPayment)
        ->and(rawAvailableSpots($lot))->toBe(5);

    $this->actingAs($driver)
        ->post(route('driver.bookings.pay.store', $booking))
        ->assertRedirect(route('driver.bookings.show', $booking))
        ->assertSessionHas('status');

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Active)
        ->and(rawAvailableSpots($lot))->toBe(4);

    Notification::assertSentTo($driver, BookingConfirmedNotification::class);
    Notification::assertSentTo($owner, BookingReceivedNotification::class);
});

it('returns 404 when confirming payment on a non-pending booking', function (): void {
    $driver = User::factory()->asDriver()->create();

    $activeBooking = Booking::factory()->for($driver, 'driver')->create([
        'status' => BookingStatus::Active->value,
        'start_time' => Carbon::now()->addHours(3),
    ]);

    $this->actingAs($driver)
        ->post(route('driver.bookings.pay.store', $activeBooking))
        ->assertNotFound();

    expect($activeBooking->fresh()->status)->toBe(BookingStatus::Active);
});

it('cancels a pending-payment booking without touching the spot counter', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create(['available_spots' => 5]);

    $start = futureQuarterHourStart();

    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start))
        ->assertRedirect();

    $booking = Booking::query()->where('user_id', $driver->user_id)->firstOrFail();
    expect(rawAvailableSpots($lot))->toBe(5);

    $this->actingAs($driver)
        ->post(route('driver.bookings.cancel', $booking))
        ->assertRedirect(route('driver.bookings.show', $booking));

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Cancelled)
        ->and(rawAvailableSpots($lot))->toBe(5);
});

it('cancels an active booking and refunds the spot counter', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create(['available_spots' => 5]);

    $start = futureQuarterHourStart();

    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start))
        ->assertRedirect();

    $booking = Booking::query()->where('user_id', $driver->user_id)->firstOrFail();

    $this->actingAs($driver)
        ->post(route('driver.bookings.pay.store', $booking))
        ->assertRedirect();

    expect(rawAvailableSpots($lot))->toBe(4);

    $this->actingAs($driver)
        ->post(route('driver.bookings.cancel', $booking->fresh()))
        ->assertRedirect(route('driver.bookings.show', $booking));

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Cancelled)
        ->and(rawAvailableSpots($lot))->toBe(5);
});

it('forbids another driver from viewing or paying another driver\'s booking', function (): void {
    $owner = User::factory()->asOwner()->create();
    $booker = User::factory()->asDriver()->create();
    $intruder = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->forOwner($owner)->create();

    $this->actingAs($booker)
        ->post(route('driver.bookings.store', $lot), bookingPayload(futureQuarterHourStart()))
        ->assertRedirect();

    $booking = Booking::query()->where('user_id', $booker->user_id)->firstOrFail();

    $this->actingAs($intruder)
        ->get(route('driver.bookings.pay', $booking))
        ->assertForbidden();

    $this->actingAs($intruder)
        ->post(route('driver.bookings.pay.store', $booking))
        ->assertForbidden();
});

it('redirects guests to login when attempting to pay', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), bookingPayload(futureQuarterHourStart()))
        ->assertRedirect();

    $booking = Booking::query()->where('user_id', $driver->user_id)->firstOrFail();

    auth()->logout();

    $this->get(route('driver.bookings.pay', $booking))
        ->assertRedirect(route('login'));

    $this->post(route('driver.bookings.pay.store', $booking))
        ->assertRedirect(route('login'));
});

it('blocks creating an overlapping booking while another is still pending payment', function (): void {
    $driver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->verified()->create();

    $start = futureQuarterHourStart();

    $this->actingAs($driver)
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 60, 1))
        ->assertRedirect();

    // The lot-wide 15-minute buffer check fires before the per-space
    // overlap check, so back-to-back attempts (same or different spaces)
    // are rejected via the buffer rule attached to `start_time`.
    $this->actingAs($driver)
        ->from(route('driver.bookings.create', $lot))
        ->post(route('driver.bookings.store', $lot), bookingPayload($start, 60, 2))
        ->assertSessionHasErrors(['start_time']);

    expect(Booking::count())->toBe(1);
});
