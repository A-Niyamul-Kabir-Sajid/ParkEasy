<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows zero revenue for an owner with no lots', function (): void {
    $owner = User::factory()->asOwner()->create();

    $response = $this->actingAs($owner)->get(route('owner.dashboard'));

    $response->assertOk();
    $response->assertSee('&#2547;0.00', false);
    $response->assertSee('From 0 completed bookings.', false);
    $response->assertSee('Total lots', false);
});

it('links each recent lot name on the owner dashboard to its detail page', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create(['name' => 'Garage One']);

    $response = $this->actingAs($owner)->get(route('owner.dashboard'));

    $response->assertOk();
    $response->assertSee(
        '<a href="'.route('owner.parking-lots.show', $lot).'" class="font-medium underline">Garage One</a>',
        false,
    );
});

it('links the lot heading on the owner lot-bookings page to the lot detail page', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create(['name' => 'Garage Two']);

    $response = $this->actingAs($owner)->get(route('owner.parking-lots.bookings', $lot));

    $response->assertOk();
    $response->assertSee('href="'.route('owner.parking-lots.show', $lot).'"', false);
    $response->assertSee('View lot details', false);
});

it('sums lifetime revenue from completed bookings across all of the owner lots', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lotA = ParkingLot::factory()->forOwner($owner)->verified()->create(['hourly_rate' => '100.00']);
    $lotB = ParkingLot::factory()->forOwner($owner)->verified()->create(['hourly_rate' => '50.00']);

    $lotA->refresh();
    $lotB->refresh();

    // lotA: 2-hour booking → 200.00
    $startA = CarbonImmutable::now()->subDays(2)->setTime(9, 0);
    Booking::query()->create([
        'user_id' => User::factory()->asDriver()->create()->user_id,
        'space_id' => $lotA->spaces()->first()->space_id,
        'booking_date' => $startA->toDateString(),
        'start_time' => $startA,
        'end_time' => $startA->addHours(2),
        'total_fee' => 200.00,
        'status' => BookingStatus::Completed,
    ]);

    // lotB: 4-hour booking → 200.00
    $startB = CarbonImmutable::now()->subDay()->setTime(11, 0);
    Booking::query()->create([
        'user_id' => User::factory()->asDriver()->create()->user_id,
        'space_id' => $lotB->spaces()->first()->space_id,
        'booking_date' => $startB->toDateString(),
        'start_time' => $startB,
        'end_time' => $startB->addHours(4),
        'total_fee' => 200.00,
        'status' => BookingStatus::Completed,
    ]);

    $response = $this->actingAs($owner)->get(route('owner.dashboard'));

    $response->assertOk();
    $response->assertSee('&#2547;400.00', false);
    $response->assertSee('From 2 completed bookings.', false);
});

it('does not include cancelled or future-active bookings in lifetime revenue', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create(['hourly_rate' => '100.00']);
    $driver = User::factory()->asDriver()->create();

    $lot->refresh();
    $space = $lot->spaces()->first();

    $cancelledStart = CarbonImmutable::now()->subDay()->setTime(8, 0);
    Booking::query()->create([
        'user_id' => $driver->user_id,
        'space_id' => $space->space_id,
        'booking_date' => $cancelledStart->toDateString(),
        'start_time' => $cancelledStart,
        'end_time' => $cancelledStart->addHours(2),
        'total_fee' => 200.00,
        'status' => BookingStatus::Cancelled,
    ]);

    $futureStart = CarbonImmutable::now()->addDays(2)->setTime(8, 0);
    Booking::query()->create([
        'user_id' => $driver->user_id,
        'space_id' => $space->space_id,
        'booking_date' => $futureStart->toDateString(),
        'start_time' => $futureStart,
        'end_time' => $futureStart->addHours(2),
        'total_fee' => 200.00,
        'status' => BookingStatus::Active,
    ]);

    $response = $this->actingAs($owner)->get(route('owner.dashboard'));

    $response->assertOk();
    $response->assertSee('&#2547;0.00', false);
    $response->assertSee('From 0 completed bookings.', false);
    $response->assertSee('Upcoming bookings', false);
});

it('reports the count of upcoming active bookings for the owner lots', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create();
    $driver = User::factory()->asDriver()->create();

    $lot->refresh();
    $space = $lot->spaces()->first();

    foreach (range(1, 3) as $i) {
        $start = CarbonImmutable::now()->addDays($i)->setTime(10, 0);
        Booking::query()->create([
            'user_id' => $driver->user_id,
            'space_id' => $space->space_id,
            'booking_date' => $start->toDateString(),
            'start_time' => $start,
            'end_time' => $start->addHour(),
            'total_fee' => 100.00,
            'status' => BookingStatus::Active,
        ]);
    }

    $response = $this->actingAs($owner)->get(route('owner.dashboard'));

    $response->assertOk();
    $response->assertSee('Upcoming bookings', false);
    $response->assertSeeInOrder([
        'Upcoming bookings',
        '3',
    ], false);
});

it('forbids drivers and admins from viewing the owner dashboard', function (): void {
    $driver = User::factory()->asDriver()->create();
    $admin = User::factory()->asAdmin()->create();

    $this->actingAs($driver)->get(route('owner.dashboard'))->assertForbidden();
    $this->actingAs($admin)->get(route('owner.dashboard'))->assertForbidden();
});

it('does not include other owners bookings in the revenue snapshot', function (): void {
    $owner = User::factory()->asOwner()->create();
    $other = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($other)->verified()->create(['hourly_rate' => '100.00']);
    $driver = User::factory()->asDriver()->create();

    $lot->refresh();
    $space = $lot->spaces()->first();

    $start = CarbonImmutable::now()->subDay()->setTime(8, 0);
    Booking::query()->create([
        'user_id' => $driver->user_id,
        'space_id' => $space->space_id,
        'booking_date' => $start->toDateString(),
        'start_time' => $start,
        'end_time' => $start->addHours(5),
        'total_fee' => 500.00,
        'status' => BookingStatus::Completed,
    ]);

    $response = $this->actingAs($owner)->get(route('owner.dashboard'));

    $response->assertOk();
    $response->assertSee('&#2547;0.00', false);
});
