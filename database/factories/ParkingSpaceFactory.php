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
            'lot_id' => ParkingLot::factory(),
            'space_number' => function (array $attributes) {
                $lot = ParkingLot::find($attributes['lot_id']);
                if ($lot) {
                    return (int) ParkingSpace::where('lot_id', $lot->lot_id)->max('space_number') + 1;
                }

                return 1;
            },
            'status' => ParkingSpaceStatus::Open->value,
        ];
    }

    /**
     * Bind the space to an existing lot.
     */
    public function forLot(ParkingLot $lot): static
    {
        return $this->state(fn (): array => [
            'lot_id' => $lot->lot_id,
            'space_number' => (int) ParkingSpace::query()
                ->where('lot_id', $lot->lot_id)
                ->max('space_number') + 1,
        ]);
    }
}
