<?php

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Contracts\Console\Kernel;

$results = Booking::query()
    ->with(['parkingLot', 'review'])
    ->where('status', BookingStatus::Completed->value)
    ->whereDoesntHave('review')
    ->get();
file_put_contents('debug_reviewable_bookings.txt', 'count='.$results->count()."\n".$results->map(function ($b) {
    return sprintf('id=%d user=%d lot=%s haslot=%s', $b->booking_id, $b->user_id, $b->parkingLot?->lot_id ?? 'null', $b->parkingLot?->name ?? 'null');
})->implode("\n"));
