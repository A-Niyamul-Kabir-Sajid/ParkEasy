<?php

use App\Http\Controllers\Admin\ParkingLotVerificationController;
use App\Http\Controllers\Browse\ParkingLotController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\Driver\BookingController as DriverBookingController;
use App\Http\Controllers\Driver\MapController as DriverMapController;
use App\Http\Controllers\Driver\ReviewController as DriverReviewController;
use App\Http\Controllers\Driver\SlotGridController as DriverSlotGridController;
use App\Http\Controllers\LotOwner\BookingController as LotOwnerBookingController;
use App\Http\Controllers\LotOwner\ParkingLotController as LotOwnerParkingLotController;
use App\Http\Controllers\LotOwner\ParkingSpaceController as LotOwnerParkingSpaceController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/welcome', function () {
    return view('welcome');
})->name('welcome');

Route::get('/parking-lots', [ParkingLotController::class, 'index'])->name('parking-lots.browse');
Route::get('/parking-lots/{parking_lot}', [ParkingLotController::class, 'show'])->name('parking-lots.show');
// Public JSON reviews endpoint (used for AJAX "load more" on lot show pages)
Route::get('/parking-lots/{parking_lot}/reviews', [DriverReviewController::class, 'index'])->name('parking-lots.reviews');
Route::get('/parking-lots/{parking_lot}/slots', [DriverSlotGridController::class, 'show'])->name('parking-lots.slots');

Route::get('/parking-lots-map/data', [DriverMapController::class, 'data'])->name('parking-lots.map-data');

Route::middleware(['auth', 'no.cache'])->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/dashboard', DashboardRedirectController::class)->name('dashboard');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
        Route::get('/parking-lots/map', [ParkingLotVerificationController::class, 'map'])->name('parking-lots.map');
        Route::get('/verification', [ParkingLotVerificationController::class, 'index'])->name('verification.index');
        Route::get('/verification/{parking_lot}/preview', [ParkingLotVerificationController::class, 'preview'])->name('verification.preview');
        Route::post('/verification/{parking_lot}/approve', [ParkingLotVerificationController::class, 'approve'])->name('verification.approve');
        Route::post('/verification/{parking_lot}/reject', [ParkingLotVerificationController::class, 'reject'])->name('verification.reject');
    });

    Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'owner'])->name('dashboard');
        Route::get('/parking-lots', [LotOwnerParkingLotController::class, 'index'])->name('parking-lots.index');
        Route::get('/parking-lots/create', [LotOwnerParkingLotController::class, 'create'])->name('parking-lots.create');
        Route::post('/parking-lots', [LotOwnerParkingLotController::class, 'store'])->name('parking-lots.store');
        Route::get('/parking-lots/{parking_lot}', [LotOwnerParkingLotController::class, 'show'])->name('parking-lots.show');
        Route::get('/parking-lots/{parking_lot}/edit', [LotOwnerParkingLotController::class, 'edit'])->name('parking-lots.edit');
        Route::put('/parking-lots/{parking_lot}', [LotOwnerParkingLotController::class, 'update'])->name('parking-lots.update');
        Route::delete('/parking-lots/{parking_lot}', [LotOwnerParkingLotController::class, 'destroy'])->name('parking-lots.destroy');
        Route::get('/parking-lots/{parking_lot}/bookings', [LotOwnerBookingController::class, 'index'])->name('parking-lots.bookings');

        Route::get('/parking-lots/{parking_lot}/spaces/{space}/bookings', [LotOwnerParkingSpaceController::class, 'bookings'])->name('parking-lots.spaces.bookings');
        Route::get('/parking-lots/{parking_lot}/spaces/{space}/edit', [LotOwnerParkingSpaceController::class, 'edit'])->name('parking-lots.spaces.edit');
        Route::put('/parking-lots/{parking_lot}/spaces/{space}', [LotOwnerParkingSpaceController::class, 'update'])->name('parking-lots.spaces.update');
        Route::delete('/parking-lots/{parking_lot}/spaces/{space}', [LotOwnerParkingSpaceController::class, 'destroy'])->name('parking-lots.spaces.destroy');
    });

    Route::middleware('role:driver')->prefix('driver')->name('driver.')->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'driver'])->name('dashboard');
        Route::get('/map', [DriverMapController::class, 'index'])->name('map');

        Route::get('/bookings', [DriverBookingController::class, 'index'])->name('bookings.index');
        Route::get('/parking-lots/{parking_lot}/book', [DriverBookingController::class, 'create'])->name('bookings.create');
        Route::post('/parking-lots/{parking_lot}/book', [DriverBookingController::class, 'store'])->name('bookings.store');
        Route::get('/parking-lots/{parking_lot}/slots', [DriverSlotGridController::class, 'show'])->name('bookings.slots');
        Route::get('/bookings/{booking}', [DriverBookingController::class, 'show'])->name('bookings.show');
        Route::get('/bookings/{booking}/pay', [DriverBookingController::class, 'pay'])->name('bookings.pay');
        Route::post('/bookings/{booking}/pay', [DriverBookingController::class, 'confirmPayment'])->name('bookings.pay.store');
        Route::post('/bookings/{booking}/cancel', [DriverBookingController::class, 'cancel'])->name('bookings.cancel');

        Route::get('/parking-lots/{parking_lot}/review', [DriverReviewController::class, 'create'])->name('reviews.create');
        Route::post('/parking-lots/{parking_lot}/review', [DriverReviewController::class, 'store'])->name('reviews.store');
    });
});

require __DIR__.'/auth.php';
