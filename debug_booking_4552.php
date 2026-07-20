<?php
require __DIR__ . "/vendor/autoload.php";
$app = require __DIR__ . "/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Booking;

$booking = Booking::query()->with(['parkingLot','space.lot','review','user'])->find(4552);
if (! $booking) {
    echo "no booking 4552\n";
    exit(0);
}
echo "booking_id=".$booking->booking_id."\n";
echo "status=".$booking->status->name."\n";
echo "lot_id=".($booking->parkingLot?->lot_id ?? 'null')."\n";
echo "review_exists=".($booking->review ? 'yes' : 'no')."\n";
echo "reviewable=".($booking->isReviewable() ? 'true' : 'false')."\n";
echo "user_id=".$booking->user_id."\n";
echo "driver_name=".($booking->user?->name ?? 'null')."\n";
