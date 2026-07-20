<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ParkingSpace;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('+1 day', '+2 weeks');
        $startCarbon = Carbon::instance($start);
        $endCarbon = $startCarbon->copy()->addHours(fake()->numberBetween(1, 6));

        return [
            'user_id' => User::factory()->asDriver(),
            'space_id' => ParkingSpace::factory(),
            'booking_date' => $startCarbon->toDateString(),
            'start_time' => $startCarbon,
            'end_time' => $endCarbon,
            'total_fee' => function (array $attributes) {
                $space = ParkingSpace::find($attributes['space_id']);
                $rate = $space?->lot?->hourly_rate ?? 30.00;
                $diff = Carbon::parse($attributes['start_time'])->diffInMinutes(Carbon::parse($attributes['end_time']));

                return round(($diff / 60) * $rate, 2);
            },
            'status' => BookingStatus::Active->value,
        ];
    }

    public function pendingPayment(): static
    {
        return $this->state(fn (): array => [
            'status' => BookingStatus::PendingPayment->value,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'status' => BookingStatus::Cancelled->value,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (): array => [
            'status' => BookingStatus::Completed->value,
        ]);
    }
}
