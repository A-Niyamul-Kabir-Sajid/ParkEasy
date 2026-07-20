<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ParkingSpace;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class OwnerRevenueService
{
    /**
     * Compute the revenue snapshot for an owner across all of their lots.
     */
    public function snapshotFor(User $owner, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();

        $bookings = $this->completedBookingsFor($owner)->get();

        $lifetime = $bookings
            ->filter(fn (Booking $booking): bool => $booking->end_time->lessThanOrEqualTo($now))
            ->sum(fn (Booking $booking): float => $booking->totalCost());

        $startOfMonth = $now->startOfMonth();

        $thisMonth = $bookings
            ->filter(fn (Booking $booking): bool => $booking->end_time->greaterThanOrEqualTo($startOfMonth)
                && $booking->end_time->lessThanOrEqualTo($now))
            ->sum(fn (Booking $booking): float => $booking->totalCost());

        $upcomingBookings = Booking::query()
            ->whereIn('space_id', $this->spaceIdsFor($owner))
            ->where('status', BookingStatus::Active->value)
            ->where('start_time', '>=', $now)
            ->count();

        return [
            'lifetime' => round($lifetime, 2),
            'this_month' => round($thisMonth, 2),
            'completed_bookings' => $bookings->count(),
            'upcoming_bookings' => (int) $upcomingBookings,
        ];
    }

    /**
     * @return Collection<int, int>
     */
    private function spaceIdsFor(User $owner): Collection
    {
        return ParkingSpace::query()
            ->whereIn('lot_id', $owner->parkingLots()->pluck('lot_id'))
            ->pluck('space_id');
    }

    /**
     * @return Builder<Booking>
     */
    private function completedBookingsFor(User $owner): Builder
    {
        return Booking::query()
            ->whereIn('space_id', $this->spaceIdsFor($owner))
            ->where('status', BookingStatus::Completed->value);
    }
}
