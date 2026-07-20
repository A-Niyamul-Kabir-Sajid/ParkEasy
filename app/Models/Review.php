<?php

namespace App\Models;

use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory;

    protected $primaryKey = 'review_id';

    protected $fillable = [
        'booking_id',
        'rating',
        'comment',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id', 'booking_id');
    }

    /**
     * @return HasOneThrough<User, Booking, $this>
     */
    public function driver(): HasOneThrough
    {
        return $this->hasOneThrough(
            User::class,
            Booking::class,
            'booking_id', // FK on Booking table
            'user_id',    // FK on User table
            'booking_id', // Local key on Review table
            'user_id'     // Local key on Booking table
        );
    }

    public function getParkingLotAttribute()
    {
        return $this->booking?->parkingLot;
    }

    /**
     * @param  Builder<Review>  $query
     * @return Builder<Review>
     */
    public function scopeForLot(Builder $query, ParkingLot $lot): Builder
    {
        return $query->whereHas('booking.space', function ($q) use ($lot) {
            $q->where('lot_id', $lot->lot_id);
        });
    }
}
