<?php

namespace App\Http\Requests\Booking;

use App\Enums\BookingStatus;
use App\Enums\ParkingLotVerificationStatus;
use App\Models\Booking;
use App\Models\ParkingLot;
use App\Rules\QuarterHour;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator as ValidationValidator;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isDriver() ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'space_index' => ['required', 'integer', 'min:1'],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:Y-m-d\TH:i', 'after:now', new QuarterHour],
            'end_time' => ['required', 'date_format:Y-m-d\TH:i', 'after:start_time', new QuarterHour],
            'vehicle_id' => ['required', 'string', 'min:3', 'max:20'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (ValidationValidator $validator): void {
            $lot = ParkingLot::query()->find($this->route('parking_lot')?->lot_id ?? $this->route('parking_lot'));

            if ($lot === null) {
                return;
            }

            if ($lot->verification_status !== ParkingLotVerificationStatus::Verified) {
                $validator->errors()->add('parking_lot_id', 'This parking lot is not available for booking.');

                return;
            }

            $spaceIndex = (int) $this->input('space_index');
            $space = $lot->spaces()->where('space_number', $spaceIndex)->first();

            if ($space === null) {
                $validator->errors()->add('space_index', "Space #{$spaceIndex} does not exist for this lot.");

                return;
            }

            $start = $this->parseMoment('start_time');
            $end = $this->parseMoment('end_time');
            if ($start === null || $end === null) {
                return;
            }

            $minutes = (int) round($start->diffInMinutes($end));
            if ($minutes < 15) {
                $validator->errors()->add('end_time', 'A booking must last at least 15 minutes.');

                return;
            }
            if ($minutes % 15 !== 0) {
                $validator->errors()->add('end_time', 'Bookings must end on a 15-minute boundary.');

                return;
            }

            // Overlap on the same space
            $hasConflict = Booking::query()
                ->where('space_id', $space->space_id)
                ->whereIn('status', [BookingStatus::Active->value, BookingStatus::PendingPayment->value])
                ->overlapping($space->space_id, $start, $end)
                ->exists();

            if ($hasConflict) {
                $validator->errors()->add(
                    'start_time',
                    'That slot is already booked. Please pick another time or space.',
                );

                return;
            }

            // Lot-wide buffer (via space.lot_id relationship)
            $gapStart = $start->copy()->subMinutes(15);
            $gapEnd = $end->copy()->addMinutes(15);

            $bufferConflict = Booking::query()
                ->whereHas('space', function ($q) use ($lot) {
                    $q->where('lot_id', $lot->lot_id);
                })
                ->whereIn('status', [BookingStatus::Active->value, BookingStatus::PendingPayment->value])
                ->where('start_time', '<', $gapEnd)
                ->where('end_time', '>', $gapStart)
                ->exists();

            if ($bufferConflict) {
                $validator->errors()->add(
                    'start_time',
                    'There must be at least a 15-minute gap between any two bookings at this lot.',
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_time.after' => 'The start time must be in the future.',
            'end_time.after' => 'The end time must be after the start time.',
            'date.after_or_equal' => 'Please pick today or a future date.',
            'space_index.required' => 'Choose a parking space from the grid.',
        ];
    }

    private function parseMoment(string $field): ?Carbon
    {
        $raw = $this->input($field);

        if (! is_string($raw) || $raw === '') {
            return null;
        }

        try {
            return Carbon::parse($raw);
        } catch (\Throwable) {
            return null;
        }
    }
}
