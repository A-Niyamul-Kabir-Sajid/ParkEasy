<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Test 1: only(Owner, Driver) -> two args\n";
try {
    $r = \Illuminate\Support\Arr::wrap(\App\Enums\UserRole::Owner, \App\Enums\UserRole::Driver);
    print_r($r);
} catch (\Throwable $e) {
    echo get_class($e).": ".$e->getMessage()."\n";
}

echo "\nTest 2: passing two args to a one-arg function\n";
function only($values) { return \Illuminate\Support\Arr::wrap($values); }
try {
    $r = only(\App\Enums\UserRole::Owner, \App\Enums\UserRole::Driver);
    print_r($r);
} catch (\Throwable $e) {
    echo get_class($e).": ".$e->getMessage()."\n";
}

echo "\nTest 3: only([Owner, Driver]) -> array\n";
try {
    $r = only([\App\Enums\UserRole::Owner, \App\Enums\UserRole::Driver]);
    print_r($r);
} catch (\Throwable $e) {
    echo get_class($e).": ".$e->getMessage()."\n";
}