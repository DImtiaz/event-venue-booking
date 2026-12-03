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
     * Seed the application's database with the demo accounts.
     * Full demo data (halls, bookings, payments) arrives in phase 2.
     */
    public function run(): void
    {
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
    }
}
