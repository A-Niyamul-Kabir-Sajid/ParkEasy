<?php

use App\Enums\BookingStatus;
use App\Enums\ParkingLotVerificationStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds one admin, two owners, and three drivers with deterministic accounts', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('role', UserRole::Admin->value)->count())->toBe(1);

    expect(User::query()->where('email', 'admin@parkeasy.test')->count())->toBe(1);
    expect(User::query()->whereIn('email', ['owner.aisha@parkeasy.test', 'owner.tanvir@parkeasy.test'])->count())->toBe(2);
    expect(User::query()->whereIn('email', ['driver.rumi@parkeasy.test', 'driver.sabbir@parkeasy.test', 'driver.mehzabin@parkeasy.test'])->count())->toBe(3);
    expect(User::query()->where('role', UserRole::Owner->value)->count())->toBeGreaterThanOrEqual(2);
    expect(User::query()->where('role', UserRole::Driver->value)->count())->toBeGreaterThanOrEqual(3);
});

it('seeds at least one verified lot per curated owner', function (): void {
    $this->seed(DatabaseSeeder::class);

    $curatedOwnerEmails = ['owner.aisha@parkeasy.test', 'owner.tanvir@parkeasy.test'];

    foreach (User::query()->whereIn('email', $curatedOwnerEmails)->get() as $owner) {
        $verifiedCount = ParkingLot::query()
            ->where('owner_id', $owner->user_id)
            ->where('verification_status', ParkingLotVerificationStatus::Verified->value)
            ->count();

        expect($verifiedCount)->toBeGreaterThanOrEqual(1);
    }
});

it('creates a completed booking and a 5-star review for the primary driver', function (): void {
    $this->seed(DatabaseSeeder::class);

    $primary = User::query()->where('email', 'driver.rumi@parkeasy.test')->firstOrFail();

    $booking = Booking::query()
        ->where('user_id', $primary->user_id)
        ->where('status', BookingStatus::Completed->value)
        ->first();

    expect($booking)->not->toBeNull();

    $review = Review::query()
        ->whereHas('booking', function ($q) use ($primary) {
            $q->where('user_id', $primary->user_id);
        })
        ->first();

    expect($review)->not->toBeNull();
    expect((int) $review->rating)->toBe(5);
});

it('creates an active future booking for the upcoming driver', function (): void {
    $this->seed(DatabaseSeeder::class);

    $upcoming = User::query()->where('email', 'driver.sabbir@parkeasy.test')->firstOrFail();

    $booking = Booking::query()
        ->where('user_id', $upcoming->user_id)
        ->where('status', BookingStatus::Active->value)
        ->first();

    expect($booking)->not->toBeNull();
    expect($booking->start_time->isFuture())->toBeTrue();
});

it('is idempotent for curated accounts and can be re-run to add another wave of bulk data', function (): void {
    $this->seed(DatabaseSeeder::class);
    $firstCount = User::query()->count();
    expect($firstCount)->toBeGreaterThanOrEqual(1 + 2 + 3);

    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('email', 'admin@parkeasy.test')->count())->toBe(1);
    expect(User::query()->whereIn('email', ['owner.aisha@parkeasy.test', 'owner.tanvir@parkeasy.test'])->count())->toBe(2);
    expect(User::query()->whereIn('email', ['driver.rumi@parkeasy.test', 'driver.sabbir@parkeasy.test', 'driver.mehzabin@parkeasy.test'])->count())->toBe(3);

    expect(User::query()->count())->toBeGreaterThan($firstCount);

    $primary = User::query()->where('email', 'driver.rumi@parkeasy.test')->firstOrFail();

    expect(Review::query()->whereHas('booking', function ($q) use ($primary) {
        $q->where('user_id', $primary->user_id);
    })->count())->toBe(1);
});

it('seeds Bangladesh-only lots whose coordinates stay inside the country bounding box', function (): void {
    $this->seed(DatabaseSeeder::class);

    $bdLots = ParkingLot::query()
        ->where('name', 'like', '%bd%')
        ->get();

    expect($bdLots->count())->toBeGreaterThanOrEqual(8);

    $bdLots->each(function (ParkingLot $lot): void {
        expect((float) $lot->latitude)->toBeGreaterThanOrEqual(20.5);
        expect((float) $lot->latitude)->toBeLessThanOrEqual(26.6);
        expect((float) $lot->longitude)->toBeGreaterThanOrEqual(88.0);
        expect((float) $lot->longitude)->toBeLessThanOrEqual(92.7);
    });

    $divisions = $bdLots
        ->map(fn (ParkingLot $lot): ?string => preg_match('/([A-Za-z]+)\s+Division\)/', (string) $lot->description, $m) ? $m[1] : null)
        ->filter()
        ->unique()
        ->values();

    expect($divisions->count())->toBeGreaterThan(1);
});

it('produces available_spots counts that are internally consistent for verified lots', function (): void {
    $this->seed(DatabaseSeeder::class);

    ParkingLot::query()
        ->where('verification_status', ParkingLotVerificationStatus::Verified->value)
        ->get()
        ->each(function (ParkingLot $lot): void {
            $spaceIds = $lot->spaces->pluck('space_id')->all();

            $booked = Booking::query()
                ->whereIn('space_id', $spaceIds)
                ->where('status', BookingStatus::Active->value)
                ->where('start_time', '>=', now())
                ->count();

            $used = Booking::query()
                ->whereIn('space_id', $spaceIds)
                ->whereIn('status', [
                    BookingStatus::Active->value,
                    BookingStatus::Completed->value,
                ])
                ->where('end_time', '>=', now())
                ->count();

            expect((int) $lot->available_spots)->toBeGreaterThanOrEqual(0);
            expect($booked)->toBeLessThanOrEqual((int) $lot->total_capacity);
            expect($used)->toBeLessThanOrEqual((int) $lot->total_capacity);
        });
});
