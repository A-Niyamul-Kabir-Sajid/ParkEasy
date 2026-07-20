<?php

declare(strict_types=1);

use App\Enums\BookingStatus;
use App\Enums\ParkingLotVerificationStatus;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('blocks guests from the slot grid endpoint', function (): void {
    $lot = ParkingLot::factory()->verified()->create();

    $this->getJson(route('driver.bookings.slots', [$lot, 'date' => Carbon::tomorrow()->toDateString()]))
        ->assertUnauthorized();
});

it('blocks owners and admins from the slot grid endpoint', function (): void {
    $lot = ParkingLot::factory()->verified()->create();

    $this->actingAs(User::factory()->asOwner()->create())
        ->getJson(route('driver.bookings.slots', [$lot, 'date' => Carbon::tomorrow()->toDateString()]))
        ->assertForbidden();

    $this->actingAs(User::factory()->asAdmin()->create())
        ->getJson(route('driver.bookings.slots', [$lot, 'date' => Carbon::tomorrow()->toDateString()]))
        ->assertForbidden();
});

it('returns 404 for unverified lots', function (): void {
    $lot = ParkingLot::factory()->create([
        'verification_status' => ParkingLotVerificationStatus::Pending->value,
    ]);
    $driver = User::factory()->asDriver()->create();

    $this->actingAs($driver)
        ->getJson(route('driver.bookings.slots', [$lot, 'date' => Carbon::tomorrow()->toDateString()]))
        ->assertNotFound();
});

it('returns the per-space grid with one slot per 15 minutes', function (): void {
    $lot = ParkingLot::factory()->verified()->create([
        'total_capacity' => 3,
    ]);

    $driver = User::factory()->asDriver()->create();
    $date = Carbon::tomorrow()->toDateString();

    $response = $this->actingAs($driver)
        ->getJson(route('driver.bookings.slots', [$lot, 'date' => $date]))
        ->assertOk()
        ->assertJsonPath('lot_id', $lot->lot_id)
        ->assertJsonPath('date', $date)
        ->assertJsonPath('is_open', true)
        ->assertJsonPath('open_time', '00:00')
        ->assertJsonPath('close_time', '23:45')
        ->assertJsonPath('space_count', 3)
        ->assertJsonPath('slot_minutes', 15);

    $slotsPerSpace = collect($response->json('spaces.0.slots'));
    expect($slotsPerSpace)->toHaveCount(96);

    $first = $slotsPerSpace->first();
    $last = $slotsPerSpace->last();

    expect($first['start'])->toBe(Carbon::tomorrow()->setTime(0, 0)->format('Y-m-d\TH:i'));
    expect($first['status'])->toBe('free');
    expect($last['start'])->toBe(Carbon::tomorrow()->setTime(23, 45)->format('Y-m-d\TH:i'));
});

it('marks slots as booked when an active booking covers them', function (): void {
    $lot = ParkingLot::factory()->verified()->create([
        'total_capacity' => 2,
    ]);
    $driver = User::factory()->asDriver()->create();

    $lot->refresh();
    $start = Carbon::tomorrow()->setTime(10, 0);

    Booking::factory()->for($driver, 'driver')->create([
        'space_id' => $lot->spaces()->first()->space_id,
        'start_time' => $start,
        'end_time' => $start->copy()->addHour(),
        'status' => BookingStatus::Active,
    ]);

    $response = $this->actingAs($driver)
        ->getJson(route('driver.bookings.slots', [$lot, 'date' => Carbon::tomorrow()->toDateString()]))
        ->assertOk();

    $space1 = collect($response->json('spaces.0.slots'));
    $space2 = collect($response->json('spaces.1.slots'));

    expect($space1->firstWhere('start', $start->format('Y-m-d\TH:i'))['status'])->toBe('booked');
    expect($space1->firstWhere('start', $start->copy()->addMinutes(45)->format('Y-m-d\TH:i'))['status'])->toBe('booked');
    expect($space1->firstWhere('start', $start->copy()->addHour()->format('Y-m-d\TH:i'))['status'])->toBe('free');
    expect($space2->firstWhere('start', $start->format('Y-m-d\TH:i'))['status'])->toBe('free');
});

it('validates the date parameter', function (): void {
    $lot = ParkingLot::factory()->verified()->create();
    $driver = User::factory()->asDriver()->create();

    $this->actingAs($driver)
        ->getJson(route('driver.bookings.slots', [$lot, 'date' => 'not-a-date']))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['date']);
});
