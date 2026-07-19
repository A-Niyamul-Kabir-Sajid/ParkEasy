<?php

namespace App\Console\Commands;

use App\Models\ParkingLot;
use Illuminate\Console\Command;

class SyncParkingSpaces extends Command
{
    protected $signature = 'parking:sync-spaces';

    protected $description = 'Sync parking spaces for all lots based on their total_capacity';

    public function handle(): int
    {
        $lots = ParkingLot::all();

        foreach ($lots as $lot) {
            $this->line("Syncing {$lot->name} (id={$lot->id}, capacity={$lot->total_capacity})");
            $lot->syncSpaces();
            $count = $lot->spaces()->count();
            $this->line("  ✓ Now has {$count} spaces");
        }

        $total = ParkingLot::join('parking_spaces', 'parking_lots.id', '=', 'parking_spaces.parking_lot_id')
            ->count();
        $this->line("\nTotal parking spaces: {$total}");

        return 0;
    }
}
