<?php

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    /**
     * Determine whether the user can create a review for the given lot.
     */
    public function create(User $user, ParkingLot $lot): bool
    {
        if (! $user->isDriver()) {
            return false;
        }

        if ((int) $lot->owner_id === (int) $user->user_id) {
            return false;
        }

        $alreadyReviewed = Review::query()
            ->whereHas('booking', function ($q) use ($user, $lot) {
                $q->where('user_id', $user->user_id)
                    ->whereHas('space', function ($sq) use ($lot) {
                        $sq->where('lot_id', $lot->lot_id);
                    });
            })
            ->exists();

        if ($alreadyReviewed) {
            return false;
        }

        return Booking::query()
            ->where('user_id', $user->user_id)
            ->whereHas('space', function ($sq) use ($lot) {
                $sq->where('lot_id', $lot->lot_id);
            })
            ->where('status', BookingStatus::Completed->value)
            ->exists();
    }
}
