<?php

namespace App\Http\Controllers\Driver;

use App\Enums\BookingStatus;
use App\Enums\ParkingLotVerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Notifications\BookingConfirmedNotification;
use App\Notifications\BookingReceivedNotification;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function create(Request $request, ParkingLot $parking_lot): View
    {
        abort_unless($parking_lot->verification_status === ParkingLotVerificationStatus::Verified, 404);
        if ((int) $parking_lot->available_spots < 1) {
            return view('driver.bookings.unavailable', [
                'parkingLot' => $parking_lot,
            ]);
        }

        $today = CarbonImmutable::today();
        $date = $today;
        $window = $parking_lot->operatingWindowFor($date);
        $isOpen = $parking_lot->isOpenOn($date);

        $prefill = $this->resolvePrefill($request, $parking_lot, $today);

        return view('driver.bookings.create', [
            'parkingLot' => $parking_lot,
            'defaultDate' => $prefill['date'],
            'slotMinutes' => 15,
            'window' => $window,
            'isOpen' => $isOpen,
            'prefill' => $prefill,
        ]);
    }

    /**
     * Accept ?date=YYYY-MM-DD&space_index=N&start_time=ISO&end_time=ISO from
     * the public lot show page so drivers land with their slot pre-selected.
     *
     * @return array{date: string, space_index: ?int, start_time: ?string, end_time: ?string}
     */
    private function resolvePrefill(Request $request, ParkingLot $parking_lot, CarbonImmutable $today): array
    {
        $result = [
            'date' => $today->toDateString(),
            'space_index' => null,
            'start_time' => null,
            'end_time' => null,
        ];

        $date = (string) $request->query('date', '');
        if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            try {
                $parsed = CarbonImmutable::parse($date)->startOfDay();
                if ($parsed->gte($today->startOfDay())) {
                    $result['date'] = $parsed->toDateString();
                }
            } catch (\Throwable) {
                // ignore malformed date and fall back to today
            }
        }

        $spaceIndex = $request->query('space_index');
        if (is_numeric($spaceIndex)) {
            $space = (int) $spaceIndex;
            if ($space >= 1 && $space <= $parking_lot->spaceCount()) {
                $result['space_index'] = $space;
            }
        }

        foreach (['start_time', 'end_time'] as $key) {
            $value = $request->query($key);
            if (is_string($value) && $value !== '') {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    public function store(StoreBookingRequest $request, ParkingLot $parking_lot): RedirectResponse
    {
        abort_unless($parking_lot->verification_status === ParkingLotVerificationStatus::Verified, 404);
        $validated = $request->validated();
        $start = CarbonImmutable::parse($validated['start_time']);
        $end = CarbonImmutable::parse($validated['end_time']);
        $spaceIndex = (int) $validated['space_index'];

        $booking = DB::transaction(function () use ($request, $parking_lot, $start, $end, $spaceIndex): Booking {
            $lot = ParkingLot::query()
                ->whereKey($parking_lot->id)
                ->lockForUpdate()
                ->first();

            abort_if($lot === null, 404);
            abort_unless($lot->verification_status === ParkingLotVerificationStatus::Verified, 404);
            abort_if($spaceIndex < 1 || $spaceIndex > $lot->spaceCount(), 422, 'Invalid space index.');

            $hasConflict = Booking::query()
                ->where('parking_lot_id', $lot->id)
                ->overlapping($spaceIndex, $start, $end)
                ->exists();

            abort_if($hasConflict, 409, 'That slot was just booked. Please pick another.');

            $booking = Booking::query()->create([
                'driver_id' => $request->user()->id,
                'parking_lot_id' => $lot->id,
                'space_index' => $spaceIndex,
                'start_time' => $start,
                'end_time' => $end,
                'status' => BookingStatus::Active,
            ]);

            // The lot-level counter is a coarse-grained proxy; it stays at zero
            // when the lot is fully booked by an end-of-day grid.
            $lot->decrement('available_spots');

            return $booking;
        });

        $booking->loadMissing('parkingLot', 'driver');

        $request->user()->notify(new BookingConfirmedNotification($booking));

        $owner = $booking->parkingLot?->owner;
        if ($owner !== null) {
            $owner->notify(new BookingReceivedNotification($booking));
        }

        // If the client expects JSON (AJAX), return a JSON response instead of a redirect.
        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'booking' => $booking->loadMissing('parkingLot', 'driver'),
                'message' => 'Booking confirmed.',
                'location' => route('driver.bookings.show', $booking),
            ], 201)->header('Location', route('driver.bookings.show', $booking));
        }

        return to_route('driver.bookings.show', $booking)
            ->with('status', 'Booking confirmed.');
    }

    public function index(Request $request): View
    {
        $bookings = Booking::query()
            ->with('parkingLot')
            ->forDriver($request->user())
            ->latest('start_time')
            ->paginate(10);

        if ($request->wantsJson() || $request->expectsJson()) {
            $data = $bookings->map(function ($b) {
                return [
                    'id' => $b->id,
                    'lot_name' => $b->parkingLot?->name ?? 'Lot removed',
                    'lot_url' => $b->parkingLot ? route('parking-lots.show', $b->parkingLot) : null,
                    'start' => $b->start_time->toDateTimeString(),
                    'end' => $b->end_time->toDateTimeString(),
                    'status' => $b->status->value ?? (string) $b->status,
                    'show_url' => route('driver.bookings.show', $b),
                ];
            });

            return response()->json([
                'data' => $data,
                'current_page' => $bookings->currentPage(),
                'last_page' => $bookings->lastPage(),
                'per_page' => $bookings->perPage(),
                'total' => $bookings->total(),
            ]);
        }

        return view('driver.bookings.index', [
            'bookings' => $bookings,
        ]);
    }

    public function show(Request $request, Booking $booking): View
    {
        $this->authorize('view', $booking);

        $booking->loadMissing('parkingLot', 'driver');

        return view('driver.bookings.show', [
            'booking' => $booking,
        ]);
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('cancel', $booking);

        DB::transaction(function () use ($booking): void {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->first();
            abort_if($locked === null, 404);

            $locked->update(['status' => BookingStatus::Cancelled]);

            $locked->parkingLot()->lockForUpdate()->first()?->increment('available_spots');
        });

        return to_route('driver.bookings.show', $booking)
            ->with('status', 'Booking cancelled.');
    }
}
