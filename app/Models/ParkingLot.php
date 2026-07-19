<?php

namespace App\Models;

use App\Casts\TimeOnly;
use App\Enums\ParkingLotVerificationStatus;
use App\Enums\ParkingSpaceStatus;
use Carbon\CarbonInterface;
use Database\Factories\ParkingLotFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $owner_id
 * @property string $name
 * @property string|null $description
 * @property string $latitude
 * @property string $longitude
 * @property string $hourly_rate
 * @property int $total_capacity
 * @property int $available_spots
 * @property ParkingLotVerificationStatus $verification_status
 */
class ParkingLot extends Model
{
    /** @use HasFactory<ParkingLotFactory> */
    use HasFactory;

    protected $fillable = [
        'owner_id',
        'name',
        'description',
        'latitude',
        'longitude',
        'hourly_rate',
        'total_capacity',
        'available_spots',
        'default_space_size',
        'default_open_time',
        'default_close_time',
        'verification_status',
        'rejection_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'owner_id' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'hourly_rate' => 'decimal:2',
            'total_capacity' => 'integer',
            'available_spots' => 'integer',
            'default_open_time' => TimeOnly::class,
            'default_close_time' => TimeOnly::class,
            'verification_status' => ParkingLotVerificationStatus::class,
        ];
    }

    protected $attributes = [
        'verification_status' => ParkingLotVerificationStatus::Pending->value,
        'available_spots' => 0,
        'default_space_size' => 'standard',
        'default_open_time' => '06:00:00',
        'default_close_time' => '23:00:00',
    ];

    public function getAvailableSpotsAttribute(?int $value): int
    {
        if (! $this->exists) {
            return $value ?? 0;
        }

        return app(
            \App\Services\ParkingLotAvailabilityService::class,
        )->availableSpotsNow($this);
    }

    /**
     * Mutate the `$attributes` defaults into the right DB representation
     * for the current driver. Oracle stores time-only values in DATE
     * columns, so the bound value must include a date portion.
     *
     * @return array<string, mixed>
     */
    public function getAttributes(): array
    {
        $attrs = parent::getAttributes();

        if (config('database.default') === 'oracle') {
            foreach (['default_open_time', 'default_close_time'] as $key) {
                if (isset($attrs[$key]) && preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $attrs[$key])) {
                    $attrs[$key] = '1900-01-01 '.$attrs[$key];
                }
            }
        }

        return $attrs;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @param  Builder<ParkingLot>  $query
     * @return Builder<ParkingLot>
     */
    public function scopeOwnedBy(Builder $query, User $owner): Builder
    {
        return $query->whereBelongsTo($owner, 'owner');
    }

    public function isPending(): bool
    {
        return $this->verification_status === ParkingLotVerificationStatus::Pending;
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * @return HasMany<ParkingSpace, $this>
     */
    public function spaces(): HasMany
    {
        return $this->hasMany(ParkingSpace::class);
    }

    /**
     * Reconcile the lot's ParkingSpace rows with `total_capacity`.
     *
     * - Trims excess spaces (the highest space_index values) when capacity shrinks.
     * - Appends new spaces with the lot's `default_space_size` when capacity grows.
     * - No-op when `total_capacity` is unchanged.
     */
    public function syncSpaces(): void
    {
        $desired = max(0, (int) $this->total_capacity);
        $existing = $this->spaces()->orderBy('space_index')->get();
        $current = $existing->count();

        if ($current === $desired) {
            return;
        }

        if ($current > $desired) {
            $this->spaces()
                ->where('space_index', '>', $desired)
                ->delete();

            return;
        }

        $nextIndex = $current + 1;
        $rows = [];
        $now = now();
        for ($i = $nextIndex; $i <= $desired; $i++) {
            $rows[] = [
                'parking_lot_id' => $this->id,
                'space_index' => $i,
                'size' => $this->default_space_size,
                'status' => ParkingSpaceStatus::Open->value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            ParkingSpace::insert($rows);
        }
    }

    public function averageRating(): ?float
    {
        $avg = $this->reviews()->avg('rating');

        return $avg === null ? null : round((float) $avg, 2);
    }

    public function reviewCount(): int
    {
        return (int) $this->reviews()->count();
    }

    /**
     * Per-date operating-hour overrides for the lot.
     *
     * @return HasMany<ParkingLotHour, $this>
     */
    public function operatingHours(): HasMany
    {
        return $this->hasMany(ParkingLotHour::class);
    }

    /**
     * Number of bookable spaces the lot exposes in the slot grid.
     * Capped at 200 to keep the grid responsive.
     */
    public function spaceCount(): int
    {
        return max(0, min((int) $this->total_capacity, 200));
    }

    /**
     * Get the operating-hour override for a given date, if any.
     */
    public function operatingHourFor(string|Carbon\Carbon $date): ?ParkingLotHour
    {
        $dateString = $date instanceof CarbonInterface
            ? $date->toDateString()
            : $date;

        return $this->operatingHours()
            ->where('date', $dateString)
            ->first();
    }

    /**
     * Whether the lot is open at all on the given date.
     */
    public function isOpenOn(CarbonInterface $date): bool
    {
        $override = $this->operatingHourFor($date);

        if ($override !== null) {
            return ! $override->is_closed;
        }

        return true;
    }

    /**
     * Operating window for the given date.
     *
     * @return array{0: \Carbon\Carbon, 1: \Carbon\Carbon}|null
     */
    public function operatingWindowFor(CarbonInterface $date): ?array
    {
        $override = $this->operatingHourFor($date);

        if ($override !== null) {
            return $override->windowForDate($date);
        }

        $openTime = $this->default_open_time instanceof CarbonInterface
            ? $this->default_open_time->format('H:i:s')
            : (string) $this->default_open_time;
        $closeTime = $this->default_close_time instanceof CarbonInterface
            ? $this->default_close_time->format('H:i:s')
            : (string) $this->default_close_time;
        $open = $date->copy()->setTimeFromTimeString($openTime);
        $close = $date->copy()->setTimeFromTimeString($closeTime);

        return [$open, $close];
    }
}
