<?php

namespace App\Providers;

use App\Models\ParkingLot;
use App\Observers\ParkingLotObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ParkingLot::observe(ParkingLotObserver::class);
    }
}
