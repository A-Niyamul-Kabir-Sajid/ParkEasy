<?php

namespace App\Http\Controllers\LotOwner;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\LotOwner\UpdateParkingSpaceRequest;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\ParkingSpace;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ParkingSpaceController extends Controller
{
    public function edit(ParkingLot $parking_lot, ParkingSpace $space): View
    {
        $this->authorize('update', $parking_lot);

        abort_unless((int) $space->parking_lot_id === (int) $parking_lot->id, 404);

        $lot = $parking_lot;

        return view('owner.parking-lots.spaces.edit', compact('lot', 'space'));
    }

    public function bookings(ParkingLot $parking_lot, ParkingSpace $space): View
    {
        $this->authorize('update', $parking_lot);

        abort_unless((int) $space->parking_lot_id === (int) $parking_lot->id, 404);

        $bookings = Booking::query()
            ->with('driver')
            ->where('parking_lot_id', $parking_lot->id)
            ->where('space_index', $space->space_index)
            ->latest('start_time')
            ->paginate(15);

        return view('owner.parking-lots.spaces.bookings', [
            'parkingLot' => $parking_lot,
            'space' => $space,
            'bookings' => $bookings,
        ]);
    }

    public function update(UpdateParkingSpaceRequest $request, ParkingLot $parking_lot, ParkingSpace $space): RedirectResponse
    {
        $this->authorize('update', $parking_lot);
        abort_unless((int) $space->parking_lot_id === (int) $parking_lot->id, 404);

        $space->update([
            'size' => $request->validated('size'),
            'status' => (int) $request->validated('status'),
        ]);

        return redirect()
            ->route('owner.parking-lots.show', $parking_lot)
            ->with('status', "Space #{$space->space_index} updated.");
    }

    public function destroy(ParkingLot $parking_lot, ParkingSpace $space): RedirectResponse
    {
        $this->authorize('update', $parking_lot);
        abort_unless((int) $space->parking_lot_id === (int) $parking_lot->id, 404);

        $hasActiveBookings = Booking::query()
            ->where('parking_lot_id', $parking_lot->id)
            ->where('space_index', $space->space_index)
            ->where('status', BookingStatus::Active->value)
            ->exists();

        if ($hasActiveBookings) {
            return redirect()
                ->route('owner.parking-lots.show', $parking_lot)
                ->with('status', "Space #{$space->space_index} has active bookings and cannot be deleted.");
        }

        $index = $space->space_index;
        $space->delete();

        return redirect()
            ->route('owner.parking-lots.show', $parking_lot)
            ->with('status', "Space #{$index} deleted.");
    }
}
