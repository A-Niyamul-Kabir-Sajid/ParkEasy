<?php

namespace App\Http\Controllers\LotOwner;

use App\Http\Controllers\Controller;
use App\Models\ParkingLot;
use App\Models\ParkingLotHour;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class HoursController extends Controller
{
    /**
     * Persist a per-date operating-hour override for a lot.
     */
    public function store(Request $request, ParkingLot $parking_lot): RedirectResponse
    {
        $this->authorize('update', $parking_lot);

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'open_time' => ['nullable', 'date_format:H:i'],
            'close_time' => ['nullable', 'date_format:H:i', 'after:open_time'],
            'is_closed' => ['nullable', 'boolean'],
        ]);

        $isClosed = (bool) ($data['is_closed'] ?? false);

        if (! $isClosed && (empty($data['open_time']) || empty($data['close_time']))) {
            return back()
                ->withErrors(['open_time' => 'Provide open and close times, or mark the day as closed.'])
                ->withInput();
        }

        ParkingLotHour::updateOrCreate(
            [
                'parking_lot_id' => $parking_lot->id,
                'date' => Carbon::createFromFormat('Y-m-d', $data['date'])->toDateString(),
            ],
            [
                'open_time' => $isClosed ? null : $data['open_time'],
                'close_time' => $isClosed ? null : $data['close_time'],
                'is_closed' => $isClosed,
            ],
        );

        return back()->with('status', 'Operating hours updated for '.$data['date'].'.');
    }

    /**
     * Remove a per-date override.
     */
    public function destroy(Request $request, ParkingLot $parking_lot, int $hour): RedirectResponse
    {
        $this->authorize('update', $parking_lot);

        $row = ParkingLotHour::query()
            ->where('parking_lot_id', $parking_lot->id)
            ->whereKey($hour)
            ->firstOrFail();

        $row->delete();

        return back()->with('status', 'Override removed.');
    }
}