<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Carbon\CarbonInterface;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected $primaryKey = 'booking_id';

    protected $fillable = [
        'user_id',
        'space_id',
        'booking_date',
        'start_time',
        'end_time',
        'total_fee',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'status' => BookingStatus::class,
            'total_fee' => 'decimal:2',
        ];
    }

    protected $attributes = [
        'status' => 10, // BookingStatus::Active
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /**
     * Alias for user() to support existing codebase references.
     *
     * @return BelongsTo<User, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /**
     * @return BelongsTo<ParkingSpace, $this>
     */
    public function space(): BelongsTo
    {
        return $this->belongsTo(ParkingSpace::class, 'space_id', 'space_id');
    }

    /**
     * @return HasOneThrough<ParkingLot, ParkingSpace, $this>
     */
    public function parkingLot(): HasOneThrough
    {
        return $this->hasOneThrough(
            ParkingLot::class,
            ParkingSpace::class,
            'space_id',     // FK on ParkingSpace
            'lot_id',       // FK on ParkingLot
            'space_id',     // Local key on Booking
            'lot_id'        // Local key on ParkingSpace
        );
    }

    /**
     * @return HasOne<Review, $this>
     */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class, 'booking_id', 'booking_id');
    }

    /**
     * @return HasOne<Payment, $this>
     */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'booking_id', 'booking_id');
    }

    public function getSpaceIndexAttribute(): ?int
    {
        return $this->space?->space_number;
    }

    public function getSpaceLabelAttribute(): string
    {
        $number = $this->space?->space_number;

        return $number ? sprintf('Parking No %02d', $number) : 'N/A';
    }

    public function hours(): float
    {
        $diff = $this->start_time->diffInMinutes($this->end_time);

        return round($diff / 60, 2);
    }

    public function totalCost(): float
    {
        return (float) $this->total_fee;
    }

    public function isReviewable(): bool
    {
        return $this->status === BookingStatus::Completed
            && $this->parkingLot !== null
            && $this->review === null;
    }

    public function isCancellable(): bool
    {
        return in_array($this->status, [BookingStatus::Active, BookingStatus::PendingPayment], true)
            && $this->start_time->isFuture();
    }

    /**
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    public function scopeForDriver(Builder $query, User $driver): Builder
    {
        return $query->where('user_id', $driver->user_id);
    }

    /**
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', BookingStatus::Active->value);
    }

    /**
     * Restrict to bookings that overlap the given window for the same space.
     *
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    public function scopeOverlapping(Builder $query, int $spaceId, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return $query
            ->where('space_id', $spaceId)
            ->where('status', BookingStatus::Active->value)
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start);
    }
}
