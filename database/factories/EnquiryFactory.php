<?php

namespace Database\Factories;

use App\Enums\EnquiryStatus;
use App\Enums\EventType;
use App\Enums\ShiftOption;
use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enquiry>
 */
class EnquiryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(CustomerFactory::FIRST_NAMES).' '.fake()->randomElement(CustomerFactory::LAST_NAMES),
            'phone' => CustomerFactory::phone(),
            'event_date' => fake()->dateTimeBetween('+2 weeks', '+4 months')->format('Y-m-d'),
            'shift' => fake()->randomElement(ShiftOption::cases()),
            'hall_id' => null,
            'guest_count' => fake()->randomElement([100, 150, 250, 300, 500]),
            'event_type' => fake()->randomElement(EventType::cases()),
            'message' => fake()->optional()->sentence(),
            'status' => EnquiryStatus::New,
        ];
    }
}
