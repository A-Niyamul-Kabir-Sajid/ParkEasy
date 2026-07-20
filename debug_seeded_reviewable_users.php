<?php

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

$users = User::query()->where('role', 'driver')->get();
$lines = [];
foreach ($users as $user) {
    $count = Booking::query()
        ->where('user_id', $user->user_id)
        ->where('status', BookingStatus::Completed->value)
        ->whereDoesntHave('review')
        ->count();
    if ($count > 0) {
        $lines[] = sprintf('email=%s user_id=%d reviewable=%d', $user->email, $user->user_id, $count);
    }
}
if (empty($lines)) {
    file_put_contents('debug_seeded_reviewable_users.txt', "none\n");
} else {
    file_put_contents('debug_seeded_reviewable_users.txt', implode("\n", array_slice($lines, 0, 20)));
}
