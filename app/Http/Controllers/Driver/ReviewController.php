<?php

namespace App\Http\Controllers\Driver;

use App\Enums\BookingStatus;
use App\Enums\ParkingLotVerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\Review;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function create(Request $request, ParkingLot $parking_lot): View
    {
        abort_unless($parking_lot->verification_status === ParkingLotVerificationStatus::Verified, 404);

        $this->authorize('create', [Review::class, $parking_lot]);

        return view('driver.reviews.create', [
            'parkingLot' => $parking_lot,
        ]);
    }

    public function store(StoreReviewRequest $request, ParkingLot $parking_lot): RedirectResponse
    {
        abort_unless($parking_lot->verification_status === ParkingLotVerificationStatus::Verified, 404);

        $this->authorize('create', [Review::class, $parking_lot]);

        $validated = $request->validated();

        // Find the completed booking of this driver at this lot that doesn't have a review yet
        $booking = Booking::query()
            ->where('user_id', $request->user()->user_id)
            ->whereHas('space', function ($q) use ($parking_lot) {
                $q->where('lot_id', $parking_lot->lot_id);
            })
            ->where('status', BookingStatus::Completed->value)
            ->whereDoesntHave('review')
            ->firstOrFail();

        Review::query()->create([
            'booking_id' => $booking->booking_id,
            'rating' => (int) $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return to_route('parking-lots.show', $parking_lot)
            ->with('status', 'Thanks for your review!');
    }

    /**
     * Return paged reviews for a parking lot as JSON (used by AJAX on public pages).
     */
    public function index(Request $request, ParkingLot $parking_lot)
    {
        $perPage = max(1, (int) $request->query('per_page', 5));
        $page = max(1, (int) $request->query('page', 1));

        $query = $parking_lot->reviews()->with('driver')->latest();
        $paginator = $query->forPage($page, $perPage)->get();

        $data = $paginator->map(function ($r) {
            return [
                'id' => $r->review_id,
                'driver' => $r->driver?->name ?? 'Anonymous',
                'rating' => $r->rating,
                'comment' => $r->comment,
                'created_at' => $r->created_at->toDateTimeString(),
            ];
        });

        return response()->json([
            'reviews' => $data,
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }
}
