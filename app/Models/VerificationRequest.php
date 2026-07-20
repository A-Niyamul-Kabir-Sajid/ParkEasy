<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationRequest extends Model
{
    use HasFactory;

    protected $primaryKey = 'request_id';

    protected $fillable = [
        'lot_id',
        'status',
        'rejection_reason',
        'requested_by',
    ];

    /**
     * @return BelongsTo<ParkingLot, $this>
     */
    public function lot(): BelongsTo
    {
        return $this->belongsTo(ParkingLot::class, 'lot_id', 'lot_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by', 'user_id');
    }
}
