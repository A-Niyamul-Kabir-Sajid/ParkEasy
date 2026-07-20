<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'amount' => fake()->randomFloat(2, 20, 500),
            'status' => PaymentStatus::Completed->value,
            'payment_method' => 'cash',
            'transaction_id' => 'PAY-'.strtoupper((string) Str::ulid()),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (): array => [
            'status' => PaymentStatus::Pending->value,
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (): array => [
            'status' => PaymentStatus::Failed->value,
        ]);
    }

    public function refunded(): static
    {
        return $this->state(fn (): array => [
            'status' => PaymentStatus::Refunded->value,
        ]);
    }
}
