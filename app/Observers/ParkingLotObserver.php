<?php

namespace App\Observers;

use App\Models\ParkingLot;
use Illuminate\Support\Facades\DB;

class ParkingLotObserver
{
    /**
     * Handle the ParkingLot "saved" event.
     *
     * Reconciles the lot's ParkingSpace rows with `total_capacity` whenever
     * the lot is created or updated. Centralizing this here means the
     * seeder, factories, owner UI, and admin verification flow all keep
     * `parking_spaces` in sync without each path having to remember to
     * call `syncSpaces()` manually.
     *
     * The reconciliation is wrapped in a transaction so a partially-applied
     * capacity change cannot leave the lot with a mismatched number of
     * spaces (which would surface as orphaned or duplicated `space_index`
     * values and break the unique index).
     */
    public function saved(ParkingLot $lot): void
    {
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 8);
        $caller = array_map(fn ($f) => ($f['class'] ?? '').($f['type'] ?? '').($f['function'] ?? ''), $trace);
        fwrite(STDERR, "OBS saved id={$lot->id} recent=".($lot->wasRecentlyCreated ? '1' : '0').' changed='.json_encode(array_keys($lot->getDirty())).' original_size='.var_export($lot->getOriginal('default_space_size'), true).' trace='.json_encode($caller)."\n");

        if (! $lot->wasChanged(['total_capacity', 'default_space_size']) && $lot->wasRecentlyCreated === false) {
            return;
        }

        $previousSize = $lot->getOriginal('default_space_size');
        $newSize = (string) $lot->default_space_size;

        DB::transaction(function () use ($lot, $previousSize, $newSize): void {
            $lot->syncSpaces();

            if ($previousSize !== null && $previousSize !== $newSize) {
                $lot->spaces()->update(['size' => $newSize]);
            }
        });
    }
}
