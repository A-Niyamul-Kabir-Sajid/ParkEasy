<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\ParkingLotVerificationStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\Review;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seed the application's database with a realistic demo dataset.
 *
 * Uses plain Eloquent — every domain table writes through the model layer
 * (the project does not depend on a stored-procedure seam). Idempotent:
 * every step looks up its row by its natural key before creating, so the
 * seeder can be re-run without producing duplicates.
 *
 * Seed contents:
 *   - 1 admin (direct insert — `AuthController::register` forbids Admin)
 *   - 2 owners: Aisha Rahman, Tanvir Hossain
 *   - 3 drivers: Rumi Akter, Sabbir Khan, Mehzabin Sultana
 *   - 2 verified lots, 1 pending lot
 *   - 1 completed booking + 5-star review
 *   - 1 future Active booking
 *   - 1 cancelled booking
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException(
                'DatabaseSeeder cannot run in the production environment.'
            );
        }

        $this->seedAdmin();

        [$ownerA, $ownerB] = $this->seedOwners();
        [$primaryDriver, $upcomingDriver, $browseDriver] = $this->seedDrivers();

        $lotA = $this->seedVerifiedLot($ownerA, 'Aisha Rahman Verified Plaza', 40);
        $this->seedPendingLot($ownerA, 'Aisha Rahman Lot #2 (pending)');

        $lotB = $this->seedVerifiedLot($ownerB, 'Tanvir Hossain Verified Plaza', 30);

        $this->seedCompletedBookingWithReview($primaryDriver, $lotA);
        $this->seedUpcomingBooking($upcomingDriver, $lotB);
        $this->seedCancelledBooking($browseDriver, $lotA);
    }

    private function seedAdmin(): User
    {
        return User::query()->firstOrCreate(
            ['email' => 'admin@parkeasy.test'],
            [
                'name' => 'ParkEasy Admin',
                'phone' => '+8801700000001',
                'password' => Hash::make((string) config('app.seed_password', 'password')),
                'role' => UserRole::Admin->value,
                'email_verified_at' => now(),
            ],
        );
    }

    /**
     * @return array{0: User, 1: User}
     */
    private function seedOwners(): array
    {
        return [
            $this->makeUser([
                'name' => 'Aisha Rahman',
                'email' => 'owner.aisha@parkeasy.test',
                'phone' => '+8801700000010',
                'role' => UserRole::Owner,
            ]),
            $this->makeUser([
                'name' => 'Tanvir Hossain',
                'email' => 'owner.tanvir@parkeasy.test',
                'phone' => '+8801700000011',
                'role' => UserRole::Owner,
            ]),
        ];
    }

    /**
     * @return array{0: User, 1: User, 2: User}
     */
    private function seedDrivers(): array
    {
        return [
            $this->makeUser([
                'name' => 'Rumi Akter',
                'email' => 'driver.rumi@parkeasy.test',
                'phone' => '+8801700000020',
                'role' => UserRole::Driver,
            ]),
            $this->makeUser([
                'name' => 'Sabbir Khan',
                'email' => 'driver.sabbir@parkeasy.test',
                'phone' => '+8801700000021',
                'role' => UserRole::Driver,
            ]),
            $this->makeUser([
                'name' => 'Mehzabin Sultana',
                'email' => 'driver.mehzabin@parkeasy.test',
                'phone' => '+8801700000022',
                'role' => UserRole::Driver,
            ]),
        ];
    }

    /**
     * Idempotent user upsert. Used by `seedOwners` / `seedDrivers`.
     *
     * @param  array{name: string, email: string, phone: string, role: UserRole}  $spec
     */
    private function makeUser(array $spec): User
    {
        return User::query()->firstOrCreate(
            ['email' => $spec['email']],
            [
                'name' => $spec['name'],
                'phone' => $spec['phone'],
                'password' => Hash::make((string) config('app.seed_password', 'password')),
                'role' => $spec['role']->value,
                'email_verified_at' => now(),
            ],
        );
    }

    private function seedVerifiedLot(User $owner, string $name, int $capacity): ParkingLot
    {
        $existing = ParkingLot::query()
            ->whereBelongsTo($owner, 'owner')
            ->where('name', $name)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return ParkingLot::query()->create([
            'owner_id' => $owner->id,
            'name' => $name,
            'description' => "Verified demo lot owned by {$owner->name}",
            'latitude' => 23.7806,
            'longitude' => 90.4074,
            'hourly_rate' => 60.00,
            'total_capacity' => $capacity,
            'available_spots' => $capacity,
            'verification_status' => ParkingLotVerificationStatus::Verified->value,
            'default_open_time' => '08:00',
            'default_close_time' => '22:00',
        ]);
    }

    private function seedPendingLot(User $owner, string $name): ParkingLot
    {
        return ParkingLot::query()->firstOrCreate(
            ['owner_id' => $owner->id, 'name' => $name],
            [
                'description' => 'Awaiting admin verification.',
                'latitude' => 23.7806,
                'longitude' => 90.4074,
                'hourly_rate' => 50.00,
                'total_capacity' => 20,
                'available_spots' => 20,
                'verification_status' => ParkingLotVerificationStatus::Pending->value,
                'default_open_time' => '08:00',
                'default_close_time' => '22:00',
            ],
        );
    }

    /**
     * Insert a booking in the past so it looks completed, plus a 5-star review.
     * Skipped if the review already exists (idempotent).
     */
    private function seedCompletedBookingWithReview(User $driver, ParkingLot $lot): void
    {
        $existing = Review::query()
            ->where('driver_id', $driver->id)
            ->where('parking_lot_id', $lot->id)
            ->first();

        if ($existing !== null) {
            return;
        }

        $past = CarbonImmutable::now()->subHours(13)->startOfHour();

        Booking::query()->create([
            'driver_id' => $driver->id,
            'parking_lot_id' => $lot->id,
            'space_index' => 1,
            'start_time' => $past,
            'end_time' => $past->addHour(),
            'status' => BookingStatus::Completed->value,
        ]);

        Review::query()->create([
            'driver_id' => $driver->id,
            'parking_lot_id' => $lot->id,
            'rating' => 5,
            'comment' => 'Smooth entry, plenty of space, friendly guard.',
        ]);
    }

    private function seedUpcomingBooking(User $driver, ParkingLot $lot): void
    {
        $start = CarbonImmutable::now()->addDay()->setTime(14, 0);

        Booking::query()->firstOrCreate(
            [
                'driver_id' => $driver->id,
                'parking_lot_id' => $lot->id,
                'start_time' => $start,
                'status' => BookingStatus::Active->value,
            ],
            [
                'space_index' => 1,
                'end_time' => $start->addHours(2),
            ],
        );
    }

    private function seedCancelledBooking(User $driver, ParkingLot $lot): void
    {
        $start = CarbonImmutable::now()->addHours(6);

        Booking::query()->firstOrCreate(
            [
                'driver_id' => $driver->id,
                'parking_lot_id' => $lot->id,
                'start_time' => $start,
                'status' => BookingStatus::Cancelled->value,
            ],
            [
                'space_index' => 1,
                'end_time' => $start->addHour(),
            ],
        );
    }
}
