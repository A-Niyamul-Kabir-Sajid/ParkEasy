<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class OwnerRevenueService
{
    /**
     * Compute the revenue snapshot for an owner across all of their lots.
     *
     * Revenue figures are sourced from completed payments on bookings that
     * belong to spaces in the owner's lots. This means the dashboard
     * reflects what drivers have actually paid, not just which bookings
     * happened to end in the past.
     */
    public function snapshotFor(User $owner, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();

        $payments = $this->completedPaymentsFor($owner)->get();

        $lifetime = $payments
            ->sum(fn (Payment $payment): float => (float) $payment->amount);

        $startOfMonth = $now->startOfMonth();

        $thisMonth = $payments
            ->filter(fn (Payment $payment) => $payment->created_at !== null
                && $payment->created_at->greaterThanOrEqualTo($startOfMonth)
                && $payment->created_at->lessThanOrEqualTo($now))
            ->sum(fn (Payment $payment): float => (float) $payment->amount);

        $paidBookings = Booking::query()
            ->whereIn('space_id', $this->spaceIdsFor($owner))
            ->whereHas('payment', fn (Builder $query) => $query->where('status', PaymentStatus::Completed->value))
            ->pluck('booking_id');

        $completedBookings = Booking::query()
            ->whereIn('booking_id', $paidBookings)
            ->where('status', BookingStatus::Completed->value)
            ->count();

        $upcomingBookings = Booking::query()
            ->whereIn('space_id', $this->spaceIdsFor($owner))
            ->where('status', BookingStatus::Active->value)
            ->where('start_time', '>=', $now)
            ->count();

        return [
            'lifetime' => round($lifetime, 2),
            'this_month' => round($thisMonth, 2),
            'paid_bookings' => $paidBookings->count(),
            'completed_bookings' => $completedBookings,
            'upcoming_bookings' => (int) $upcomingBookings,
        ];
    }

    /**
     * @return Collection<int, int>
     */
    private function spaceIdsFor(User $owner): Collection
    {
        return $owner->parkingLots()
            ->with('spaces')
            ->get()
            ->flatMap(fn ($lot) => $lot->spaces)
            ->pluck('space_id');
    }

    /**
     * @return Builder<Payment>
     */
    private function completedPaymentsFor(User $owner): Builder
    {
        $lotIds = $owner->parkingLots()->pluck('lot_id');

        return Payment::query()
            ->whereHas('booking.space.lot', function (Builder $query) use ($lotIds): void {
                $query->whereIn('parking_lots.lot_id', $lotIds);
            })
            ->where('status', PaymentStatus::Completed->value);
    }
}
