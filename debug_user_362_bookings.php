<?php
require __DIR__ . "/vendor/autoload.php";
$app = require __DIR__ . "/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
use App\Models\Booking;
use App\Enums\BookingStatus;

$userId = 362;
$bookings = Booking::query()->with(['parkingLot','space.lot','review'])->where('user_id', $userId)->orderBy('start_time')->get();
$lines = [];
foreach ($bookings as $booking) {
    $lines[] = sprintf(
        "id=%d status=%s lot=%s review=%s reviewable=%s start=%s end=%s",
        $booking->booking_id,
        $booking->status->name,
        $booking->parkingLot ? $booking->parkingLot->lot_id : 'null',
        $booking->review ? 'has' : 'none',
        $booking->isReviewable() ? 'true' : 'false',
        $booking->start_time->toDateTimeString(),
        $booking->end_time->toDateTimeString()
    );
}
file_put_contents('debug_user_362_bookings.txt', implode("\n", $lines));
