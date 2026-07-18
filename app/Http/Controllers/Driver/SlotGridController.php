<?php

namespace App\Http\Controllers\Driver;

use App\Enums\ParkingLotVerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\ParkingLot;
use App\Services\ParkingLotSlotGridService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Returns the per-space × per-slot grid for the JS picker.
 *
 * Each row is a parking space (1..N), each cell a 15-minute slot.
 * Status is "free" or "booked". The lot's operating window restricts
 * which slots are generated. Outside-hours cells are reported as "closed".
 */
class SlotGridController extends Controller
{
    public function show(Request $request, ParkingLot $parking_lot, ParkingLotSlotGridService $service): JsonResponse
    {
        abort_unless($parking_lot->verification_status === ParkingLotVerificationStatus::Verified, 404);

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $date = Carbon::parse($validated['date'])->startOfDay();

        return response()->json($service->buildForDate($parking_lot, $date));
    }
}
