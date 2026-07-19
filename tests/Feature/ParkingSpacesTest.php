<?php

use App\Models\ParkingLot;
use App\Models\ParkingSpace;

test('parking spaces exist', function () {
    $total = ParkingSpace::count();
    echo "Total spaces in DB: $total\n";

    $lots = ParkingLot::with('spaces')->get();
    foreach ($lots as $lot) {
        echo "{$lot->id}. {$lot->name}: {$lot->spaces()->count()} spaces (capacity: {$lot->total_capacity})\n";
    }

    expect($total)->toBeGreaterThan(0);
});
