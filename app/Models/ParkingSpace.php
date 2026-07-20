<?php

namespace App\Models;

use App\Enums\ParkingSpaceStatus;
use Database\Factories\ParkingSpaceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParkingSpace extends Model
{
    /** @use HasFactory<ParkingSpaceFactory> */
    use HasFactory;

    protected $primaryKey = 'space_id';

    protected $fillable = [
        'lot_id',
        'space_number',
        'status',
        'type',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lot_id' => 'integer',
            'space_number' => 'integer',
            'status' => ParkingSpaceStatus::class,
            'type' => 'string',
        ];
    }

    protected $attributes = [
        'status' => 10, // ParkingSpaceStatus::Open
    ];

    /**
     * @return BelongsTo<ParkingLot, $this>
     */
    public function lot(): BelongsTo
    {
        return $this->belongsTo(ParkingLot::class, 'lot_id', 'lot_id');
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'space_id', 'space_id');
    }
}
