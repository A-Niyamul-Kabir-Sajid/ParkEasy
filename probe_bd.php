<?php

declare(strict_types=1);

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\ParkingLot;

$bd = ParkingLot::query()
    ->whereBetween('latitude', [20.5, 26.6])
    ->whereBetween('longitude', [88.0, 92.7])
    ->get();

echo json_encode([
    'lots_total' => ParkingLot::count(),
    'bd_lots' => $bd->count(),
    'bd_lots_with_bd_prefix' => $bd->filter(fn ($l) => str_contains((string) $l->name, 'bd'))->count(),
    'bd_names_sample' => $bd->sortBy('id')->take(8)->pluck('name')->all(),
    'bd_unique_descriptions' => $bd->pluck('description')->unique()->count(),
], JSON_PRETTY_PRINT).PHP_EOL;