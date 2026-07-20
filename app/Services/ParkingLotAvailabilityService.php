<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\ParkingLotVerificationStatus;
use App\Models\ParkingLot;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ParkingLotAvailabilityService
{
    /**
     * Compute the available spot count for a single lot.
     */
    public function availableSpotsNow(ParkingLot $lot, ?Carbon $now = null): int
    {
        if ($lot->verification_status !== ParkingLotVerificationStatus::Verified) {
            return 0;
        }

        $now ??= Carbon::now();
        $total = (int) $lot->total_capacity;

        $live = max(0, $total - $this->activeBookingsCovering($lot, $now));

        return min($live, $total);
    }

    /**
     * Compute available spots for a collection of lots in a single query.
     *
     * @param  Collection<int, ParkingLot>  $lots
     * @return Collection<int, int> keyed by lot_id
     */
    public function availableSpotsForMany(Collection $lots, ?Carbon $now = null): Collection
    {
        if ($lots->isEmpty()) {
            return collect();
        }

        $now ??= Carbon::now();

        $live = ParkingLot::query()
            ->whereIn('lot_id', $lots->pluck('lot_id'))
            ->withCount([
                'bookings as active_now' => fn ($query) => $query
                    ->where('bookings.status', BookingStatus::Active->value)
                    ->where('start_time', '<=', $now)
                    ->where('end_time', '>=', $now),
            ])
            ->get()
            ->mapWithKeys(fn (ParkingLot $lot): array => [
                $lot->lot_id => max(0, (int) $lot->total_capacity - (int) $lot->active_now),
            ]);

        return $lots->mapWithKeys(fn (ParkingLot $lot): array => [
            $lot->lot_id => $lot->verification_status === ParkingLotVerificationStatus::Verified
                ? min(
                    (int) $lot->available_spots,
                    (int) $live->get($lot->lot_id, (int) $lot->total_capacity),
                    (int) $lot->total_capacity,
                )
                : 0,
        ]);
    }

    /**
     * Count active bookings whose time window contains `now`.
     */
    private function activeBookingsCovering(ParkingLot $lot, Carbon $now): int
    {
        return (int) $lot->bookings()
            ->where('bookings.status', BookingStatus::Active->value)
            ->where('start_time', '<=', $now)
            ->where('end_time', '>=', $now)
            ->count();
    }
}
