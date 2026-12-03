<?php

namespace Database\Factories;

use App\Enums\AddonPriceType;
use App\Models\Addon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Addon>
 */
class AddonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Decoration', 'Stage', 'Lighting', 'Generator', 'Sound system', 'Photography']),
            'price_type' => AddonPriceType::Fixed,
            'price' => fake()->randomElement([5000, 8000, 15000, 25000]),
            'is_active' => true,
        ];
    }

    public function perGuest(int $price = 50): static
    {
        return $this->state(['price_type' => AddonPriceType::PerGuest, 'price' => $price]);
    }
}
