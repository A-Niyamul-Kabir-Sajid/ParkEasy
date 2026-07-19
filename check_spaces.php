<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->boot();

use App\Models\ParkingLot;

$lots = ParkingLot::all();
echo "Total lots: " . $lots->count() . "\n";
echo "Total spaces: " . \App\Models\ParkingSpace::count() . "\n\n";

foreach ($lots as $lot) {
    $spaceCount = $lot->spaces()->count();
    echo $lot->id . ". " . $lot->name . ": " . $spaceCount . " spaces (capacity: " . $lot->total_capacity . ")\n";
}
