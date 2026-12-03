<?php

namespace Database\Factories;

use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Wedding', 'Gaye Holud', 'Akika', 'Birthday', 'Corporate']).' Package',
            'description' => fake()->sentence(),
            'included_items' => ['Plain polao', 'Chicken roast', 'Beef rezala', 'Borhani', 'Firni'],
            'price_per_guest' => fake()->randomElement([650, 850, 1100]),
            'min_guests' => fake()->randomElement([50, 100, 200]),
            'is_active' => true,
        ];
    }
}
