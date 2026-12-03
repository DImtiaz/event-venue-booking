<?php

namespace Database\Factories;

use App\Models\Hall;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Hall>
 */
class HallFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->randomElement(['Ground Floor Hall', 'Rooftop', 'Banquet 2nd Floor', 'Garden Lawn', 'Crystal Hall', 'Mini Hall']).' '.fake()->unique()->numberBetween(1, 9999);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'capacity' => fake()->randomElement([150, 250, 400, 600]),
            'description' => fake()->sentence(12),
            'photos' => [],
            'base_rent' => fake()->randomElement([25000, 40000, 60000]),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
