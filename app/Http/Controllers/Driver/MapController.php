<?php

namespace App\Http\Controllers\Driver;

use App\Enums\ParkingLotVerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\ParkingLot;
use App\Models\Review;
use App\Services\ParkingLotAvailabilityService;
use Illuminate\Contracts\View\View;

class MapController extends Controller
{
    /**
     * Render the driver-facing parking map page.
     */
    public function index(): View
    {
        return view('driver.map');
    }

    /**
     * JSON payload of all parking lots for the map.
     */
    public function data(ParkingLotAvailabilityService $availability)
    {
        try {
            $lots = ParkingLot::query()
                ->addSelect([
                    'avg_rating' => Review::query()
                        ->selectRaw('avg(reviews.rating)')
                        ->join('bookings', 'bookings.booking_id', '=', 'reviews.booking_id')
                        ->join('parking_spaces', 'parking_spaces.space_id', '=', 'bookings.space_id')
                        ->whereColumn('parking_spaces.lot_id', 'parking_lots.lot_id'),
                    'review_count' => Review::query()
                        ->selectRaw('count(*)')
                        ->join('bookings', 'bookings.booking_id', '=', 'reviews.booking_id')
                        ->join('parking_spaces', 'parking_spaces.space_id', '=', 'bookings.space_id')
                        ->whereColumn('parking_spaces.lot_id', 'parking_lots.lot_id'),
                ])
                ->get();

            $live = $availability->availableSpotsForMany($lots);

            return response()->json([
                'lots' => $lots->map(fn (ParkingLot $lot): array => [
                    'id' => $lot->lot_id,
                    'name' => $lot->name,
                    'latitude' => (float) $lot->latitude,
                    'longitude' => (float) $lot->longitude,
                    'hourly_rate' => (float) $lot->hourly_rate,
                    'available_spots' => (int) $live->get($lot->lot_id, (int) $lot->available_spots),
                    'total_capacity' => (int) $lot->total_capacity,
                    'avg_rating' => $lot->avg_rating !== null ? round((float) $lot->avg_rating, 1) : null,
                    'review_count' => (int) $lot->review_count,
                    'verification_status' => $lot->verification_status instanceof ParkingLotVerificationStatus
                        ? $lot->verification_status->value
                        : (string) $lot->verification_status,
                    'show_url' => route('parking-lots.show', $lot),
                    'book_url' => route('driver.bookings.create', $lot),
                ])->values(),
            ]);
        } catch (\Throwable $e) {
            logger()->error('parking map data failed', ['exception' => $e]);

            return response()->json(['lots' => []], 200);
        }
    }
}
