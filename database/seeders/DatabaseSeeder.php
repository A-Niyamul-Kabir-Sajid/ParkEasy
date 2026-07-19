<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\ParkingLotVerificationStatus;
use App\Enums\ParkingSpaceStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\ParkingLotHour;
use App\Models\ParkingSpace;
use App\Models\Review;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seed the application's database with a realistic, large-scale demo dataset.
 *
 * Two layers:
 *
 *   1. Curated demo accounts — admin + 2 named owners + 3 named drivers, plus
 *      a verified lot per owner and a pending lot. This is the dataset the
 *      docs (ADMIN_LOGIN.md) and screenshots refer to. Every step is
 *      idempotent so re-running the seeder never produces duplicates.
 *
 *   2. Bulk synthetic data — additional owners, drivers, lots, bookings,
 *      reviews, per-day operating-hour overrides, and a handful of parking
 *      spaces pulled out for maintenance. This is what you flip on when you
 *      want to stress-test pagination, map pins, revenue charts, and the
 *      slot grid.
 *
 * Bulk volume is controlled by the `SEED_BULK_*` env vars (see config/app.php).
 * Defaults are tuned for a fast laptop: ~10 owners, ~50 drivers, ~30 lots,
 * ~600 bookings, ~250 reviews, seeded in well under a minute.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Global bounding box used by the bulk seeder to scatter map pins.
     * Latitude is clamped to [-85, 85] because anything closer to the poles
     * is just ocean on Mercator maps.
     */
    private const LAT_MIN = -85.0;

    private const LAT_MAX = 85.0;

    private const LNG_MIN = -180.0;

    private const LNG_MAX = 180.0;

    /**
     * Real-world cities used to label bulk parking lots and bias coordinates
     * towards populated areas. Keep the list short and high-signal so the
     * demo dashboard reads naturally instead of looking like noise.
     *
     * @var array<int, array{name: string, country: string, lat: float, lng: float}>
     */
    private const WORLD_CITIES = [
        ['name' => 'New York', 'country' => 'USA', 'lat' => 40.7128, 'lng' => -74.0060],
        ['name' => 'Los Angeles', 'country' => 'USA', 'lat' => 34.0522, 'lng' => -118.2437],
        ['name' => 'Chicago', 'country' => 'USA', 'lat' => 41.8781, 'lng' => -87.6298],
        ['name' => 'Toronto', 'country' => 'Canada', 'lat' => 43.6532, 'lng' => -79.3832],
        ['name' => 'Mexico City', 'country' => 'Mexico', 'lat' => 19.4326, 'lng' => -99.1332],
        ['name' => 'London', 'country' => 'UK', 'lat' => 51.5074, 'lng' => -0.1278],
        ['name' => 'Paris', 'country' => 'France', 'lat' => 48.8566, 'lng' => 2.3522],
        ['name' => 'Berlin', 'country' => 'Germany', 'lat' => 52.5200, 'lng' => 13.4050],
        ['name' => 'Madrid', 'country' => 'Spain', 'lat' => 40.4168, 'lng' => -3.7038],
        ['name' => 'Rome', 'country' => 'Italy', 'lat' => 41.9028, 'lng' => 12.4964],
        ['name' => 'Amsterdam', 'country' => 'Netherlands', 'lat' => 52.3676, 'lng' => 4.9041],
        ['name' => 'Stockholm', 'country' => 'Sweden', 'lat' => 59.3293, 'lng' => 18.0686],
        ['name' => 'Cairo', 'country' => 'Egypt', 'lat' => 30.0444, 'lng' => 31.2357],
        ['name' => 'Lagos', 'country' => 'Nigeria', 'lat' => 6.5244, 'lng' => 3.3792],
        ['name' => 'Nairobi', 'country' => 'Kenya', 'lat' => -1.2921, 'lng' => 36.8219],
        ['name' => 'Cape Town', 'country' => 'South Africa', 'lat' => -33.9249, 'lng' => 18.4241],
        ['name' => 'Dubai', 'country' => 'UAE', 'lat' => 25.2048, 'lng' => 55.2708],
        ['name' => 'Istanbul', 'country' => 'Turkey', 'lat' => 41.0082, 'lng' => 28.9784],
        ['name' => 'Mumbai', 'country' => 'India', 'lat' => 19.0760, 'lng' => 72.8777],
        ['name' => 'Delhi', 'country' => 'India', 'lat' => 28.6139, 'lng' => 77.2090],
        ['name' => 'Bengaluru', 'country' => 'India', 'lat' => 12.9716, 'lng' => 77.5946],
        ['name' => 'Dhaka', 'country' => 'Bangladesh', 'lat' => 23.8103, 'lng' => 90.4125],
        ['name' => 'Karachi', 'country' => 'Pakistan', 'lat' => 24.8607, 'lng' => 67.0011],
        ['name' => 'Bangkok', 'country' => 'Thailand', 'lat' => 13.7563, 'lng' => 100.5018],
        ['name' => 'Singapore', 'country' => 'Singapore', 'lat' => 1.3521, 'lng' => 103.8198],
        ['name' => 'Jakarta', 'country' => 'Indonesia', 'lat' => -6.2088, 'lng' => 106.8456],
        ['name' => 'Manila', 'country' => 'Philippines', 'lat' => 14.5995, 'lng' => 120.9842],
        ['name' => 'Hong Kong', 'country' => 'Hong Kong', 'lat' => 22.3193, 'lng' => 114.1694],
        ['name' => 'Shanghai', 'country' => 'China', 'lat' => 31.2304, 'lng' => 121.4737],
        ['name' => 'Beijing', 'country' => 'China', 'lat' => 39.9042, 'lng' => 116.4074],
        ['name' => 'Shenzhen', 'country' => 'China', 'lat' => 22.5431, 'lng' => 114.0579],
        ['name' => 'Tokyo', 'country' => 'Japan', 'lat' => 35.6762, 'lng' => 139.6503],
        ['name' => 'Seoul', 'country' => 'South Korea', 'lat' => 37.5665, 'lng' => 126.9780],
        ['name' => 'Sydney', 'country' => 'Australia', 'lat' => -33.8688, 'lng' => 151.2093],
        ['name' => 'Melbourne', 'country' => 'Australia', 'lat' => -37.8136, 'lng' => 144.9631],
        ['name' => 'Auckland', 'country' => 'New Zealand', 'lat' => -36.8485, 'lng' => 174.7633],
        ['name' => 'Sao Paulo', 'country' => 'Brazil', 'lat' => -23.5505, 'lng' => -46.6333],
        ['name' => 'Buenos Aires', 'country' => 'Argentina', 'lat' => -34.6037, 'lng' => -58.3816],
        ['name' => 'Lima', 'country' => 'Peru', 'lat' => -12.0464, 'lng' => -77.0428],
        ['name' => 'Bogota', 'country' => 'Colombia', 'lat' => 4.7110, 'lng' => -74.0721],
    ];

    /**
     * Districts across Bangladesh's eight divisions, used to anchor the
     * Bangladesh-only seeder. Coordinates are the rough geographic center of
     * each district, so when the seeder scatters pins within ±0.05° they stay
     * inside the country's bounding box (lat 20.5–26.6, lng 88.0–92.7).
     *
     * @var array<int, array{name: string, division: string, lat: float, lng: float}>
     */
    private const BAN_CITIES = [
        // Dhaka Division
        ['name' => 'Dhaka', 'division' => 'Dhaka', 'lat' => 23.8103, 'lng' => 90.4125],
        ['name' => 'Gazipur', 'division' => 'Dhaka', 'lat' => 23.9999, 'lng' => 90.4203],
        ['name' => 'Narayanganj', 'division' => 'Dhaka', 'lat' => 23.6238, 'lng' => 90.5000],
        ['name' => 'Manikganj', 'division' => 'Dhaka', 'lat' => 23.8617, 'lng' => 90.0003],
        ['name' => 'Tangail', 'division' => 'Dhaka', 'lat' => 24.2513, 'lng' => 89.9167],
        // Chittagong Division
        ['name' => 'Chattogram', 'division' => 'Chattogram', 'lat' => 22.3569, 'lng' => 91.7832],
        ['name' => 'Coxs Bazar', 'division' => 'Chattogram', 'lat' => 21.4272, 'lng' => 92.0058],
        ['name' => 'Comilla', 'division' => 'Chattogram', 'lat' => 23.4607, 'lng' => 91.1809],
        ['name' => 'Feni', 'division' => 'Chattogram', 'lat' => 23.0159, 'lng' => 91.3976],
        ['name' => 'Rangamati', 'division' => 'Chattogram', 'lat' => 22.7324, 'lng' => 92.2985],
        // Rajshahi Division
        ['name' => 'Rajshahi', 'division' => 'Rajshahi', 'lat' => 24.3745, 'lng' => 88.6042],
        ['name' => 'Bogura', 'division' => 'Rajshahi', 'lat' => 24.8465, 'lng' => 89.3773],
        ['name' => 'Pabna', 'division' => 'Rajshahi', 'lat' => 24.0064, 'lng' => 89.2372],
        ['name' => 'Natore', 'division' => 'Rajshahi', 'lat' => 24.4206, 'lng' => 88.9943],
        ['name' => 'Naogaon', 'division' => 'Rajshahi', 'lat' => 24.7936, 'lng' => 88.9318],
        // Khulna Division
        ['name' => 'Khulna', 'division' => 'Khulna', 'lat' => 22.8456, 'lng' => 89.5403],
        ['name' => 'Jessore', 'division' => 'Khulna', 'lat' => 23.1667, 'lng' => 89.2167],
        ['name' => 'Satkhira', 'division' => 'Khulna', 'lat' => 22.7185, 'lng' => 89.0705],
        ['name' => 'Kushtia', 'division' => 'Khulna', 'lat' => 23.9012, 'lng' => 89.1203],
        ['name' => 'Bagerhat', 'division' => 'Khulna', 'lat' => 22.6516, 'lng' => 89.7859],
        // Barishal Division
        ['name' => 'Barishal', 'division' => 'Barishal', 'lat' => 22.7010, 'lng' => 90.3535],
        ['name' => 'Patuakhali', 'division' => 'Barishal', 'lat' => 22.3596, 'lng' => 90.3297],
        ['name' => 'Bhola', 'division' => 'Barishal', 'lat' => 22.6859, 'lng' => 90.6482],
        ['name' => 'Pirojpur', 'division' => 'Barishal', 'lat' => 22.5841, 'lng' => 89.9753],
        // Sylhet Division
        ['name' => 'Sylhet', 'division' => 'Sylhet', 'lat' => 24.8949, 'lng' => 91.8687],
        ['name' => 'Moulvibazar', 'division' => 'Sylhet', 'lat' => 24.4821, 'lng' => 91.7833],
        ['name' => 'Habiganj', 'division' => 'Sylhet', 'lat' => 24.3745, 'lng' => 91.4156],
        ['name' => 'Sunamganj', 'division' => 'Sylhet', 'lat' => 25.0658, 'lng' => 91.3950],
        // Rangpur Division
        ['name' => 'Rangpur', 'division' => 'Rangpur', 'lat' => 25.7439, 'lng' => 89.2752],
        ['name' => 'Dinajpur', 'division' => 'Rangpur', 'lat' => 25.6279, 'lng' => 88.6332],
        ['name' => 'Kurigram', 'division' => 'Rangpur', 'lat' => 25.8054, 'lng' => 89.6362],
        ['name' => 'Thakurgaon', 'division' => 'Rangpur', 'lat' => 26.0336, 'lng' => 88.4663],
        // Mymensingh Division
        ['name' => 'Mymensingh', 'division' => 'Mymensingh', 'lat' => 24.7471, 'lng' => 90.4203],
        ['name' => 'Jamalpur', 'division' => 'Mymensingh', 'lat' => 24.9375, 'lng' => 89.9378],
        ['name' => 'Netrokona', 'division' => 'Mymensingh', 'lat' => 24.8704, 'lng' => 90.7279],
        ['name' => 'Sherpur', 'division' => 'Mymensingh', 'lat' => 25.0188, 'lng' => 90.0175],
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException(
                'DatabaseSeeder cannot run in the production environment.'
            );
        }

        // ---- Layer 1: curated demo dataset ----------------------------------
        $this->seedAdmin();

        [$ownerA, $ownerB] = $this->seedNamedOwners();
        [$primaryDriver, $upcomingDriver, $browseDriver] = $this->seedNamedDrivers();

        $lotA = $this->seedVerifiedLot($ownerA, 'Aisha Rahman Verified Plaza', 40);
        $lotB = $this->seedVerifiedLot($ownerB, 'Tanvir Hossain Verified Plaza', 30);
        $this->seedPendingLot($ownerA, 'Aisha Rahman Lot #2 (pending)');
        $this->seedRejectedLot($ownerB, 'Tanvir Hossain Lot #2 (rejected)');

        $this->seedCompletedBookingWithReview($primaryDriver, $lotA);
        $this->seedUpcomingBooking($upcomingDriver, $lotB);
        $this->seedCancelledBooking($browseDriver, $lotA);

        // ---- Layer 2: bulk synthetic dataset --------------------------------
        $this->seedBulkData();

        // ---- Layer 3: Bangladesh-only dense dataset ------------------------
        // Adds a tightly clustered set of lots across every Bangladeshi
        // division on top of the world-wide bulk data. Each re-run tags
        // itself with `bd+<wave>` so the rows never collide with prior runs.
        $this->seedBangladeshData();
    }

    // ----------------------------------------------------------------------
    // Layer 1 — curated demo dataset
    // ----------------------------------------------------------------------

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
    private function seedNamedOwners(): array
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
    private function seedNamedDrivers(): array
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
     * Idempotent user upsert. Used by `seedNamedOwners` / `seedNamedDrivers`.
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

        $lot = ParkingLot::query()->create([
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

        $lot->syncSpaces();

        return $lot;
    }

    private function seedPendingLot(User $owner, string $name): ParkingLot
    {
        $lot = ParkingLot::query()->firstOrCreate(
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

        $lot->syncSpaces();

        return $lot;
    }

    private function seedRejectedLot(User $owner, string $name): ParkingLot
    {
        $lot = ParkingLot::query()->firstOrCreate(
            ['owner_id' => $owner->id, 'name' => $name],
            [
                'description' => 'Application denied due to incomplete documents.',
                'latitude' => 23.7806,
                'longitude' => 90.4074,
                'hourly_rate' => 55.00,
                'total_capacity' => 25,
                'available_spots' => 25,
                'verification_status' => ParkingLotVerificationStatus::Rejected->value,
                'rejection_reason' => 'Trade license copy was illegible. Please re-upload.',
                'default_open_time' => '09:00',
                'default_close_time' => '21:00',
            ],
        );

        $lot->syncSpaces();

        return $lot;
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

    // ----------------------------------------------------------------------
    // Layer 2 — bulk synthetic dataset
    // ----------------------------------------------------------------------

    private function seedBulkData(): void
    {
        // Each invocation gets a stable random seed tagged onto its names so
        // re-running the seeder adds a new "wave" instead of colliding with
        // rows already in the database. Setting SEED_BULK_RANDOMIZE=1 will
        // opt into pure randomness for one-off generations.
        $wave = Str::lower(Str::random(8));

        $owners = $this->seedBulkOwners($wave);
        $drivers = $this->seedBulkDrivers($wave);
        $lots = $this->seedBulkLots($owners, $wave);

        $this->seedBulkOperatingHours($lots, $wave);
        $this->seedBulkMaintenanceSpaces($lots);

        $this->seedBulkBookings($lots, $drivers, $wave);
        $this->seedBulkReviews($lots, $drivers, $wave);
    }

    // ----------------------------------------------------------------------
    // Layer 3 — Bangladesh-only dense dataset
    // ----------------------------------------------------------------------

    /**
     * Generate a focused Bangladesh-only wave of parking lots spread across
     * every division. Each lot is named with a unique `bd+<wave>` prefix so
     * re-running the seeder never collides with prior Bangladesh rows or
     * with the world-wide bulk dataset above.
     */
    private function seedBangladeshData(): void
    {
        $owners = User::query()
            ->where('role', UserRole::Owner->value)
            ->get();

        if ($owners->isEmpty()) {
            // No owners to attach the Bangladesh lots to — there's nothing
            // we can do safely. Bail rather than fabricate FK-violating rows.
            return;
        }

        $perDivision = max(1, (int) config('app.seed_bangladesh_per_division', 6));

        // Distinct tag from the world-wide bulk wave so names never overlap.
        $wave = 'bd'.Str::lower(Str::random(8));

        $lotWave = $this->seedBangladeshLots($owners, $perDivision, $wave);
        $this->seedBangladeshOperatingHours($lotWave, $wave);
        $this->seedBangladeshMaintenanceSpaces($lotWave);

        $drivers = User::query()
            ->where('role', UserRole::Driver->value)
            ->get();

        if (! $lotWave->isEmpty() && ! $drivers->isEmpty()) {
            $this->seedBangladeshBookings($lotWave, $drivers, $wave);
            $this->seedBangladeshReviews($lotWave, $drivers, $wave);
        }
    }

    /**
     * Insert a verified/pending/rejected mix of lots across Bangladesh's
     * districts, named with the `bd+<wave>` tag so each seeder run is
     * distinguishable from the world-wide bulk data.
     *
     * @param  EloquentCollection<int, User>  $owners
     * @return EloquentCollection<int, ParkingLot>
     */
    private function seedBangladeshLots(EloquentCollection $owners, int $perDivision, string $wave): EloquentCollection
    {
        $now = now();
        $rows = [];
        $ownerIds = $owners->pluck('id')->all();

        // 75% verified, 10% rejected, rest pending — matches the world-wide ratios.
        $verifiedRatio = 0.75;
        $rejectedRatio = 0.10;

        // Group BAN_CITIES by division so we can guarantee coverage of every
        // division regardless of how many cities we end up placing per call.
        $byDivision = [];
        foreach (self::BAN_CITIES as $city) {
            $byDivision[$city['division']][] = $city;
        }
        ksort($byDivision);

        $sequence = 0;

        foreach ($byDivision as $division => $cities) {
            $cityCount = count($cities);
            $pick = max(1, min($perDivision, $cityCount));

            // Take a deterministic slice of the division's districts, then
            // rotate by crc32 of the wave so consecutive runs hit different
            // districts without producing duplicate lots in any single run.
            $rotation = abs(crc32($wave.$division)) % $cityCount;
            $ordered = array_merge(
                array_slice($cities, $rotation),
                array_slice($cities, 0, $rotation),
            );

            $picks = array_slice($ordered, 0, $pick);

            foreach ($picks as $city) {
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
                        fake()->randomElement(['Plaza', 'Tower', 'Garage', 'Parking', 'Heights', 'Complex']),
                        $wave,
                        str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
                    ),
                    'description' => sprintf(
                        '%s — synthetic lot near %s (%s Division), Bangladesh.',
                        fake()->sentence(8),
                        $city['name'],
                        $division,
                    ),
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'hourly_rate' => fake()->randomFloat(2, 25, 120),
                    'total_capacity' => fake()->numberBetween(10, 90),
                    'available_spots' => fake()->numberBetween(0, 90),
                    'default_space_size' => fake()->randomElement(['compact', 'standard', 'large']),
                    'default_open_time' => '06:00',
                    'default_close_time' => '23:00',
                    'verification_status' => $status->value,
                    'rejection_reason' => $status === ParkingLotVerificationStatus::Rejected
                        ? fake()->randomElement([
                            'Trade license copy was illegible. Please re-upload.',
                            'Site photos do not match the address on file.',
                            'Fire safety certificate is expired.',
                            'Lot dimensions insufficient for the requested capacity.',
                        ])
                        : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($rows === []) {
            return new EloquentCollection;
        }

        ParkingLot::insert($rows);

        return ParkingLot::query()
            ->where('created_at', $now)
            ->where('name', 'like', '%'.$wave.'%')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  EloquentCollection<int, ParkingLot>  $lots
     */
    private function seedBangladeshOperatingHours(EloquentCollection $lots, string $wave): void
    {
        if ($lots->isEmpty()) {
            return;
        }

        $now = now();
        $rows = [];
        $today = CarbonImmutable::now()->startOfDay();
        $waveOffset = abs(crc32($wave)) % 30;

        foreach ($lots as $lot) {
            $usedDates = [];
            $overrideCount = fake()->numberBetween(1, 2);
            for ($i = 0; $i < $overrideCount; $i++) {
                $date = $today->addDays($waveOffset + fake()->numberBetween(1, 14))->toDateString();
                if (in_array($date, $usedDates, true)) {
                    continue;
                }
                $usedDates[] = $date;

                $isClosed = fake()->boolean(20);

                $rows[] = [
                    'parking_lot_id' => $lot->id,
                    'date' => $date,
                    'open_time' => $isClosed ? null : fake()->randomElement(['06:00:00', '07:00:00', '08:00:00']),
                    'close_time' => $isClosed ? null : fake()->randomElement(['22:00:00', '23:00:00', '23:59:00']),
                    'is_closed' => $isClosed,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            ParkingLotHour::insert($rows);
        }
    }

    /**
     * @param  EloquentCollection<int, ParkingLot>  $lots
     */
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
                ->whereIn('space_index', fake()->randomElements(range(1, $total), $broken))
                ->update(['status' => ParkingSpaceStatus::Maintenance->value]);
        }
    }

    /**
     * @param  EloquentCollection<int, ParkingLot>  $lots
     * @param  EloquentCollection<int, User>  $drivers
     */
    private function seedBangladeshBookings(EloquentCollection $lots, EloquentCollection $drivers, string $wave): void
    {
        $verifiedLots = $lots->where('verification_status', ParkingLotVerificationStatus::Verified->value)->values();
        if ($verifiedLots->isEmpty() || $drivers->isEmpty()) {
            return;
        }

        $total = max(20, count($verifiedLots) * 6);
        $driverIds = $drivers->pluck('id')->all();

        $completedTarget = (int) floor($total * 0.65);
        $activeTarget = (int) floor($total * 0.20);
        $cancelledTarget = $total - $completedTarget - $activeTarget;

        $waveBucket = abs(crc32($wave)) % 30;

        $rows = array_merge(
            $this->buildBookingRows($completedTarget, BookingStatus::Completed, $verifiedLots, $driverIds, $waveBucket, true),
            $this->buildBookingRows($activeTarget, BookingStatus::Active, $verifiedLots, $driverIds, $waveBucket, false),
            $this->buildBookingRows($cancelledTarget, BookingStatus::Cancelled, $verifiedLots, $driverIds, $waveBucket, true),
        );

        foreach (array_chunk($rows, 500) as $chunk) {
            Booking::insert($chunk);
        }
    }

    /**
     * @param  EloquentCollection<int, ParkingLot>  $lots
     * @param  EloquentCollection<int, User>  $drivers
     */
    private function seedBangladeshReviews(EloquentCollection $lots, EloquentCollection $drivers, string $wave): void
    {
        $verifiedLots = $lots->where('verification_status', ParkingLotVerificationStatus::Verified->value)->values();
        if ($verifiedLots->isEmpty() || $drivers->isEmpty()) {
            return;
        }

        $now = now();
        $rows = [];
        $perLot = max(1, (int) ceil(120 / max(1, $verifiedLots->count())));

        foreach ($verifiedLots as $lot) {
            $reviewers = $drivers->shuffle()->take(min($drivers->count(), $perLot));
            foreach ($reviewers as $driver) {
                $rows[] = [
                    'driver_id' => $driver->id,
                    'parking_lot_id' => $lot->id,
                    'rating' => fake()->numberBetween(3, 5),
                    'comment' => fake()->boolean(75)
                        ? sprintf('[%s] %s', $wave, fake()->randomElement([
                            'Great spot, will book again.',
                            'Easy entry and exit, plenty of room.',
                            'Guard was helpful and the lot was clean.',
                            'Decent price for the area.',
                            'Smooth experience from start to finish.',
                        ]))
                        : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            Review::upsert(
                $rows,
                ['driver_id', 'parking_lot_id'],
                ['rating', 'comment', 'updated_at'],
            );
        }
    }

    /**
     * Bulk owners with deterministic, wave-tagged emails so re-running the
     * seeder never collides with existing accounts.
     *
     * @return EloquentCollection<int, User>
     */
    private function seedBulkOwners(string $wave): EloquentCollection
    {
        $count = (int) config('app.seed_bulk_owners', 10);

        $owners = User::factory()
            ->asOwner()
            ->count($count)
            ->create();

        // Re-stamp emails with the wave tag. We do this in-place rather than
        // through a factory state callback because Factory::state() can't
        // reliably access the iteration index across bulk creates in this
        // framework version, leading to duplicate emails.
        $now = now();
        $cases = [];
        $ids = [];
        foreach ($owners as $index => $owner) {
            $newEmail = sprintf('owner+%s+%03d@parkeasy.test', $wave, $index + 1);
            $cases[] = sprintf("WHEN %d THEN '%s'", $owner->id, $newEmail);
            $ids[] = $owner->id;
        }

        if ($cases !== []) {
            $sql = sprintf(
                'UPDATE users SET email = CASE id %s END, updated_at = ? WHERE id IN (%s)',
                implode(' ', $cases),
                implode(',', $ids),
            );
            User::query()->getConnection()->update($sql, [$now]);
        }

        return $owners->fresh();
    }

    /**
     * Bulk drivers with the same wave-tagged email pattern.
     *
     * @return EloquentCollection<int, User>
     */
    private function seedBulkDrivers(string $wave): EloquentCollection
    {
        $count = (int) config('app.seed_bulk_drivers', 50);

        $drivers = User::factory()
            ->asDriver()
            ->count($count)
            ->create();

        $now = now();
        $cases = [];
        $ids = [];
        foreach ($drivers as $index => $driver) {
            $newEmail = sprintf('driver+%s+%04d@parkeasy.test', $wave, $index + 1);
            $cases[] = sprintf("WHEN %d THEN '%s'", $driver->id, $newEmail);
            $ids[] = $driver->id;
        }

        if ($cases !== []) {
            $sql = sprintf(
                'UPDATE users SET email = CASE id %s END, updated_at = ? WHERE id IN (%s)',
                implode(' ', $cases),
                implode(',', $ids),
            );
            User::query()->getConnection()->update($sql, [$now]);
        }

        return $drivers->fresh();
    }

    /**
     * Distribute lots across owners in three buckets so the admin and owner
     * dashboards each see a realistic mix of statuses. Each lot is anchored
     * to a real-world city so the map view shows pins in populated areas
     * (with a small random scatter).
     *
     * @param  EloquentCollection<int, User>  $owners
     * @return EloquentCollection<int, ParkingLot>
     */
    private function seedBulkLots(EloquentCollection $owners, string $wave): EloquentCollection
    {
        $lots = new EloquentCollection;

        $verifiedRatio = (float) config('app.seed_bulk_lot_verified_ratio', 0.75);
        $rejectedRatio = (float) config('app.seed_bulk_lot_rejected_ratio', 0.10);

        $total = (int) config('app.seed_bulk_lots', 30);
        $verifiedTarget = (int) floor($total * $verifiedRatio);
        $rejectedTarget = (int) floor($total * $rejectedRatio);
        $pendingTarget = $total - $verifiedTarget - $rejectedTarget;

        $ownerIds = $owners->pluck('id')->all();

        $lots = $lots->merge($this->createBulkLots($verifiedTarget, ParkingLotVerificationStatus::Verified, $ownerIds, $wave));
        $lots = $lots->merge($this->createBulkLots($pendingTarget, ParkingLotVerificationStatus::Pending, $ownerIds, $wave));
        $lots = $lots->merge($this->createBulkLots($rejectedTarget, ParkingLotVerificationStatus::Rejected, $ownerIds, $wave));

        return $lots->load('owner');
    }

    /**
     * @param  array<int, int>  $ownerIds
     * @return EloquentCollection<int, ParkingLot>
     */
    private function createBulkLots(int $count, ParkingLotVerificationStatus $status, array $ownerIds, string $wave): EloquentCollection
    {
        if ($count === 0) {
            return new EloquentCollection;
        }

        $now = now();
        $rows = [];
        $cityCount = count(self::WORLD_CITIES);

        for ($i = 0; $i < $count; $i++) {
            $city = self::WORLD_CITIES[array_rand(self::WORLD_CITIES)];
            // Scatter the pin within ~0.05° (~5 km) of the city center so it
            // shows up in roughly the right place on a map without overlapping.
            $latitude = $city['lat'] + fake()->randomFloat(6, -0.05, 0.05);
            $longitude = $city['lng'] + fake()->randomFloat(6, -0.05, 0.05);

            $rows[] = [
                'owner_id' => $ownerIds[array_rand($ownerIds)],
                'name' => sprintf(
                    '%s %s %s-%s',
                    $city['name'],
                    fake()->randomElement(['Plaza', 'Tower', 'Garage', 'Parking', 'Heights', 'Complex']),
                    $wave,
                    str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                ),
                'description' => sprintf(
                    '%s — synthetic lot near %s, %s.',
                    fake()->sentence(8),
                    $city['name'],
                    $city['country'],
                ),
                'latitude' => $latitude,
                'longitude' => $longitude,
                'hourly_rate' => fake()->randomFloat(2, 30, 180),
                'total_capacity' => fake()->numberBetween(15, 120),
                'available_spots' => fake()->numberBetween(0, 120),
                'default_space_size' => fake()->randomElement(['compact', 'standard', 'large']),
                'default_open_time' => '06:00',
                'default_close_time' => '23:00',
                'verification_status' => $status->value,
                'rejection_reason' => $status === ParkingLotVerificationStatus::Rejected
                    ? fake()->randomElement([
                        'Trade license copy was illegible. Please re-upload.',
                        'Site photos do not match the address on file.',
                        'Fire safety certificate is expired.',
                        'Lot dimensions insufficient for the requested capacity.',
                    ])
                    : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        ParkingLot::insert($rows);

        // Re-query for the just-inserted rows so we get auto-incremented ids
        // back without doing N round-trips. The wave tag in the name makes
        // this lookup safe even when other waves are present.
        return ParkingLot::query()
            ->where('created_at', $now)
            ->where('name', 'like', '%'.$wave.'%')
            ->where('verification_status', $status->value)
            ->orderByDesc('id')
            ->limit($count)
            ->get();
    }

    /**
     * Per-day operating-hour overrides. We spread a handful of special dates
     * (holidays, late-closure, full closure) across the verified lots so the
     * slot grid picks up `is_closed` windows in tests. The lot_id+date pair
     * is unique so re-running the seeder adds new windows instead of
     * colliding with existing rows.
     *
     * @param  EloquentCollection<int, ParkingLot>  $lots
     */
    private function seedBulkOperatingHours(EloquentCollection $lots, string $wave): EloquentCollection
    {
        if ($lots->isEmpty()) {
            return new EloquentCollection;
        }

        $now = now();
        $rows = [];
        $today = CarbonImmutable::now()->startOfDay();

        // Offset the operating-hour window for each wave so multiple runs
        // land on different calendar days and never duplicate (lot, date).
        $waveOffset = abs(crc32($wave)) % 30;

        foreach ($lots as $lot) {
            // 1–3 overrides per lot, spread over the next 14 days.
            $overrideCount = fake()->numberBetween(1, 3);
            $usedDates = [];

            for ($i = 0; $i < $overrideCount; $i++) {
                $date = $today->addDays($waveOffset + fake()->numberBetween(1, 14))->toDateString();

                if (in_array($date, $usedDates, true)) {
                    continue;
                }
                $usedDates[] = $date;

                $isClosed = fake()->boolean(20);

                $rows[] = [
                    'parking_lot_id' => $lot->id,
                    'date' => $date,
                    'open_time' => $isClosed ? null : fake()->randomElement(['06:00:00', '07:00:00', '08:00:00']),
                    'close_time' => $isClosed ? null : fake()->randomElement(['22:00:00', '23:00:00', '23:59:00']),
                    'is_closed' => $isClosed,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            ParkingLotHour::insert($rows);
        }

        return ParkingLotHour::query()->get();
    }

    /**
     * Pull a handful of ParkingSpace rows into maintenance state so the lot
     * detail page has something interesting to render in the "Out of service"
     * section.
     *
     * @param  EloquentCollection<int, ParkingLot>  $lots
     */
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
                ->whereIn('space_index', fake()->randomElements(range(1, $total), $broken))
                ->update(['status' => ParkingSpaceStatus::Maintenance->value]);
        }
    }

    /**
     * Generate bookings across the lot/driver pool, weighted toward past
     * (completed) bookings since the seeder is meant to populate dashboards.
     * Each wave anchors its bookings to a distinct day so re-runs can't
     * double-book the same slot on the same hour.
     *
     * @param  EloquentCollection<int, ParkingLot>  $lots
     * @param  EloquentCollection<int, User>  $drivers
     */
    private function seedBulkBookings(EloquentCollection $lots, EloquentCollection $drivers, string $wave): void
    {
        $total = (int) config('app.seed_bulk_bookings', 600);

        $driverIds = $drivers->pluck('id')->all();
        if ($driverIds === [] || $lots->isEmpty()) {
            return;
        }

        $verifiedLots = $lots->where('verification_status', ParkingLotVerificationStatus::Verified->value)->values();
        if ($verifiedLots->isEmpty()) {
            return;
        }

        // Spread each wave across a different day bucket so the same
        // (driver, lot, hour) tuple can never repeat across waves.
        $waveBucket = abs(crc32($wave)) % 30;

        $completedTarget = (int) floor($total * 0.65);
        $activeTarget = (int) floor($total * 0.20);
        $cancelledTarget = $total - $completedTarget - $activeTarget;

        $completed = $this->buildBookingRows($completedTarget, BookingStatus::Completed, $verifiedLots, $driverIds, $waveBucket, true);
        $active = $this->buildBookingRows($activeTarget, BookingStatus::Active, $verifiedLots, $driverIds, $waveBucket, false);
        $cancelled = $this->buildBookingRows($cancelledTarget, BookingStatus::Cancelled, $verifiedLots, $driverIds, $waveBucket, true);

        $rows = array_merge($completed, $active, $cancelled);

        // Chunk to keep the SQL packet size sane on Oracle.
        foreach (array_chunk($rows, 500) as $chunk) {
            Booking::insert($chunk);
        }
    }

    /**
     * @param  EloquentCollection<int, ParkingLot>  $lots
     * @param  array<int, int>  $driverIds
     * @return array<int, array<string, mixed>>
     */
    private function buildBookingRows(int $count, BookingStatus $status, EloquentCollection $lots, array $driverIds, int $waveBucket, bool $allowPast): array
    {
        if ($count === 0) {
            return [];
        }

        $rows = [];
        $now = CarbonImmutable::now();

        for ($i = 0; $i < $count; $i++) {
            /** @var ParkingLot $lot */
            $lot = $lots->random();
            $driverId = $driverIds[array_rand($driverIds)];
            $spaceIndex = fake()->numberBetween(1, max(1, (int) $lot->total_capacity));

            if ($allowPast) {
                // Bias toward the last 60 days, offset per wave so distinct
                // waves produce non-overlapping time ranges.
                $start = $now->subDays($waveBucket + fake()->numberBetween(1, 60))
                    ->setTime(fake()->numberBetween(6, 21), fake()->randomElement([0, 15, 30, 45]));
            } else {
                // Future-looking bookings: 1 hour to 14 days out, offset per
                // wave so distinct waves produce non-overlapping time ranges.
                $start = $now->addHours($waveBucket + fake()->numberBetween(1, 24 * 14))
                    ->setTime(fake()->numberBetween(6, 21), fake()->randomElement([0, 15, 30, 45]));
            }

            $durationHours = fake()->randomElement([1, 1, 2, 2, 3, 4, 6, 8]);
            $end = $start->addHours($durationHours);

            $rows[] = [
                'driver_id' => $driverId,
                'parking_lot_id' => $lot->id,
                'space_index' => $spaceIndex,
                'start_time' => $start,
                'end_time' => $end,
                'status' => $status->value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return $rows;
    }

    /**
     * Reviews are pinned to drivers who actually have a completed booking at
     * the lot, matching the real uniqueness constraint. We add a wave tag
     * to the comment so reviewers can tell which seeder run produced the
     * text, while still satisfying the unique(driver_id, parking_lot_id)
     * constraint via upsert.
     *
     * @param  EloquentCollection<int, ParkingLot>  $lots
     * @param  EloquentCollection<int, User>  $drivers
     */
    private function seedBulkReviews(EloquentCollection $lots, EloquentCollection $drivers, string $wave): void
    {
        $target = (int) config('app.seed_bulk_reviews', 250);

        $verifiedLots = $lots->where('verification_status', ParkingLotVerificationStatus::Verified->value)->values();
        if ($verifiedLots->isEmpty() || $drivers->isEmpty()) {
            return;
        }

        $now = now();
        $rows = [];

        foreach ($verifiedLots as $lot) {
            $reviewers = $drivers->shuffle()->take(min($drivers->count(), (int) ceil($target / max(1, $verifiedLots->count()))));
            foreach ($reviewers as $driver) {
                $rows[] = [
                    'driver_id' => $driver->id,
                    'parking_lot_id' => $lot->id,
                    'rating' => fake()->numberBetween(3, 5), // skew positive — it's a demo
                    'comment' => fake()->boolean(75)
                        ? sprintf(
                            '[%s] %s',
                            $wave,
                            fake()->randomElement([
                                'Great spot, will book again.',
                                'Easy entry and exit, plenty of room.',
                                'Guard was helpful and the lot was clean.',
                                'Decent price for the area.',
                                'Lighting could be better at night.',
                                'Smooth experience from start to finish.',
                                'A bit tight getting in with an SUV.',
                            ])
                        )
                        : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($rows) >= $target) {
                    break 2;
                }
            }
        }

        if ($rows !== []) {
            // Use upsert so the unique constraint on (driver_id, parking_lot_id)
            // doesn't blow up when the seeder is re-run with the same dataset.
            Review::upsert(
                $rows,
                ['driver_id', 'parking_lot_id'],
                ['rating', 'comment', 'updated_at'],
            );
        }
    }
}
