<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('records a completed payment row when a driver confirms a booking payment', function (): void {
    $driver = User::factory()->asDriver()->create();
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'hourly_rate' => '80.00',
    ]);
    $lot->refresh();
    $space = $lot->spaces()->first();

    $start = Carbon::parse('2099-06-15 09:00:00');
    $end = $start->copy()->addHours(3);

    $booking = Booking::query()->create([
        'user_id' => $driver->user_id,
        'space_id' => $space->space_id,
        'booking_date' => $start->toDateString(),
        'start_time' => $start,
        'end_time' => $end,
        'total_fee' => 240.00,
        'status' => BookingStatus::PendingPayment,
    ]);

    expect(Payment::query()->where('booking_id', $booking->booking_id)->count())->toBe(0);

    $response = $this->actingAs($driver)->post(
        route('driver.bookings.pay.store', ['booking' => $booking->booking_id]),
    );

    $response->assertRedirect(route('driver.bookings.show', ['booking' => $booking->booking_id]));

    $payment = Payment::query()->where('booking_id', $booking->booking_id)->first();
    expect($payment)->not->toBeNull();
    expect($payment->status)->toBe(PaymentStatus::Completed);
    expect((float) $payment->amount)->toBe(240.0);
    expect($payment->payment_method)->toBe('cash');
    expect($payment->transaction_id)->toStartWith('PAY-');
});

it('decrements the lots available spots when the payment is confirmed', function (): void {
    $driver = User::factory()->asDriver()->create();
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'hourly_rate' => '50.00',
    ]);
    $lot->refresh();
    $space = $lot->spaces()->first();

    $start = Carbon::parse('2099-07-20 10:00:00');
    $booking = Booking::query()->create([
        'user_id' => $driver->user_id,
        'space_id' => $space->space_id,
        'booking_date' => $start->toDateString(),
        'start_time' => $start,
        'end_time' => $start->copy()->addHour(),
        'total_fee' => 50.00,
        'status' => BookingStatus::PendingPayment,
    ]);

    $before = (int) ParkingLot::query()->whereKey($lot->lot_id)->value('available_spots');

    $this->actingAs($driver)->post(
        route('driver.bookings.pay.store', ['booking' => $booking->booking_id]),
    )->assertRedirect();

    $after = (int) ParkingLot::query()->whereKey($lot->lot_id)->value('available_spots');

    expect($after)->toBe($before - 1);
    expect($booking->fresh()->status)->toBe(BookingStatus::Active);
});

it('does not record a payment when the driver is not authenticated', function (): void {
    $driver = User::factory()->asDriver()->create();
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create();
    $lot->refresh();
    $space = $lot->spaces()->first();

    $start = Carbon::parse('2099-08-01 09:00:00');
    $booking = Booking::query()->create([
        'user_id' => $driver->user_id,
        'space_id' => $space->space_id,
        'booking_date' => $start->toDateString(),
        'start_time' => $start,
        'end_time' => $start->copy()->addHours(2),
        'total_fee' => 100.00,
        'status' => BookingStatus::PendingPayment,
    ]);

    $this->post(
        route('driver.bookings.pay.store', ['booking' => $booking->booking_id]),
    )->assertRedirect(route('login'));

    expect(Payment::query()->count())->toBe(0);
});

it('forbids a different driver from confirming someone elses booking payment', function (): void {
    $owner = User::factory()->asOwner()->create();
    $bookingOwner = User::factory()->asDriver()->create();
    $otherDriver = User::factory()->asDriver()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create();
    $lot->refresh();
    $space = $lot->spaces()->first();

    $start = Carbon::parse('2099-08-05 09:00:00');
    $booking = Booking::query()->create([
        'user_id' => $bookingOwner->user_id,
        'space_id' => $space->space_id,
        'booking_date' => $start->toDateString(),
        'start_time' => $start,
        'end_time' => $start->copy()->addHours(2),
        'total_fee' => 100.00,
        'status' => BookingStatus::PendingPayment,
    ]);

    $this->actingAs($otherDriver)->post(
        route('driver.bookings.pay.store', ['booking' => $booking->booking_id]),
    )->assertForbidden();

    expect(Payment::query()->count())->toBe(0);
    expect($booking->fresh()->status)->toBe(BookingStatus::PendingPayment);
});
