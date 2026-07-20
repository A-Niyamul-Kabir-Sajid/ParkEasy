<?php

use App\Enums\UserRole;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Arr;

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

echo "Test 1: only(Owner, Driver) -> two args\n";
try {
    $r = Arr::wrap(UserRole::Owner, UserRole::Driver);
    print_r($r);
} catch (Throwable $e) {
    echo get_class($e).': '.$e->getMessage()."\n";
}

echo "\nTest 2: passing two args to a one-arg function\n";
function only($values)
{
    return Arr::wrap($values);
}
try {
    $r = only(UserRole::Owner, UserRole::Driver);
    print_r($r);
} catch (Throwable $e) {
    echo get_class($e).': '.$e->getMessage()."\n";
}

echo "\nTest 3: only([Owner, Driver]) -> array\n";
try {
    $r = only([UserRole::Owner, UserRole::Driver]);
    print_r($r);
} catch (Throwable $e) {
    echo get_class($e).': '.$e->getMessage()."\n";
}
