<?php

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Contracts\Console\Kernel;

$bookings = Booking::query()->with(['parkingLot', 'space.lot', 'review'])->where('status', BookingStatus::Completed->value)->get();
$lines = [];
foreach ($bookings as $booking) {
    $lines[] = sprintf(
        'id=%d status=%s lot=%s review=%s reviewable=%s',
        $booking->booking_id,
        $booking->status->name,
        $booking->parkingLot ? $booking->parkingLot->lot_id : 'null',
        $booking->review ? 'has' : 'none',
        $booking->isReviewable() ? 'true' : 'false'
    );
}
file_put_contents('debug_completed_bookings.txt', implode("\n", $lines));
