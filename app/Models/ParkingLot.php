<?php

namespace App\Models;

use App\Enums\ParkingLotVerificationStatus;
use App\Enums\ParkingSpaceStatus;
use Database\Factories\ParkingLotFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class ParkingLot extends Model
{
    /** @use HasFactory<ParkingLotFactory> */
    use HasFactory;

    protected $primaryKey = 'lot_id';

    /**
     * Expose the primary key via the conventional `id` attribute so that
     * `$lot->id` resolves to the `lot_id` value across the codebase and
     * tests without changing the underlying schema (column stays `lot_id`).
     */
    public function getIdAttribute(): int
    {
        return (int) $this->lot_id;
    }

    protected $fillable = [
        'owner_id',
        'name',
        'description',
        'latitude',
        'longitude',
        'hourly_rate',
        'total_capacity',
        'available_spots',
        'verification_status',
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
            'verification_status' => ParkingLotVerificationStatus::class,
        ];
    }

    protected $attributes = [
        'verification_status' => ParkingLotVerificationStatus::Pending->value,
        'available_spots' => 0,
    ];

    public function getAvailableSpotsAttribute(?int $value): int
    {
        return (int) ($value ?? 0);
    }

    public function getRejectionReasonAttribute(): ?string
    {
        return $this->verificationRequests()
            ->where('status', 'rejected')
            ->latest()
            ->first()?->rejection_reason;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id', 'user_id');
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
     * @return HasManyThrough<Review, Booking, $this>
     */
    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(
            Review::class,
            Booking::class,
            'parking_spaces.lot_id', // Qualified intermediate foreign key linking to parking_lots
            'booking_id',            // Foreign key on reviews table linking to bookings
            'lot_id',                // Local key on parking_lots
            'booking_id'             // Local key on bookings
        )->join('parking_spaces', 'parking_spaces.space_id', '=', 'bookings.space_id');
    }

    /**
     * @return HasManyThrough<Booking, ParkingSpace, $this>
     */
    public function bookings(): HasManyThrough
    {
        return $this->hasManyThrough(
            Booking::class,
            ParkingSpace::class,
            'lot_id',
            'space_id',
            'lot_id',
            'space_id'
        );
    }

    /**
     * @return HasMany<ParkingSpace, $this>
     */
    public function spaces(): HasMany
    {
        return $this->hasMany(ParkingSpace::class, 'lot_id', 'lot_id');
    }

    /**
     * @return HasMany<VerificationRequest, $this>
     */
    public function verificationRequests(): HasMany
    {
        return $this->hasMany(VerificationRequest::class, 'lot_id', 'lot_id');
    }

    /**
     * Every payment made for bookings on any of the spaces in this lot.
     *
     * @return HasManyThrough<Payment, Booking, $this>
     */
    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(
            Payment::class,
            Booking::class,
            'space_id',
            'booking_id',
            'lot_id',
            'booking_id'
        )->join('parking_spaces', 'parking_spaces.space_id', '=', 'bookings.space_id');
    }

    /**
     * Reconcile the lot's ParkingSpace rows with `total_capacity`.
     */
    public function syncSpaces(): void
    {
        $desired = max(0, (int) $this->total_capacity);
        $existing = $this->spaces()->orderBy('space_number')->get();
        $current = $existing->count();

        if ($current === $desired) {
            return;
        }

        if ($current > $desired) {
            $this->spaces()
                ->where('space_number', '>', $desired)
                ->delete();

            return;
        }

        $nextIndex = $current + 1;
        $rows = [];
        $now = now();
        for ($i = $nextIndex; $i <= $desired; $i++) {
            $rows[] = [
                'lot_id' => $this->lot_id,
                'space_number' => $i,
                'type' => 'standard',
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

    public function spaceCount(): int
    {
        return max(0, min((int) $this->total_capacity, 200));
    }
}
