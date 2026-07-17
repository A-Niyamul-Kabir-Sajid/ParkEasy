<?php

namespace Database\Factories;

use App\Models\ParkingLot;
use App\Models\ParkingLotHour;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ParkingLotHour>
 */
class ParkingLotHourFactory extends Factory
{
    protected $model = ParkingLotHour::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // The ParkingLotHour model's saving hook anchors bare 'HH:MM:SS'
        // values onto '1900-01-01' before persisting, so the factory can
        // emit clean time-only strings here.
        return [
            'parking_lot_id' => ParkingLot::factory(),
            'date' => fake()->dateTimeBetween('+1 day', '+30 days')->format('Y-m-d'),
            'open_time' => '08:00:00',
            'close_time' => '20:00:00',
            'is_closed' => false,
        ];
    }

    public function closed(?string $date = null): static
    {
        return $this->state(fn (): array => [
            'date' => $date ?? fake()->dateTimeBetween('+1 day', '+30 days')->format('Y-m-d'),
            'open_time' => null,
            'close_time' => null,
            'is_closed' => true,
        ]);
    }
}
