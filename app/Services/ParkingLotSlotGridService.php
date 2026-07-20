<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ParkingLot;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Shared slot-grid computation for a parking lot on a given date.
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
        $open = $date->copy()->startOfDay();
        $close = $date->copy()->endOfDay();

        $slots = $this->generateSlots($open, $close);

        $spacesList = $parking_lot->spaces()->orderBy('space_number')->get();
        $spaceIds = $spacesList->pluck('space_id')->all();
        $spaceIdToNumber = $spacesList->pluck('space_number', 'space_id')->all();

        $bookings = Booking::query()
            ->whereIn('space_id', $spaceIds)
            ->where('status', BookingStatus::Active->value)
            ->where('start_time', '<', $close)
            ->where('end_time', '>', $open)
            ->get(['booking_id', 'space_id', 'start_time', 'end_time']);

        $bySpace = [];
        foreach ($spacesList as $space) {
            $bySpace[$space->space_number] = [];
        }

        foreach ($bookings as $booking) {
            $spaceNumber = $spaceIdToNumber[$booking->space_id] ?? null;
            if ($spaceNumber === null) {
                continue;
            }

            $cursor = $booking->start_time->copy();
            $end = $booking->end_time->copy();
            while ($cursor->lt($end)) {
                $key = $cursor->format('Y-m-d\TH:i:s');
                $bySpace[$spaceNumber][$key] = 'booked';
                $cursor->addMinutes(self::SLOT_MINUTES);
            }
        }

        $spaces = [];
        foreach ($spacesList as $space) {
            $spaceNumber = $space->space_number;
            $row = [
                'space_index' => $spaceNumber,
                'label' => 'Parking No ' . str_pad((string) $spaceNumber, 2, '0', STR_PAD_LEFT),
                'slots' => [],
            ];

            foreach ($slots as $slot) {
                [$slotStart, $slotEnd] = $slot;
                $key = $slotStart->format('Y-m-d\TH:i:s');

                $status = $bySpace[$spaceNumber][$key] ?? 'free';
                if ($status === 'free' && $slotStart->lt($now)) {
                    $status = 'past';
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
            'lot_id' => $parking_lot->lot_id,
            'date' => $date->toDateString(),
            'is_open' => true,
            'open_time' => '00:00',
            'close_time' => '23:45',
            'space_count' => count($spacesList),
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
