<?php

use App\Enums\BookingStatus;
use App\Enums\ParkingLotVerificationStatus;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\User;
use App\Services\ParkingLotAvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->service = app(ParkingLotAvailabilityService::class);
    $this->now = Carbon::parse('2026-07-15 12:00:00');
    Carbon::setTestNow($this->now);
});

afterEach(function (): void {
    Carbon::setTestNow();
});

it('returns total capacity when no bookings overlap', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'total_capacity' => 20,
        'available_spots' => 20,
    ]);

    expect($this->service->availableSpotsNow($lot, $this->now))->toBe(20);
});

it('subtracts active bookings that cover the current time', function (): void {
    $owner = User::factory()->asOwner()->create();
    $driver = User::factory()->asDriver()->create();

    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'total_capacity' => 10,
        'available_spots' => 7,
    ]);

    Booking::factory()->count(3)->create([
        'parking_lot_id' => $lot->id,
        'driver_id' => $driver->id,
        'start_time' => $this->now->copy()->subHour(),
        'end_time' => $this->now->copy()->addHour(),
        'status' => BookingStatus::Active->value,
    ]);

    expect($this->service->availableSpotsNow($lot, $this->now))->toBe(7);
});

it('ignores cancelled bookings even when their window covers now', function (): void {
    $owner = User::factory()->asOwner()->create();
    $driver = User::factory()->asDriver()->create();

    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'total_capacity' => 5,
        'available_spots' => 5,
    ]);

    Booking::factory()->count(4)->cancelled()->create([
        'parking_lot_id' => $lot->id,
        'driver_id' => $driver->id,
        'start_time' => $this->now->copy()->subHour(),
        'end_time' => $this->now->copy()->addHour(),
    ]);

    expect($this->service->availableSpotsNow($lot, $this->now))->toBe(5);
});

it('ignores future bookings that have not started yet', function (): void {
    $owner = User::factory()->asOwner()->create();
    $driver = User::factory()->asDriver()->create();

    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'total_capacity' => 8,
        'available_spots' => 8,
    ]);

    Booking::factory()->count(3)->create([
        'parking_lot_id' => $lot->id,
        'driver_id' => $driver->id,
        'start_time' => $this->now->copy()->addDay(),
        'end_time' => $this->now->copy()->addDay()->addHours(2),
        'status' => BookingStatus::Active->value,
    ]);

    expect($this->service->availableSpotsNow($lot, $this->now))->toBe(8);
});

it('clamps the answer between zero and total capacity', function (): void {
    $owner = User::factory()->asOwner()->create();
    $driver = User::factory()->asDriver()->create();

    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'total_capacity' => 3,
        'available_spots' => 0,
    ]);

    Booking::factory()->count(5)->create([
        'parking_lot_id' => $lot->id,
        'driver_id' => $driver->id,
        'start_time' => $this->now->copy()->subHour(),
        'end_time' => $this->now->copy()->addHour(),
        'status' => BookingStatus::Active->value,
    ]);

    expect($this->service->availableSpotsNow($lot, $this->now))->toBe(0);
});

it('uses the minimum of stored and live availability', function (): void {
    $owner = User::factory()->asOwner()->create();
    $driver = User::factory()->asDriver()->create();

    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'total_capacity' => 10,
        'available_spots' => 10,
    ]);

    Booking::factory()->count(1)->create([
        'parking_lot_id' => $lot->id,
        'driver_id' => $driver->id,
        'start_time' => $this->now->copy()->subHour(),
        'end_time' => $this->now->copy()->addHour(),
        'status' => BookingStatus::Active->value,
    ]);

    expect($this->service->availableSpotsNow($lot, $this->now))->toBe(9);
});

it('ignores stale stored available_spots and computes live availability instead', function (): void {
    $owner = User::factory()->asOwner()->create();
    $driver = User::factory()->asDriver()->create();

    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'total_capacity' => 5,
        'available_spots' => 0,
    ]);

    Booking::factory()->create([
        'parking_lot_id' => $lot->id,
        'driver_id' => $driver->id,
        'start_time' => $this->now->copy()->subHour(),
        'end_time' => $this->now->copy()->addHour(),
        'status' => BookingStatus::Active->value,
    ]);

    expect($lot->available_spots)->toBe(4);
});

it('returns 0 for pending and rejected lots without querying bookings', function (): void {
    $owner = User::factory()->asOwner()->create();

    $pending = ParkingLot::factory()->forOwner($owner)->create([
        'verification_status' => ParkingLotVerificationStatus::Pending->value,
        'total_capacity' => 10,
        'available_spots' => 5,
    ]);
    $rejected = ParkingLot::factory()->forOwner($owner)->rejected()->create([
        'total_capacity' => 10,
        'available_spots' => 5,
    ]);

    expect($this->service->availableSpotsNow($pending, $this->now))->toBe(0);
    expect($this->service->availableSpotsNow($rejected, $this->now))->toBe(0);
});

it('returns a keyed map from a batch of lots', function (): void {
    $owner = User::factory()->asOwner()->create();
    $driver = User::factory()->asDriver()->create();

    $a = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'total_capacity' => 4,
        'available_spots' => 4,
    ]);
    $b = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'total_capacity' => 6,
        'available_spots' => 6,
    ]);

    Booking::factory()->count(2)->create([
        'parking_lot_id' => $a->id,
        'driver_id' => $driver->id,
        'start_time' => $this->now->copy()->subHour(),
        'end_time' => $this->now->copy()->addHour(),
        'status' => BookingStatus::Active->value,
    ]);

    $map = $this->service->availableSpotsForMany(collect([$a, $b]), $this->now);

    expect($map)->toHaveKeys([$a->id, $b->id]);
    expect($map[$a->id])->toBe(2);
    expect($map[$b->id])->toBe(6);
});
