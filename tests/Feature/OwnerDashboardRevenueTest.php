<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows zero revenue for an owner with no lots', function (): void {
    $owner = User::factory()->asOwner()->create();

    $response = $this->actingAs($owner)->get(route('owner.dashboard'));

    $response->assertOk();
    $response->assertSee('&#2547;0.00', false);
    $response->assertSee('From 0 paid bookings.', false);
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

it('sums lifetime revenue from completed payments across all of the owner lots', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lotA = ParkingLot::factory()->forOwner($owner)->verified()->create(['hourly_rate' => '100.00']);
    $lotB = ParkingLot::factory()->forOwner($owner)->verified()->create(['hourly_rate' => '50.00']);

    $lotA->refresh();
    $lotB->refresh();

    $driver = User::factory()->asDriver()->create();

    // lotA: 200.00 paid
    Payment::factory()->create([
        'booking_id' => Booking::factory()->for($driver, 'driver')->create([
            'space_id' => $lotA->spaces()->first()->space_id,
        ])->booking_id,
        'amount' => 200.00,
        'status' => PaymentStatus::Completed->value,
    ]);

    // lotB: 200.00 paid
    Payment::factory()->create([
        'booking_id' => Booking::factory()->for($driver, 'driver')->create([
            'space_id' => $lotB->spaces()->first()->space_id,
        ])->booking_id,
        'amount' => 200.00,
        'status' => PaymentStatus::Completed->value,
    ]);

    $response = $this->actingAs($owner)->get(route('owner.dashboard'));

    $response->assertOk();
    $response->assertSee('&#2547;400.00', false);
    $response->assertSee('From 2 paid bookings.', false);
});

it('includes this-month revenue using the payment created_at timestamp', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create();
    $lot->refresh();
    $driver = User::factory()->asDriver()->create();
    $space = $lot->spaces()->first();

    $booking = Booking::factory()->for($driver, 'driver')->create([
        'space_id' => $space->space_id,
        'status' => BookingStatus::Active->value,
    ]);

    Payment::factory()->create([
        'booking_id' => $booking->booking_id,
        'amount' => 75.50,
        'status' => PaymentStatus::Completed->value,
        'created_at' => CarbonImmutable::now()->subDays(2),
        'updated_at' => CarbonImmutable::now()->subDays(2),
    ]);

    $response = $this->actingAs($owner)->get(route('owner.dashboard'));

    $response->assertOk();
    $response->assertSee('&#2547;75.50', false);
});

it('does not include payments outside this month in this-month revenue', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create();
    $lot->refresh();
    $driver = User::factory()->asDriver()->create();
    $space = $lot->spaces()->first();

    $oldBooking = Booking::factory()->for($driver, 'driver')->create([
        'space_id' => $space->space_id,
        'status' => BookingStatus::Active->value,
    ]);
    Payment::factory()->create([
        'booking_id' => $oldBooking->booking_id,
        'amount' => 999.00,
        'status' => PaymentStatus::Completed->value,
        'created_at' => CarbonImmutable::now()->subMonths(3),
        'updated_at' => CarbonImmutable::now()->subMonths(3),
    ]);

    $recentBooking = Booking::factory()->for($driver, 'driver')->create([
        'space_id' => $space->space_id,
        'status' => BookingStatus::Active->value,
    ]);
    Payment::factory()->create([
        'booking_id' => $recentBooking->booking_id,
        'amount' => 42.00,
        'status' => PaymentStatus::Completed->value,
        'created_at' => CarbonImmutable::now()->subDays(2),
        'updated_at' => CarbonImmutable::now()->subDays(2),
    ]);

    $response = $this->actingAs($owner)->get(route('owner.dashboard'));

    $response->assertOk();
    // Lifetime: both payments → 1,041.00 (with thousands separator).
    $response->assertSee('&#2547;1,041.00', false);
    // This month: only the 42.00 payment is within the current month.
    $response->assertSee('&#2547;42.00', false);
});

it('excludes pending, failed, and refunded payments from revenue', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create();
    $lot->refresh();
    $driver = User::factory()->asDriver()->create();
    $space = $lot->spaces()->first();

    foreach ([PaymentStatus::Pending, PaymentStatus::Failed, PaymentStatus::Refunded] as $status) {
        Payment::factory()->create([
            'booking_id' => Booking::factory()->for($driver, 'driver')->create([
                'space_id' => $space->space_id,
                'status' => BookingStatus::Active->value,
            ])->booking_id,
            'amount' => 500.00,
            'status' => $status->value,
        ]);
    }

    $response = $this->actingAs($owner)->get(route('owner.dashboard'));

    $response->assertOk();
    $response->assertSee('&#2547;0.00', false);
});

it('does not include unpaid bookings in lifetime revenue', function (): void {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create();
    $lot->refresh();
    $driver = User::factory()->asDriver()->create();
    $space = $lot->spaces()->first();

    // Completed booking with no payment — should not contribute.
    Booking::factory()->for($driver, 'driver')->completed()->create([
        'space_id' => $space->space_id,
        'total_fee' => 350.00,
    ]);

    // Cancelled future booking — should not contribute.
    Booking::factory()->for($driver, 'driver')->cancelled()->create([
        'space_id' => $space->space_id,
        'total_fee' => 250.00,
    ]);

    $response = $this->actingAs($owner)->get(route('owner.dashboard'));

    $response->assertOk();
    $response->assertSee('&#2547;0.00', false);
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

it('does not include other owners payments in the revenue snapshot', function (): void {
    $owner = User::factory()->asOwner()->create();
    $other = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($other)->verified()->create(['hourly_rate' => '100.00']);
    $driver = User::factory()->asDriver()->create();

    $lot->refresh();
    $space = $lot->spaces()->first();

    $booking = Booking::factory()->for($driver, 'driver')->create([
        'space_id' => $space->space_id,
    ]);
    Payment::factory()->create([
        'booking_id' => $booking->booking_id,
        'amount' => 500.00,
        'status' => PaymentStatus::Completed->value,
    ]);

    $response = $this->actingAs($owner)->get(route('owner.dashboard'));

    $response->assertOk();
    $response->assertSee('&#2547;0.00', false);
});
