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

    // Bulk owners/drivers are added on top of the curated accounts; the
    // contract is that the curated ones are present, not that they're the
    // only ones.
    expect(User::query()->where('email', 'admin@parkeasy.test')->count())->toBe(1);
    expect(User::query()->whereIn('email', ['owner.aisha@parkeasy.test', 'owner.tanvir@parkeasy.test'])->count())->toBe(2);
    expect(User::query()->whereIn('email', ['driver.rumi@parkeasy.test', 'driver.sabbir@parkeasy.test', 'driver.mehzabin@parkeasy.test'])->count())->toBe(3);
    expect(User::query()->where('role', UserRole::Owner->value)->count())->toBeGreaterThanOrEqual(2);
    expect(User::query()->where('role', UserRole::Driver->value)->count())->toBeGreaterThanOrEqual(3);
});

it('seeds at least one verified lot per curated owner', function (): void {
    $this->seed(DatabaseSeeder::class);

    // Only the curated demo owners are guaranteed a curated verified lot —
    // bulk owners get randomly distributed lots, which may or may not be
    // verified.
    $curatedOwnerEmails = ['owner.aisha@parkeasy.test', 'owner.tanvir@parkeasy.test'];

    foreach (User::query()->whereIn('email', $curatedOwnerEmails)->get() as $owner) {
        $verifiedCount = ParkingLot::query()
            ->whereBelongsTo($owner, 'owner')
            ->where('verification_status', ParkingLotVerificationStatus::Verified->value)
            ->count();

        expect($verifiedCount)->toBeGreaterThanOrEqual(1);
    }
});

it('creates a completed booking and a 5-star review for the primary driver', function (): void {
    $this->seed(DatabaseSeeder::class);

    $primary = User::query()->where('email', 'driver.rumi@parkeasy.test')->firstOrFail();

    $booking = Booking::query()
        ->whereBelongsTo($primary, 'driver')
        ->where('status', BookingStatus::Completed->value)
        ->first();

    expect($booking)->not->toBeNull();

    $review = Review::query()
        ->whereBelongsTo($primary, 'driver')
        ->first();

    expect($review)->not->toBeNull();
    expect((int) $review->rating)->toBe(5);
});

it('creates an active future booking for the upcoming driver', function (): void {
    $this->seed(DatabaseSeeder::class);

    $upcoming = User::query()->where('email', 'driver.sabbir@parkeasy.test')->firstOrFail();

    $booking = Booking::query()
        ->whereBelongsTo($upcoming, 'driver')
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

    // Curated accounts are still unique — re-running must not duplicate them.
    expect(User::query()->where('email', 'admin@parkeasy.test')->count())->toBe(1);
    expect(User::query()->whereIn('email', ['owner.aisha@parkeasy.test', 'owner.tanvir@parkeasy.test'])->count())->toBe(2);
    expect(User::query()->whereIn('email', ['driver.rumi@parkeasy.test', 'driver.sabbir@parkeasy.test', 'driver.mehzabin@parkeasy.test'])->count())->toBe(3);

    // The second pass is allowed to add a fresh wave of bulk data — assert
    // it grew but didn't collapse to a single wave.
    expect(User::query()->count())->toBeGreaterThan($firstCount);

    $primary = User::query()->where('email', 'driver.rumi@parkeasy.test')->firstOrFail();

    // Reviews are pinned to the unique (driver_id, parking_lot_id) pair, so
    // the curated review must remain exactly one.
    expect(Review::query()->whereBelongsTo($primary, 'driver')->count())->toBe(1);
});

it('seeds Bangladesh-only lots whose coordinates stay inside the country bounding box', function (): void {
    $this->seed(DatabaseSeeder::class);

    // The BD layer prefixes the per-run wave tag into the lot name (e.g.
    // "Cox's Bazar Garage bd2sgv0wn-001"), so we can fish out just the
    // Bangladesh lots without re-running the bounding-box math first.
    $bdLots = ParkingLot::query()
        ->where('name', 'like', '%bd%')
        ->get();

    // 8 divisions × 6 lots/division default → 48, but the seeder only
    // creates lots for divisions that resolve to a district this wave,
    // so we assert a generous lower bound instead of equality.
    expect($bdLots->count())->toBeGreaterThanOrEqual(8);

    $bdLots->each(function (ParkingLot $lot): void {
        expect((float) $lot->latitude)->toBeGreaterThanOrEqual(20.5);
        expect((float) $lot->latitude)->toBeLessThanOrEqual(26.6);
        expect((float) $lot->longitude)->toBeGreaterThanOrEqual(88.0);
        expect((float) $lot->longitude)->toBeLessThanOrEqual(92.7);
    });

    // BD lots tag their division in the description (e.g. "Chattogram
    // Division"), so confirm more than one division actually shipped this
    // wave rather than the rotation collapsing to a single district.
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
            $booked = Booking::query()
                ->where('parking_lot_id', $lot->id)
                ->where('status', BookingStatus::Active->value)
                ->where('start_time', '>=', now())
                ->count();

            $used = Booking::query()
                ->where('parking_lot_id', $lot->id)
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
