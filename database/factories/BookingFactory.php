<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Enums\EventType;
use App\Enums\ShiftOption;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Hall;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Plain booking rows. Slots are not created here; seeders and services
 * create them so the double-booking index stays meaningful.
 *
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        $rent = 40000;

        return [
            'booking_no' => 'HB-'.now()->format('Y').'-'.fake()->unique()->numerify('9###'),
            'customer_id' => Customer::factory(),
            'hall_id' => Hall::factory(),
            'package_id' => null,
            'event_date' => fake()->dateTimeBetween('+1 week', '+3 months')->format('Y-m-d'),
            'shift' => ShiftOption::Dinner,
            'event_type' => EventType::Wedding,
            'guest_count' => 200,
            'subtotal' => $rent,
            'vat_percent' => 0,
            'vat_amount' => 0,
            'discount' => 0,
            'total' => $rent,
            'price_breakdown' => null,
            'status' => BookingStatus::Confirmed,
            'confirmed_at' => now(),
        ];
    }

    public function tentative(): static
    {
        return $this->state([
            'status' => BookingStatus::Tentative,
            'confirmed_at' => null,
            'tentative_expires_at' => now()->addDays(3),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state([
            'status' => BookingStatus::Cancelled,
            'cancelled_at' => now(),
            'cancel_reason' => 'Family changed the date',
            'refund_amount' => 0,
        ]);
    }
}
