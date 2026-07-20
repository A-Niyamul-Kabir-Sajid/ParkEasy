<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\ParkingLotVerificationStatus;
use App\Enums\ParkingSpaceStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\ParkingSpace;
use App\Models\Review;
use App\Models\User;
use App\Models\VerificationRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    private const WORLD_CITIES = [
        ['name' => 'New York', 'country' => 'USA', 'lat' => 40.7128, 'lng' => -74.0060],
        ['name' => 'Los Angeles', 'country' => 'USA', 'lat' => 34.0522, 'lng' => -118.2437],
        ['name' => 'Chicago', 'country' => 'USA', 'lat' => 41.8781, 'lng' => -87.6298],
        ['name' => 'Toronto', 'country' => 'Canada', 'lat' => 43.6532, 'lng' => -79.3832],
        ['name' => 'London', 'country' => 'UK', 'lat' => 51.5074, 'lng' => -0.1278],
        ['name' => 'Paris', 'country' => 'France', 'lat' => 48.8566, 'lng' => 2.3522],
        ['name' => 'Dhaka', 'country' => 'Bangladesh', 'lat' => 23.8103, 'lng' => 90.4125],
        ['name' => 'Tokyo', 'country' => 'Japan', 'lat' => 35.6762, 'lng' => 139.6503],
        ['name' => 'Sydney', 'country' => 'Australia', 'lat' => -33.8688, 'lng' => 151.2093],
    ];

    private const BAN_CITIES = [
        ['name' => 'Dhaka', 'division' => 'Dhaka', 'lat' => 23.8103, 'lng' => 90.4125],
        ['name' => 'Gazipur', 'division' => 'Dhaka', 'lat' => 23.9999, 'lng' => 90.4203],
        ['name' => 'Chattogram', 'division' => 'Chattogram', 'lat' => 22.3569, 'lng' => 91.7832],
        ['name' => 'Khulna', 'division' => 'Khulna', 'lat' => 22.8456, 'lng' => 89.5403],
        ['name' => 'Sylhet', 'division' => 'Sylhet', 'lat' => 24.8949, 'lng' => 91.8687],
        ['name' => 'Rangpur', 'division' => 'Rangpur', 'lat' => 25.7439, 'lng' => 89.2752],
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('DatabaseSeeder cannot run in production.');
        }

        // Curated admin, owners, and drivers
        $this->seedAdmin();
        [$ownerA, $ownerB] = $this->seedNamedOwners();
        [$primaryDriver, $upcomingDriver, $browseDriver] = $this->seedNamedDrivers();

        // Seeding lots
        $lotA = $this->seedVerifiedLot($ownerA, 'Aisha Rahman Verified Plaza', 40);
        $lotB = $this->seedVerifiedLot($ownerB, 'Tanvir Hossain Verified Plaza', 30);
        $this->seedPendingLot($ownerA, 'Aisha Rahman Lot #2 (pending)');
        $this->seedRejectedLot($ownerB, 'Tanvir Hossain Lot #2 (rejected)');

        // Seed curated bookings and reviews
        $this->seedCompletedBookingWithReview($primaryDriver, $lotA);
        $this->seedUpcomingBooking($upcomingDriver, $lotB);
        $this->seedCancelledBooking($browseDriver, $lotA);

        // Seed today's bookings so the admin preview slot grid shows live bookings.
        $this->seedTodayPreviewBookings($lotA, $primaryDriver);
        $this->seedTomorrowPreviewBookings($lotA, $upcomingDriver);

        // Bulk and Bangladesh synthetic datasets
        $this->seedBulkData();
        $this->seedBangladeshData();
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
                'status' => 'active',
                'email_verified_at' => now(),
            ],
        );
    }

    private function seedNamedOwners(): array
    {
        return [
            $this->makeUser(['name' => 'Aisha Rahman', 'email' => 'owner.aisha@parkeasy.test', 'phone' => '+8801700000010', 'role' => UserRole::Owner]),
            $this->makeUser(['name' => 'Tanvir Hossain', 'email' => 'owner.tanvir@parkeasy.test', 'phone' => '+8801700000011', 'role' => UserRole::Owner]),
        ];
    }

    private function seedNamedDrivers(): array
    {
        return [
            $this->makeUser(['name' => 'Rumi Akter', 'email' => 'driver.rumi@parkeasy.test', 'phone' => '+8801700000020', 'role' => UserRole::Driver]),
            $this->makeUser(['name' => 'Sabbir Khan', 'email' => 'driver.sabbir@parkeasy.test', 'phone' => '+8801700000021', 'role' => UserRole::Driver]),
            $this->makeUser(['name' => 'Mehzabin Sultana', 'email' => 'driver.mehzabin@parkeasy.test', 'phone' => '+8801700000022', 'role' => UserRole::Driver]),
        ];
    }

    private function makeUser(array $spec): User
    {
        return User::query()->firstOrCreate(
            ['email' => $spec['email']],
            [
                'name' => $spec['name'],
                'phone' => $spec['phone'],
                'password' => Hash::make((string) config('app.seed_password', 'password')),
                'role' => $spec['role']->value,
                'status' => 'active',
                'email_verified_at' => now(),
            ],
        );
    }

    private function seedVerifiedLot(User $owner, string $name, int $capacity): ParkingLot
    {
        $existing = ParkingLot::query()
            ->where('owner_id', $owner->user_id)
            ->where('name', $name)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $lot = ParkingLot::query()->create([
            'owner_id' => $owner->user_id,
            'name' => $name,
            'description' => "Verified demo lot owned by {$owner->name}",
            'latitude' => 23.7806,
            'longitude' => 90.4074,
            'hourly_rate' => 60.00,
            'total_capacity' => $capacity,
            'available_spots' => $capacity,
            'verification_status' => ParkingLotVerificationStatus::Verified->value,
        ]);

        $lot->syncSpaces();

        // Create Verification Request
        VerificationRequest::create([
            'lot_id' => $lot->lot_id,
            'status' => 'approved',
            'requested_by' => $owner->user_id,
        ]);

        return $lot;
    }

    private function seedPendingLot(User $owner, string $name): ParkingLot
    {
        $lot = ParkingLot::query()->firstOrCreate(
            ['owner_id' => $owner->user_id, 'name' => $name],
            [
                'description' => 'Awaiting admin verification.',
                'latitude' => 23.7806,
                'longitude' => 90.4074,
                'hourly_rate' => 50.00,
                'total_capacity' => 20,
                'available_spots' => 20,
                'verification_status' => ParkingLotVerificationStatus::Pending->value,
            ],
        );

        $lot->syncSpaces();

        VerificationRequest::firstOrCreate(
            ['lot_id' => $lot->lot_id, 'status' => 'pending'],
            ['requested_by' => $owner->user_id]
        );

        return $lot;
    }

    private function seedRejectedLot(User $owner, string $name): ParkingLot
    {
        $lot = ParkingLot::query()->firstOrCreate(
            ['owner_id' => $owner->user_id, 'name' => $name],
            [
                'description' => 'Application denied due to incomplete documents.',
                'latitude' => 23.7806,
                'longitude' => 90.4074,
                'hourly_rate' => 55.00,
                'total_capacity' => 25,
                'available_spots' => 25,
                'verification_status' => ParkingLotVerificationStatus::Rejected->value,
            ],
        );

        $lot->syncSpaces();

        VerificationRequest::firstOrCreate(
            ['lot_id' => $lot->lot_id, 'status' => 'rejected'],
            [
                'rejection_reason' => 'Trade license copy was illegible. Please re-upload.',
                'requested_by' => $owner->user_id,
            ]
        );

        return $lot;
    }

    private function seedCompletedBookingWithReview(User $driver, ParkingLot $lot): void
    {
        $space = $lot->spaces()->where('space_number', 1)->first();
        if (! $space) {
            return;
        }

        $past = CarbonImmutable::now()->subHours(13)->startOfHour();

        $booking = Booking::query()->firstOrCreate(
            [
                'user_id' => $driver->user_id,
                'space_id' => $space->space_id,
                'start_time' => $past,
                'status' => BookingStatus::Completed->value,
            ],
            [
                'booking_date' => $past->toDateString(),
                'end_time' => $past->addHour(),
                'total_fee' => $lot->hourly_rate,
            ],
        );

        Review::query()->firstOrCreate(
            ['booking_id' => $booking->booking_id],
            [
                'rating' => 5,
                'comment' => 'Smooth entry, plenty of space, friendly guard.',
            ],
        );
    }

    private function seedUpcomingBooking(User $driver, ParkingLot $lot): void
    {
        $space = $lot->spaces()->where('space_number', 1)->first();
        if (! $space) {
            return;
        }

        $start = CarbonImmutable::now()->addDay()->setTime(14, 0);

        Booking::query()->firstOrCreate(
            [
                'user_id' => $driver->user_id,
                'space_id' => $space->space_id,
                'start_time' => $start,
                'status' => BookingStatus::Active->value,
            ],
            [
                'booking_date' => $start->toDateString(),
                'end_time' => $start->addHours(2),
                'total_fee' => $lot->hourly_rate * 2,
            ],
        );
    }

    private function seedCancelledBooking(User $driver, ParkingLot $lot): void
    {
        $space = $lot->spaces()->where('space_number', 1)->first();
        if (! $space) {
            return;
        }

        $start = CarbonImmutable::now()->addHours(6);

        Booking::query()->firstOrCreate(
            [
                'user_id' => $driver->user_id,
                'space_id' => $space->space_id,
                'start_time' => $start,
                'status' => BookingStatus::Cancelled->value,
            ],
            [
                'booking_date' => $start->toDateString(),
                'end_time' => $start->addHour(),
                'total_fee' => $lot->hourly_rate,
            ],
        );
    }

    /**
     * Seed today's bookings so the admin preview slot grid shows real
     * booked/free blocks for the current date.
     *
     * Pattern per space (1-7 of the demo lot):
     *   - spaces 1, 4:   08:00-09:30  booked
     *   - spaces 2, 5:   09:00-10:30  booked
     *   - spaces 3, 6:   10:00-12:00  booked
     *   - space  7:      13:00-15:00  booked
     *   - remaining cells stay free (visible green in the screenshot)
     */
    private function seedTodayPreviewBookings(ParkingLot $lot, User $driver): void
    {
        $patterns = [
            1 => [['08:00', '09:30']],
            2 => [['09:00', '10:30']],
            3 => [['10:00', '12:00']],
            4 => [['08:00', '09:30'], ['14:00', '16:00']],
            5 => [['09:00', '10:30']],
            6 => [['10:00', '12:00']],
            7 => [['13:00', '15:00']],
        ];

        $today = CarbonImmutable::today();
        $drivers = $this->collectDrivers($driver, count($patterns));

        foreach ($patterns as $spaceNumber => $windows) {
            $space = $lot->spaces()->where('space_number', $spaceNumber)->first();
            if ($space === null) {
                continue;
            }

            foreach ($windows as $index => [$startTime, $endTime]) {
                [$sh, $sm] = array_map('intval', explode(':', $startTime));
                [$eh, $em] = array_map('intval', explode(':', $endTime));

                $start = $today->setTime($sh, $sm);
                $end = $today->setTime($eh, $em);
                $hours = max(1, (int) round($start->diffInMinutes($end) / 60));

                $bookingDriver = $drivers[$index % count($drivers)];

                Booking::query()->firstOrCreate(
                    [
                        'space_id' => $space->space_id,
                        'booking_date' => $today->toDateString(),
                        'start_time' => $start,
                    ],
                    [
                        'user_id' => $bookingDriver->user_id,
                        'end_time' => $end,
                        'total_fee' => round($hours * (float) $lot->hourly_rate, 2),
                        'status' => BookingStatus::Active->value,
                    ],
                );
            }
        }
    }

    /**
     * Seed tomorrow's bookings so the date picker reveals data on the next day too.
     */
    private function seedTomorrowPreviewBookings(ParkingLot $lot, User $driver): void
    {
        $patterns = [
            1 => [['09:00', '11:00']],
            2 => [['11:30', '13:00']],
            3 => [['14:00', '16:00']],
        ];

        $tomorrow = CarbonImmutable::tomorrow();
        $drivers = $this->collectDrivers($driver, count($patterns));

        foreach ($patterns as $spaceNumber => $windows) {
            $space = $lot->spaces()->where('space_number', $spaceNumber)->first();
            if ($space === null) {
                continue;
            }

            foreach ($windows as $index => [$startTime, $endTime]) {
                [$sh, $sm] = array_map('intval', explode(':', $startTime));
                [$eh, $em] = array_map('intval', explode(':', $endTime));

                $start = $tomorrow->setTime($sh, $sm);
                $end = $tomorrow->setTime($eh, $em);
                $hours = max(1, (int) round($start->diffInMinutes($end) / 60));

                $bookingDriver = $drivers[$index % count($drivers)];

                Booking::query()->firstOrCreate(
                    [
                        'space_id' => $space->space_id,
                        'booking_date' => $tomorrow->toDateString(),
                        'start_time' => $start,
                    ],
                    [
                        'user_id' => $bookingDriver->user_id,
                        'end_time' => $end,
                        'total_fee' => round($hours * (float) $lot->hourly_rate, 2),
                        'status' => BookingStatus::Active->value,
                    ],
                );
            }
        }
    }

    /**
     * @return array<int, User>
     */
    private function collectDrivers(User $primary, int $count): array
    {
        $drivers = [$primary];

        $extras = User::query()
            ->where('role', UserRole::Driver->value)
            ->whereNotIn('user_id', [$primary->user_id])
            ->whereNotIn('email', ['driver.rumi@parkeasy.test', 'driver.sabbir@parkeasy.test', 'driver.mehzabin@parkeasy.test'])
            ->orderBy('user_id')
            ->limit(max(1, $count - 1))
            ->get()
            ->all();

        return array_merge($drivers, $extras);
    }

    private function seedBulkData(): void
    {
        $waveAlphabet = 'acefghijklmnopqrstuvwxyz0123456789';
        $wave = '';
        for ($i = 0; $i < 8; $i++) {
            $wave .= $waveAlphabet[random_int(0, strlen($waveAlphabet) - 1)];
        }

        $owners = $this->seedBulkOwners($wave);
        $drivers = $this->seedBulkDrivers($wave);
        $lots = $this->seedBulkLots($owners, $wave);

        $this->seedBulkMaintenanceSpaces($lots);
        $this->seedBulkBookings($lots, $drivers, $wave);
        $this->seedBulkReviews($wave);
    }

    private function seedBangladeshData(): void
    {
        $owners = User::query()->where('role', UserRole::Owner->value)->get();
        if ($owners->isEmpty()) {
            return;
        }

        $perDivision = max(1, (int) config('app.seed_bangladesh_per_division', 6));
        $wave = 'bd'.Str::lower(Str::random(8));

        $lotWave = $this->seedBangladeshLots($owners, $perDivision, $wave);
        $this->seedBangladeshMaintenanceSpaces($lotWave);

        $drivers = User::query()
            ->where('role', UserRole::Driver->value)
            ->whereNotIn('email', ['driver.rumi@parkeasy.test', 'driver.sabbir@parkeasy.test', 'driver.mehzabin@parkeasy.test'])
            ->get();

        if (! $lotWave->isEmpty() && ! $drivers->isEmpty()) {
            $this->seedBangladeshBookings($lotWave, $drivers, $wave);
            $this->seedBangladeshReviews($wave);
        }
    }

    private function seedBulkOwners(string $wave): EloquentCollection
    {
        $count = (int) config('app.seed_bulk_owners', 10);
        $owners = User::factory()->asOwner()->count($count)->create();

        $now = now();
        $cases = [];
        $ids = [];
        foreach ($owners as $index => $owner) {
            $newEmail = sprintf('owner+%s+%03d@parkeasy.test', $wave, $index + 1);
            $cases[] = sprintf("WHEN %d THEN '%s'", $owner->user_id, $newEmail);
            $ids[] = $owner->user_id;
        }

        if ($cases !== []) {
            $sql = sprintf(
                'UPDATE users SET email = CASE user_id %s END, updated_at = ? WHERE user_id IN (%s)',
                implode(' ', $cases),
                implode(',', $ids)
            );
            User::query()->getConnection()->update($sql, [$now]);
        }

        return $owners->fresh();
    }

    private function seedBulkDrivers(string $wave): EloquentCollection
    {
        $count = (int) config('app.seed_bulk_drivers', 50);
        $drivers = User::factory()->asDriver()->count($count)->create();

        $now = now();
        $cases = [];
        $ids = [];
        foreach ($drivers as $index => $driver) {
            $newEmail = sprintf('driver+%s+%04d@parkeasy.test', $wave, $index + 1);
            $cases[] = sprintf("WHEN %d THEN '%s'", $driver->user_id, $newEmail);
            $ids[] = $driver->user_id;
        }

        if ($cases !== []) {
            $sql = sprintf(
                'UPDATE users SET email = CASE user_id %s END, updated_at = ? WHERE user_id IN (%s)',
                implode(' ', $cases),
                implode(',', $ids)
            );
            User::query()->getConnection()->update($sql, [$now]);
        }

        return $drivers->fresh();
    }

    private function seedBulkLots(EloquentCollection $owners, string $wave): EloquentCollection
    {
        $lots = new EloquentCollection;
        $verifiedRatio = (float) config('app.seed_bulk_lot_verified_ratio', 0.75);
        $rejectedRatio = (float) config('app.seed_bulk_lot_rejected_ratio', 0.10);

        $total = (int) config('app.seed_bulk_lots', 30);
        $verifiedTarget = (int) floor($total * $verifiedRatio);
        $rejectedTarget = (int) floor($total * $rejectedRatio);
        $pendingTarget = $total - $verifiedTarget - $rejectedTarget;

        $ownerIds = $owners->pluck('user_id')->all();

        $lots = $lots->merge($this->createBulkLots($verifiedTarget, ParkingLotVerificationStatus::Verified, $ownerIds, $wave));
        $lots = $lots->merge($this->createBulkLots($pendingTarget, ParkingLotVerificationStatus::Pending, $ownerIds, $wave));
        $lots = $lots->merge($this->createBulkLots($rejectedTarget, ParkingLotVerificationStatus::Rejected, $ownerIds, $wave));

        return $lots->load('owner');
    }

    private function createBulkLots(int $count, ParkingLotVerificationStatus $status, array $ownerIds, string $wave): EloquentCollection
    {
        if ($count === 0) {
            return new EloquentCollection;
        }

        $now = now();
        $rows = [];

        for ($i = 0; $i < $count; $i++) {
            $city = self::WORLD_CITIES[array_rand(self::WORLD_CITIES)];
            $latitude = $city['lat'] + fake()->randomFloat(6, -0.05, 0.05);
            $longitude = $city['lng'] + fake()->randomFloat(6, -0.05, 0.05);

            $rows[] = [
                'owner_id' => $ownerIds[array_rand($ownerIds)],
                'name' => sprintf(
                    '%s %s %s-%s',
                    $city['name'],
                    fake()->randomElement(['Plaza', 'Tower', 'Garage', 'Parking', 'Heights', 'Complex']),
                    $wave,
                    str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT)
                ),
                'description' => sprintf('%s — synthetic lot near %s, %s.', fake()->sentence(8), $city['name'], $city['country']),
                'latitude' => $latitude,
                'longitude' => $longitude,
                'hourly_rate' => fake()->randomFloat(2, 30, 180),
                'total_capacity' => fake()->numberBetween(15, 120),
                'available_spots' => fake()->numberBetween(0, 120),
                'verification_status' => $status->value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        ParkingLot::insert($rows);

        $lots = ParkingLot::query()
            ->where('created_at', $now)
            ->where('name', 'like', '%'.$wave.'%')
            ->where('verification_status', $status->value)
            ->orderByDesc('lot_id')
            ->limit($count)
            ->get();

        foreach ($lots as $lot) {
            $lot->syncSpaces();

            VerificationRequest::create([
                'lot_id' => $lot->lot_id,
                'status' => $status === ParkingLotVerificationStatus::Verified ? 'approved' : ($status === ParkingLotVerificationStatus::Rejected ? 'rejected' : 'pending'),
                'rejection_reason' => $status === ParkingLotVerificationStatus::Rejected
                    ? fake()->randomElement(['Trade license illegible.', 'Safety certificate expired.'])
                    : null,
                'requested_by' => $lot->owner_id,
            ]);
        }

        return $lots;
    }

    private function seedBulkMaintenanceSpaces(EloquentCollection $lots): void
    {
        foreach ($lots as $lot) {
            $total = (int) $lot->total_capacity;
            if ($total <= 2) {
                continue;
            }

            $broken = fake()->numberBetween(0, max(1, intdiv($total, 10)));
            if ($broken === 0) {
                continue;
            }

            $lot->spaces()
                ->whereIn('space_number', fake()->randomElements(range(1, $total), $broken))
                ->update(['status' => ParkingSpaceStatus::Maintenance->value]);
        }
    }

    private function seedBulkBookings(EloquentCollection $lots, EloquentCollection $drivers, string $wave): void
    {
        $total = (int) config('app.seed_bulk_bookings', 600);
        $driverIds = $drivers->pluck('user_id')->all();
        if ($driverIds === [] || $lots->isEmpty()) {
            return;
        }

        $verifiedLots = $lots->where('verification_status', ParkingLotVerificationStatus::Verified->value)->values();
        if ($verifiedLots->isEmpty()) {
            return;
        }

        $waveBucket = abs(crc32($wave)) % 30;

        $completedTarget = (int) floor($total * 0.65);
        $activeTarget = (int) floor($total * 0.20);
        $cancelledTarget = $total - $completedTarget - $activeTarget;

        $completed = $this->buildBookingRows($completedTarget, BookingStatus::Completed, $verifiedLots, $driverIds, $waveBucket, true);
        $active = $this->buildBookingRows($activeTarget, BookingStatus::Active, $verifiedLots, $driverIds, $waveBucket, false);
        $cancelled = $this->buildBookingRows($cancelledTarget, BookingStatus::Cancelled, $verifiedLots, $driverIds, $waveBucket, true);

        $rows = array_merge($completed, $active, $cancelled);

        foreach (array_chunk($rows, 500) as $chunk) {
            Booking::insert($chunk);
        }
    }

    private function buildBookingRows(int $count, BookingStatus $status, EloquentCollection $lots, array $driverIds, int $waveBucket, bool $allowPast): array
    {
        if ($count === 0) {
            return [];
        }

        $rows = [];
        $now = CarbonImmutable::now();

        // Preload spaces to optimize query overhead
        $lotIds = $lots->pluck('lot_id')->all();
        $spacesByLot = ParkingSpace::query()
            ->whereIn('lot_id', $lotIds)
            ->get()
            ->groupBy('lot_id');

        for ($i = 0; $i < $count; $i++) {
            $lot = $lots->random();
            $driverId = $driverIds[array_rand($driverIds)];

            $lotSpaces = $spacesByLot[$lot->lot_id] ?? collect();
            if ($lotSpaces->isEmpty()) {
                continue;
            }
            $space = $lotSpaces->random();

            if ($allowPast) {
                $start = $now->subDays($waveBucket + fake()->numberBetween(1, 60))
                    ->setTime(fake()->numberBetween(6, 21), fake()->randomElement([0, 15, 30, 45]));
            } else {
                $start = $now->addHours($waveBucket + fake()->numberBetween(1, 24 * 14))
                    ->setTime(fake()->numberBetween(6, 21), fake()->randomElement([0, 15, 30, 45]));
            }

            $durationHours = fake()->randomElement([1, 1, 2, 2, 3, 4, 6, 8]);
            $end = $start->addHours($durationHours);

            $rows[] = [
                'user_id' => $driverId,
                'space_id' => $space->space_id,
                'booking_date' => $start->toDateString(),
                'start_time' => $start,
                'end_time' => $end,
                'total_fee' => round($durationHours * $lot->hourly_rate, 2),
                'status' => $status->value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return $rows;
    }

    private function seedBulkReviews(string $wave): void
    {
        $target = (int) config('app.seed_bulk_reviews', 250);
        $completedBookings = Booking::query()
            ->where('status', BookingStatus::Completed->value)
            ->whereDoesntHave('review')
            ->get();

        if ($completedBookings->isEmpty()) {
            return;
        }

        $now = now();
        $rows = [];

        foreach ($completedBookings->shuffle()->take($target) as $booking) {
            $rows[] = [
                'booking_id' => $booking->booking_id,
                'rating' => fake()->numberBetween(3, 5),
                'comment' => fake()->boolean(75)
                    ? sprintf('[%s] %s', $wave, fake()->randomElement([
                        'Great spot, will book again.',
                        'Easy entry and exit, plenty of room.',
                        'Guard was helpful and the lot was clean.',
                        'Decent price for the area.',
                        'Smooth experience.',
                    ]))
                    : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            Review::insert($rows);
        }
    }

    private function seedBangladeshLots(EloquentCollection $owners, int $perDivision, string $wave): EloquentCollection
    {
        $now = now();
        $rows = [];
        $ownerIds = $owners->pluck('user_id')->all();

        $verifiedRatio = 0.75;
        $rejectedRatio = 0.10;

        $byDivision = [];
        foreach (self::BAN_CITIES as $city) {
            $byDivision[$city['division']][] = $city;
        }
        ksort($byDivision);

        $sequence = 0;
        foreach ($byDivision as $division => $cities) {
            $cityCount = count($cities);
            $pick = max(1, $perDivision);
            $rotation = abs(crc32($wave.$division)) % $cityCount;
            $ordered = [];
            for ($k = 0; $k < $pick; $k++) {
                $ordered[] = $cities[($rotation + $k) % $cityCount];
            }

            foreach ($ordered as $city) {
                $sequence++;
                $lat = $city['lat'] + fake()->randomFloat(6, -0.05, 0.05);
                $lng = $city['lng'] + fake()->randomFloat(6, -0.05, 0.05);

                $r = $sequence / max(1, $perDivision * count($byDivision));
                $status = $r < $verifiedRatio
                    ? ParkingLotVerificationStatus::Verified
                    : ($r < $verifiedRatio + $rejectedRatio
                        ? ParkingLotVerificationStatus::Rejected
                        : ParkingLotVerificationStatus::Pending);

                $rows[] = [
                    'owner_id' => $ownerIds[array_rand($ownerIds)],
                    'name' => sprintf(
                        '%s %s %s-%s',
                        $city['name'],
                        fake()->randomElement(['Plaza', 'Heights', 'Complex']),
                        $wave,
                        str_pad((string) $sequence, 3, '0', STR_PAD_LEFT)
                    ),
                    'description' => sprintf('%s — synthetic lot near %s (%s Division).', fake()->sentence(8), $city['name'], $division),
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'hourly_rate' => fake()->randomFloat(2, 25, 120),
                    'total_capacity' => fake()->numberBetween(10, 90),
                    'available_spots' => fake()->numberBetween(0, 90),
                    'verification_status' => $status->value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($rows === []) {
            return new EloquentCollection;
        }

        ParkingLot::insert($rows);

        $lots = ParkingLot::query()
            ->where('created_at', $now)
            ->where('name', 'like', '%'.$wave.'%')
            ->orderBy('lot_id')
            ->get();

        foreach ($lots as $lot) {
            $lot->syncSpaces();

            VerificationRequest::create([
                'lot_id' => $lot->lot_id,
                'status' => $lot->verification_status->value === 'verified' ? 'approved' : ($lot->verification_status->value === 'rejected' ? 'rejected' : 'pending'),
                'rejection_reason' => $lot->verification_status->value === 'rejected' ? 'Incomplete application.' : null,
                'requested_by' => $lot->owner_id,
            ]);
        }

        return $lots;
    }

    private function seedBangladeshMaintenanceSpaces(EloquentCollection $lots): void
    {
        foreach ($lots as $lot) {
            $total = (int) $lot->total_capacity;
            if ($total <= 2) {
                continue;
            }

            $broken = fake()->numberBetween(0, max(1, intdiv($total, 10)));
            if ($broken === 0) {
                continue;
            }

            $lot->spaces()
                ->whereIn('space_number', fake()->randomElements(range(1, $total), $broken))
                ->update(['status' => ParkingSpaceStatus::Maintenance->value]);
        }
    }

    private function seedBangladeshBookings(EloquentCollection $lots, EloquentCollection $drivers, string $wave): void
    {
        $verifiedLots = $lots->where('verification_status', ParkingLotVerificationStatus::Verified->value)->values();
        if ($verifiedLots->isEmpty() || $drivers->isEmpty()) {
            return;
        }

        $total = max(20, count($verifiedLots) * 6);
        $driverIds = $drivers->pluck('user_id')->all();
        $waveBucket = abs(crc32($wave)) % 30;

        $completedTarget = (int) floor($total * 0.65);
        $activeTarget = (int) floor($total * 0.20);
        $cancelledTarget = $total - $completedTarget - $activeTarget;

        $rows = array_merge(
            $this->buildBookingRows($completedTarget, BookingStatus::Completed, $verifiedLots, $driverIds, $waveBucket, true),
            $this->buildBookingRows($activeTarget, BookingStatus::Active, $verifiedLots, $driverIds, $waveBucket, false),
            $this->buildBookingRows($cancelledTarget, BookingStatus::Cancelled, $verifiedLots, $driverIds, $waveBucket, true)
        );

        foreach (array_chunk($rows, 500) as $chunk) {
            Booking::insert($chunk);
        }
    }

    private function seedBangladeshReviews(string $wave): void
    {
        $completedBookings = Booking::query()
            ->where('status', BookingStatus::Completed->value)
            ->whereDoesntHave('review')
            ->get();

        if ($completedBookings->isEmpty()) {
            return;
        }

        $now = now();
        $rows = [];

        foreach ($completedBookings->shuffle()->take(50) as $booking) {
            $rows[] = [
                'booking_id' => $booking->booking_id,
                'rating' => fake()->numberBetween(3, 5),
                'comment' => sprintf('[%s] Review for booking %d.', $wave, $booking->booking_id),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            Review::insert($rows);
        }
    }
}
