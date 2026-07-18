<?php

namespace Database\Factories;

use App\Enums\ParkingSpaceStatus;
use App\Models\ParkingLot;
use App\Models\ParkingSpace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ParkingSpace>
 */
class ParkingSpaceFactory extends Factory
{
    protected $model = ParkingSpace::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parking_lot_id' => ParkingLot::factory(),
            'space_index' => 1,
            'size' => 'standard',
            'status' => ParkingSpaceStatus::Open->value,
        ];
    }

    public function forLot(ParkingLot $lot): static
    {
        return $this->state(fn (): array => [
            'parking_lot_id' => $lot->id,
        ]);
    }
}
