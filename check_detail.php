<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

// Bootstrap test database via artisan
Artisan::call('migrate:fresh', ['--seed' => false]);

use App\Models\ParkingLot;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

$owner = User::factory()->asOwner()->create();
$lot = ParkingLot::factory()->forOwner($owner)->verified()->create([
    'name' => 'Airport Garage',
    'hourly_rate' => 75.50,
    'total_capacity' => 100,
    'available_spots' => 42,
]);

// Make a fake request
$request = Request::create(route('parking-lots.show', $lot), 'GET');

try {
    $response = $app->handle($request);
    $body = $response->getContent();
    file_put_contents(__DIR__.'/detail_html.html', $body);
    echo 'Status: '.$response->getStatusCode()."\n";
    echo 'Has ৳75.50: '.(str_contains($body, '৳75.50') ? 'YES' : 'NO')."\n";
    echo 'Has 42 / 100: '.(str_contains($body, '42 / 100') ? 'YES' : 'NO')."\n";
    echo 'Has Airport Garage: '.(str_contains($body, 'Airport Garage') ? 'YES' : 'NO')."\n";
    echo 'Has Verified: '.(str_contains($body, 'Verified') ? 'YES' : 'NO')."\n";
    echo 'Has Managed by: '.(str_contains($body, 'Managed by '.$owner->name) ? 'YES' : 'NO')."\n";
    echo 'Body length: '.strlen($body)."\n";
} catch (Throwable $e) {
    echo 'Exception: '.$e->getMessage()."\n";
    echo 'File: '.$e->getFile().':'.$e->getLine()."\n";
    echo $e->getTraceAsString();
}
