<?php

use App\Models\ParkingLot;
use App\Models\ParkingSpace;
use App\Models\User;

test('parking spaces exist', function () {
    $owner = User::factory()->asOwner()->create();
    $lot = ParkingLot::factory()->forOwner($owner)->verified()->create([
        'total_capacity' => 5,
        'available_spots' => 5,
    ]);
    $lot->syncSpaces();

    $total = ParkingSpace::count();
    echo "Total spaces in DB: $total\n";

    $lots = ParkingLot::with('spaces')->get();
    foreach ($lots as $lot) {
        echo "{$lot->id}. {$lot->name}: {$lot->spaces()->count()} spaces (capacity: {$lot->total_capacity})\n";
    }

    expect($total)->toBeGreaterThan(0);
});
