<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Full demo data. Dates are relative to today, so the demo never looks stale.
     * Faker and mt_rand are seeded so names and amounts stay stable between resets.
     */
    public function run(): void
    {
        fake()->seed(2026);
        mt_srand(2026);

        User::factory()->create([
            'name' => 'Rafiqul Islam',
            'email' => 'admin@demo.test',
            'role' => Role::Admin,
        ]);

        User::factory()->create([
            'name' => 'Nasrin Akter',
            'email' => 'manager@demo.test',
            'role' => Role::Manager,
        ]);

        User::factory()->create([
            'name' => 'Jahid Hasan',
            'email' => 'jahid@demo.test',
            'role' => Role::Manager,
        ]);

        $this->call([
            CatalogueSeeder::class,
            DemoBookingSeeder::class,
        ]);
    }
}
