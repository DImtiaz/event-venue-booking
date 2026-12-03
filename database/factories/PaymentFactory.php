<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'receipt_no' => 'MR-'.now()->format('Y').'-'.fake()->unique()->numerify('9####'),
            'amount' => 10000,
            'method' => fake()->randomElement(PaymentMethod::cases()),
            'transaction_ref' => fake()->optional()->bothify('??##########'),
            'paid_on' => now()->toDateString(),
            'note' => null,
        ];
    }
}
