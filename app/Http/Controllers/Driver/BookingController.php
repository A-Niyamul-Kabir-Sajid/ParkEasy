<?php

namespace App\Http\Controllers\Driver;

use App\Enums\BookingStatus;
use App\Enums\ParkingLotVerificationStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Models\Payment;
use App\Notifications\BookingConfirmedNotification;
use App\Notifications\BookingReceivedNotification;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
        $prefill = $this->resolvePrefill($request, $parking_lot, $today);

        return view('driver.bookings.create', [
            'parkingLot' => $parking_lot,
            'defaultDate' => $prefill['date'],
            'slotMinutes' => 15,
            'window' => null,
            'isOpen' => true,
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
                // ignore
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

    public function store(StoreBookingRequest $request, ParkingLot $parking_lot): RedirectResponse|JsonResponse
    {
        abort_unless($parking_lot->verification_status === ParkingLotVerificationStatus::Verified, 404);
        $validated = $request->validated();
        $start = CarbonImmutable::parse($validated['start_time']);
        $end = CarbonImmutable::parse($validated['end_time']);
        $spaceIndex = (int) $validated['space_index'];

        $booking = DB::transaction(function () use ($request, $parking_lot, $start, $end, $spaceIndex): Booking {
            $lot = ParkingLot::query()
                ->whereKey($parking_lot->lot_id)
                ->lockForUpdate()
                ->first();

            abort_if($lot === null, 404);
            abort_unless($lot->verification_status === ParkingLotVerificationStatus::Verified, 404);

            $space = $lot->spaces()->where('space_number', $spaceIndex)->first();
            abort_if($space === null, 422, 'Invalid space index.');

            $hasConflict = Booking::query()
                ->where('space_id', $space->space_id)
                ->whereIn('status', [BookingStatus::Active->value, BookingStatus::PendingPayment->value])
                ->overlapping($space->space_id, $start, $end)
                ->exists();

            abort_if($hasConflict, 409, 'That slot was just booked. Please pick another.');

            $durationMinutes = $start->diffInMinutes($end);

            return Booking::query()->create([
                'user_id' => $request->user()->user_id,
                'space_id' => $space->space_id,
                'booking_date' => $start->toDateString(),
                'start_time' => $start,
                'end_time' => $end,
                'total_fee' => round(($durationMinutes / 60) * $lot->hourly_rate, 2),
                'status' => BookingStatus::PendingPayment,
            ]);
        });

        $booking->loadMissing('parkingLot', 'driver');

        $vehicleCookie = Cookie::make(
            name: 'booking_vehicle_id',
            value: (string) $validated['vehicle_id'],
            minutes: 60 * 24 * 365,
            path: '/',
            domain: null,
            secure: $request->isSecure(),
            httpOnly: false,
            sameSite: 'lax',
        );

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()
                ->json([
                    'message' => 'Booking created. Redirecting to payment...',
                    'booking_id' => $booking->booking_id,
                    'redirect_url' => route('driver.bookings.pay', $booking),
                ], 201)
                ->withCookie($vehicleCookie);
        }

        return to_route('driver.bookings.pay', $booking)
            ->withCookie($vehicleCookie);
    }

    public function index(Request $request): View|JsonResponse
    {
        $bookings = Booking::query()
            ->with(['parkingLot', 'review'])
            ->forDriver($request->user())
            ->latest('start_time')
            ->paginate(10);

        if ($request->wantsJson() || $request->expectsJson()) {
            $data = $bookings->map(function ($b) {
                $canReview = $b->status === BookingStatus::Completed
                    && $b->parkingLot !== null
                    && $b->review === null;

                return [
                    'id' => $b->booking_id,
                    'lot_name' => $b->parkingLot?->name ?? 'Lot removed',
                    'lot_url' => $b->parkingLot ? route('parking-lots.show', $b->parkingLot) : null,
                    'start' => $b->start_time->toDateTimeString(),
                    'end' => $b->end_time->toDateTimeString(),
                    'status' => $b->status->name,
                    'show_url' => route('driver.bookings.show', $b),
                    'can_review' => $canReview,
                    'review_url' => $canReview ? route('driver.reviews.create', $b->parkingLot) : null,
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

        $booking->loadMissing('parkingLot', 'driver', 'space');

        return view('driver.bookings.show', [
            'booking' => $booking,
        ]);
    }

    public function pay(Request $request, Booking $booking): View
    {
        $this->authorize('view', $booking);

        abort_unless($booking->status === BookingStatus::PendingPayment, 404);

        $booking->loadMissing('parkingLot', 'driver', 'space');

        return view('driver.bookings.pay', [
            'booking' => $booking,
            'parkingLot' => $booking->parkingLot,
            'hours' => $booking->hours(),
            'total' => $booking->totalCost(),
        ]);
    }

    public function confirmPayment(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('view', $booking);

        abort_unless($booking->status === BookingStatus::PendingPayment, 404);

        DB::transaction(function () use ($booking): void {
            $locked = Booking::query()->whereKey($booking->booking_id)->lockForUpdate()->first();
            abort_if($locked === null, 404);
            abort_unless($locked->status === BookingStatus::PendingPayment, 409, 'Booking already paid.');

            $locked->update(['status' => BookingStatus::Active]);

            // Record the payment that just happened so the lot owner's revenue
            // dashboard can sum actual receipts (not just booking status).
            Payment::query()->create([
                'booking_id' => $locked->booking_id,
                'amount' => $locked->total_fee,
                'status' => PaymentStatus::Completed->value,
                'payment_method' => 'cash',
                'transaction_id' => 'PAY-'.strtoupper((string) Str::ulid()),
            ]);

            $locked->parkingLot()->lockForUpdate()->first()?->decrement('available_spots');
        });

        $booking->refresh();
        $booking->loadMissing('parkingLot', 'driver');

        $request->user()->notify(new BookingConfirmedNotification($booking));

        $owner = $booking->parkingLot?->owner;
        if ($owner !== null) {
            $owner->notify(new BookingReceivedNotification($booking));
        }

        return to_route('driver.bookings.show', $booking)
            ->with('status', 'Payment confirmed. Your booking is active.');
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('cancel', $booking);

        DB::transaction(function () use ($booking): void {
            $locked = Booking::query()->whereKey($booking->booking_id)->lockForUpdate()->first();
            abort_if($locked === null, 404);

            $wasActive = $locked->status === BookingStatus::Active;
            $locked->update(['status' => BookingStatus::Cancelled]);

            if ($wasActive) {
                $locked->parkingLot()->lockForUpdate()->first()?->increment('available_spots');
            }
        });

        return to_route('driver.bookings.show', $booking)
            ->with('status', 'Booking cancelled.');
    }
}
