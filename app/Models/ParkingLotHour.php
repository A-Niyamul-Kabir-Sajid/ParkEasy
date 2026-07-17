<?php

namespace App\Models;

use Database\Factories\ParkingLotHourFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $parking_lot_id
 * @property \Illuminate\Support\Carbon $date
 * @property string|null $open_time
 * @property string|null $close_time
 * @property bool $is_closed
 */
class ParkingLotHour extends Model
{
    /** @use HasFactory<ParkingLotHourFactory> */
    use HasFactory;

    protected $fillable = [
        'parking_lot_id',
        'date',
        'open_time',
        'close_time',
        'is_closed',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_closed' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<ParkingLot, $this>
     */
    public function parkingLot(): BelongsTo
    {
        return $this->belongsTo(ParkingLot::class);
    }

    /**
     * Effective open time for the lot on this override date.
     */
    public function effectiveOpenTime(): string
    {
        return $this->normalizeTime($this->open_time, '00:00:00');
    }

    /**
     * Effective close time for the lot on this override date.
     */
    public function effectiveCloseTime(): string
    {
        return $this->normalizeTime($this->close_time, '23:59:59');
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function operatingWindow(): array
    {
        return [$this->effectiveOpenTime(), $this->effectiveCloseTime()];
    }

    /**
     * Build a Carbon start/end pair for the operating window of the given date.
     *
     * @return array{0: Carbon, 1: Carbon}|null
     */
    public function windowForDate(Carbon $date): ?array
    {
        if ($this->is_closed) {
            return null;
        }

        $open = Carbon::parse($date->toDateString().' '.$this->effectiveOpenTime());
        $close = Carbon::parse($date->toDateString().' '.$this->effectiveCloseTime());

        return [$open, $close];
    }

    /**
     * Return HH:MM:SS for a TIME column value, padding to seconds if needed.
     */
    private function normalizeTime(mixed $value, string $fallback): string
    {
        if ($value === null || $value === '') {
            return $fallback;
        }

        $string = (string) $value;

        if (preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $string) === 1) {
            return strlen($string) === 5 ? $string.':00' : $string;
        }

        return $string;
    }
}
