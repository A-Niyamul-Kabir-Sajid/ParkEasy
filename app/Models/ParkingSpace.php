<?php

namespace App\Models;

use App\Enums\ParkingSpaceStatus;
use Database\Factories\ParkingSpaceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $parking_lot_id
 * @property int $space_index
 * @property string $size
 * @property ParkingSpaceStatus $status
 */
class ParkingSpace extends Model
{
    /** @use HasFactory<ParkingSpaceFactory> */
    use HasFactory;

    protected $fillable = [
        'parking_lot_id',
        'space_index',
        'size',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parking_lot_id' => 'integer',
            'space_index' => 'integer',
            'status' => ParkingSpaceStatus::class,
        ];
    }

    protected $attributes = [
        'status' => 10, // ParkingSpaceStatus::Open
        'size' => 'standard',
    ];

    /**
     * @return BelongsTo<ParkingLot, $this>
     */
    public function parkingLot(): BelongsTo
    {
        return $this->belongsTo(ParkingLot::class);
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'parking_lot_id', 'parking_lot_id')
            ->whereColumn('bookings.space_index', 'parking_spaces.space_index');
    }
}
