<?php

declare(strict_types=1);

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Hash;

$password = (string) config('app.seed_password', 'password');
$hash = Hash::make($password);

$count = User::query()->update(['password' => $hash]);

echo "Updated {$count} user(s) to password='{$password}'.".PHP_EOL;
