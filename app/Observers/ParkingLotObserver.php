<?php

namespace App\Observers;

use App\Models\ParkingLot;
use Illuminate\Support\Facades\DB;

class ParkingLotObserver
{
    /**
     * Handle the ParkingLot "saved" event.
     */
    public function saved(ParkingLot $lot): void
    {
        if (! $lot->wasChanged('total_capacity') && $lot->wasRecentlyCreated === false) {
            return;
        }

        DB::transaction(function () use ($lot): void {
            $lot->syncSpaces();
        });
    }
}
