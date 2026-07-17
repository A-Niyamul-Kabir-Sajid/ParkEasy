<?php

namespace App\Http\Controllers\Driver;

use App\Enums\BookingStatus;
use App\Enums\ParkingLotVerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\ParkingLot;
use Carbon\CarbonInterface;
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
    private const SLOT_MINUTES = 15;

    public function show(Request $request, ParkingLot $parking_lot): JsonResponse
    {
        abort_unless($parking_lot->verification_status === ParkingLotVerificationStatus::Verified, 404);

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $date = Carbon::parse($validated['date'])->startOfDay();
        $now = Carbon::now();

        $window = $parking_lot->operatingWindowFor($date);
        $isOpen = $parking_lot->isOpenOn($date);

        // Always render slots across the lot's *default* operating window so
        // the JS picker can show every cell, even when the lot is closed for
        // the date via a ParkingLotHour override. The per-cell status logic
        // below marks those cells "closed" when $isOpen is false.
        $openTime = $parking_lot->default_open_time instanceof CarbonInterface
            ? $parking_lot->default_open_time->format('H:i:s')
            : (string) $parking_lot->default_open_time;
        $closeTime = $parking_lot->default_close_time instanceof CarbonInterface
            ? $parking_lot->default_close_time->format('H:i:s')
            : (string) $parking_lot->default_close_time;
        $open = $date->copy()->setTimeFromTimeString($openTime);
        $close = $date->copy()->setTimeFromTimeString($closeTime);

        $slots = $this->generateSlots($open, $close);

        // Pre-load every active booking that touches the date for this lot.
        $bookings = Booking::query()
            ->where('parking_lot_id', $parking_lot->id)
            ->where('status', BookingStatus::Active->value)
            ->where('start_time', '<', $close)
            ->where('end_time', '>', $open)
            ->get(['id', 'space_index', 'start_time', 'end_time']);

        $bySpace = [];
        $spaceCount = $parking_lot->spaceCount();
        for ($i = 1; $i <= $spaceCount; $i++) {
            $bySpace[$i] = [];
        }

        foreach ($bookings as $booking) {
            $space = (int) $booking->space_index;
            if ($space < 1 || $space > $spaceCount) {
                continue;
            }

            $cursor = $booking->start_time->copy();
            $end = $booking->end_time->copy();
            while ($cursor->lt($end)) {
                $key = $cursor->format('Y-m-d\TH:i:s');
                $bySpace[$space][$key] = 'booked';
                $cursor->addMinutes(self::SLOT_MINUTES);
            }
        }

        $spaces = [];
        for ($i = 1; $i <= $spaceCount; $i++) {
            $row = [
                'space_index' => $i,
                'label' => 'Parking No '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'slots' => [],
            ];

            foreach ($slots as $slot) {
                [$slotStart, $slotEnd] = $slot;
                $key = $slotStart->format('Y-m-d\TH:i:s');

                $status = $bySpace[$i][$key] ?? 'free';
                if ($status === 'free' && (! $isOpen || $slotStart->lt($now))) {
                    $status = $slotStart->lt($now) ? 'past' : 'closed';
                }

                $row['slots'][] = [
                    'start' => $slotStart->format('Y-m-d\TH:i'),
                    'end' => $slotEnd->format('Y-m-d\TH:i'),
                    'status' => $status,
                ];
            }

            $spaces[] = $row;
        }

        return response()->json([
            'lot_id' => $parking_lot->id,
            'date' => $date->toDateString(),
            'is_open' => $isOpen,
            'open_time' => $isOpen && $window !== null ? $window[0]->format('H:i') : null,
            'close_time' => $isOpen && $window !== null ? $window[1]->format('H:i') : null,
            'space_count' => $spaceCount,
            'slot_minutes' => self::SLOT_MINUTES,
            'spaces' => $spaces,
        ]);
    }

    /**
     * Build an array of [start, end] pairs for every 15-minute slot
     * between the lot's open and close times on the given date.
     *
     * @return array<int, array{0: Carbon, 1: Carbon}>
     */
    private function generateSlots(Carbon $open, Carbon $close): array
    {
        $slots = [];
        $cursor = $open->copy();
        while ($cursor->lt($close)) {
            $slots[] = [$cursor->copy(), $cursor->copy()->addMinutes(self::SLOT_MINUTES)];
            $cursor->addMinutes(self::SLOT_MINUTES);
        }

        return $slots;
    }
}
