<?php

use App\Models\Booking;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
$booking = Booking::query()->with(['parkingLot', 'space.lot', 'review'])->first();
if (! $booking) {
    file_put_contents('debug_booking.txt', "no booking\n");
    exit(0);
}
$parkingLotId = $booking->parkingLot ? $booking->parkingLot->lot_id : 'null';
$spaceLotId = $booking->space && $booking->space->lot ? $booking->space->lot->lot_id : 'null';
file_put_contents('debug_booking.txt', "booking_id={$booking->booking_id}\nparkingLot={$parkingLotId}\nspace.lot={$spaceLotId}\nisReviewable=".($booking->isReviewable() ? 'true' : 'false')."\n");
