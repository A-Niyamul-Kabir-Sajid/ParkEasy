<?php

namespace App\Http\Controllers\Driver;

use App\Enums\ParkingLotVerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\ParkingLot;
use App\Services\ParkingLotAvailabilityService;
use Illuminate\Contracts\View\View;

class MapController extends Controller
{
    /**
     * Render the driver-facing parking map page.
     *
     * The view renders an empty container and fetches data lazily from
     * `parking-lots.map-data` so cached map tiles + a single DB roundtrip
     * deliver markers.
     */
    public function index(): View
    {
        return view('driver.map');
    }

    /**
     * JSON payload of all parking lots for the map.
     *
     * The endpoint is also used by the public browse page, so we sit it
     * at `parking-lots.map-data` (not under `driver.*`) and gate it on
     * `auth` rather than `role:driver`.
     */
    public function data(ParkingLotAvailabilityService $availability)
    {
        try {
            $lots = ParkingLot::query()
                ->withAvg('reviews as avg_rating', 'rating')
                ->withCount('reviews as review_count')
                ->get();

            $live = $availability->availableSpotsForMany($lots);

            return response()->json([
                'lots' => $lots->map(fn (ParkingLot $lot): array => [
                    'id' => $lot->id,
                    'name' => $lot->name,
                    'latitude' => (float) $lot->latitude,
                    'longitude' => (float) $lot->longitude,
                    'hourly_rate' => (float) $lot->hourly_rate,
                    'available_spots' => (int) $live->get($lot->id, (int) $lot->available_spots),
                    'total_capacity' => (int) $lot->total_capacity,
                    'avg_rating' => $lot->avg_rating !== null ? round((float) $lot->avg_rating, 1) : null,
                    'review_count' => (int) $lot->review_count,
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
