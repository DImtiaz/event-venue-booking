<?php

namespace Database\Seeders;

use App\Enums\AddonPriceType;
use App\Models\Addon;
use App\Models\Hall;
use App\Models\Package;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Venue settings, halls, packages and add-ons for Shapla Convention Hall. */
class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Setting::DEFAULTS as $key => $value) {
            Setting::put($key, $value);
        }

        $halls = [
            ['Ground Floor Hall', 500, 60000, 'Our largest hall, column-free with a 40 ft stage wall, separate bride and groom rooms and a dedicated dining area. Ideal for weddings and receptions.'],
            ['Banquet 2nd Floor', 300, 40000, 'Elegant banquet hall with chandeliers, central AC and lift access. Suits mid-size weddings, Gaye Holud and corporate dinners.'],
            ['Rooftop', 150, 25000, 'Open-air rooftop with string lights and a covered buffet area. Popular for birthdays, Akika and evening get-togethers.'],
        ];

        foreach ($halls as [$name, $capacity, $rent, $description]) {
            Hall::create([
                'name' => $name,
                'slug' => Str::slug($name),
                'capacity' => $capacity,
                'description' => $description,
                'photos' => [],
                'base_rent' => $rent,
                'is_active' => true,
            ]);
        }

        $packages = [
            ['Wedding', 1200, 200, 'Full wedding menu with traditional Dhakai items.', ['Kacchi biryani', 'Chicken roast', 'Beef rezala', 'Jali kabab', 'Borhani', 'Firni', 'Mineral water', 'Soft drinks']],
            ['Gaye Holud', 750, 100, 'Colourful holud menu with snacks and sweets.', ['Morog polao', 'Chicken curry', 'Shahi jilapi', 'Mishti doi', 'Lemon juice']],
            ['Akika', 650, 80, 'Simple family menu for Akika ceremonies.', ['Plain polao', 'Beef curry', 'Mutton rezala', 'Salad', 'Firni']],
            ['Birthday', 550, 50, 'Kid-friendly menu with cake table setup.', ['Fried rice', 'Chicken fry', 'Chowmein', 'Soft drinks', 'Cake table setup']],
            ['Corporate', 900, 50, 'Buffet lunch or dinner for offices and conferences.', ['Plain rice', 'Chicken masala', 'Fish curry', 'Mixed vegetables', 'Dal', 'Dessert', 'Tea & coffee']],
        ];

        foreach ($packages as [$name, $price, $min, $description, $items]) {
            Package::create([
                'name' => $name,
                'description' => $description,
                'included_items' => $items,
                'price_per_guest' => $price,
                'min_guests' => $min,
                'is_active' => true,
            ]);
        }

        $addons = [
            ['Decoration', AddonPriceType::Fixed, 25000],
            ['Stage', AddonPriceType::Fixed, 15000],
            ['Lighting', AddonPriceType::Fixed, 12000],
            ['Generator', AddonPriceType::Fixed, 8000],
            ['Sound system', AddonPriceType::Fixed, 6000],
            ['Photography', AddonPriceType::Fixed, 20000],
            ['Extra chairs', AddonPriceType::PerGuest, 30],
        ];

        foreach ($addons as [$name, $type, $price]) {
            Addon::create(['name' => $name, 'price_type' => $type, 'price' => $price, 'is_active' => true]);
        }
    }
}
