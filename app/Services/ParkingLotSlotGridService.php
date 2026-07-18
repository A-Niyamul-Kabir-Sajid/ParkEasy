<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ParkingLot;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Shared slot-grid computation for a parking lot on a given date.
 *
 * Returns rows of [start, end, status] per 15-minute slot for every space,
 * where `status` is one of: free, booked, closed, past. This shape is used by
 * the JSON `driver.bookings.slots` endpoint and by the public lot show page
 * so the same data drives both UIs.
 */
class ParkingLotSlotGridService
{
    private const SLOT_MINUTES = 15;

    /**
     * @return array{
     *     lot_id: int,
     *     date: string,
     *     is_open: bool,
     *     open_time: ?string,
     *     close_time: ?string,
     *     space_count: int,
     *     slot_minutes: int,
     *     spaces: array<int, array{
     *         space_index: int,
     *         label: string,
     *         slots: array<int, array{start: string, end: string, status: string}>
     *     }>
     * }
     */
    public function buildForDate(ParkingLot $parking_lot, CarbonInterface $date): array
    {
        $now = Carbon::now();
        $window = $parking_lot->operatingWindowFor($date);
        $isOpen = $parking_lot->isOpenOn($date);

        $openTime = $parking_lot->default_open_time instanceof CarbonInterface
            ? $parking_lot->default_open_time->format('H:i:s')
            : (string) $parking_lot->default_open_time;
        $closeTime = $parking_lot->default_close_time instanceof CarbonInterface
            ? $parking_lot->default_close_time->format('H:i:s')
            : (string) $parking_lot->default_close_time;
        $open = $date->copy()->startOfDay()->setTimeFromTimeString($openTime);
        $close = $date->copy()->startOfDay()->setTimeFromTimeString($closeTime);

        $slots = $this->generateSlots($open, $close);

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

        return [
            'lot_id' => $parking_lot->id,
            'date' => $date->toDateString(),
            'is_open' => $isOpen,
            'open_time' => $isOpen && $window !== null ? $window[0]->format('H:i') : null,
            'close_time' => $isOpen && $window !== null ? $window[1]->format('H:i') : null,
            'space_count' => $spaceCount,
            'slot_minutes' => self::SLOT_MINUTES,
            'spaces' => $spaces,
        ];
    }

    /**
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
