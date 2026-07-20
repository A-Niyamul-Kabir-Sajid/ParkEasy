<?php

namespace App\Http\Controllers\LotOwner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\ParkingLot;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request, ParkingLot $parking_lot): View
    {
        abort_unless((int) $parking_lot->owner_id === (int) $request->user()->user_id, 403);

        $bookings = Booking::query()
            ->with('driver')
            ->whereHas('space', function ($q) use ($parking_lot) {
                $q->where('lot_id', $parking_lot->lot_id);
            })
            ->latest('start_time')
            ->paginate(15);

        return view('owner.parking-lots.bookings', [
            'parkingLot' => $parking_lot,
            'bookings' => $bookings,
            'verificationStatus' => $parking_lot->verification_status,
        ]);
    }
}
