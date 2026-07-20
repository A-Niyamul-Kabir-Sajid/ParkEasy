<?php

namespace App\Http\Controllers\LotOwner;

use App\Enums\BookingStatus;
use App\Enums\ParkingSpaceStatus;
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

        abort_unless((int) $space->lot_id === (int) $parking_lot->lot_id, 404);

        $lot = $parking_lot;

        return view('owner.parking-lots.spaces.edit', compact('lot', 'space'));
    }

    public function bookings(ParkingLot $parking_lot, ParkingSpace $space): View
    {
        $this->authorize('update', $parking_lot);

        abort_unless((int) $space->lot_id === (int) $parking_lot->lot_id, 404);

        $bookings = Booking::query()
            ->with('driver')
            ->where('space_id', $space->space_id)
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
        abort_unless((int) $space->lot_id === (int) $parking_lot->lot_id, 404);

        $space->update([
            'status' => (int) $request->validated('status'),
            'type' => $request->validated('type'),
        ]);

        // If the space is set to Maintenance (blocked) and has active bookings, warn the owner
        if ((int) $request->validated('status') === ParkingSpaceStatus::Maintenance->value) {
            $hasActive = Booking::where('space_id', $space->space_id)
                ->where('status', BookingStatus::Active->value)
                ->exists();
            if ($hasActive) {
                return redirect()
                    ->route('owner.parking-lots.show', $parking_lot)
                    ->with('warning', 'This space has active bookings. Please contact the booked drivers before blocking to avoid low reviews.');
            }
        }

        return redirect()
            ->route('owner.parking-lots.show', $parking_lot)
            ->with('status', "Space #{$space->space_number} updated.");
    }

    public function destroy(ParkingLot $parking_lot, ParkingSpace $space): RedirectResponse
    {
        $this->authorize('update', $parking_lot);
        abort_unless((int) $space->lot_id === (int) $parking_lot->lot_id, 404);

        $hasActiveBookings = Booking::query()
            ->where('space_id', $space->space_id)
            ->where('status', BookingStatus::Active->value)
            ->exists();

        if ($hasActiveBookings) {
            return redirect()
                ->route('owner.parking-lots.show', $parking_lot)
                ->with('status', "Space #{$space->space_number} has active bookings and cannot be deleted.");
        }

        $number = $space->space_number;
        $space->delete();

        return redirect()
            ->route('owner.parking-lots.show', $parking_lot)
            ->with('status', "Space #{$number} deleted.");
    }
}
