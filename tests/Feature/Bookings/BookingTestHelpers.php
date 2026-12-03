<?php

use App\Models\Hall;
use App\Models\Package;

/** A valid booking payload for the given hall. */
function bookingPayload(Hall $hall, array $overrides = []): array
{
    return array_replace_recursive([
        'customer' => ['phone' => '01712345678', 'name' => 'Kamrul Hossain'],
        'hall_id' => $hall->id,
        'event_date' => now()->addMonth()->toDateString(),
        'shift' => 'dinner',
        'event_type' => 'wedding',
        'package_id' => null,
        'guest_count' => 100,
        'addons' => [],
        'discount' => 0,
    ], $overrides);
}

function makePackage(array $attributes = []): Package
{
    return Package::factory()->create(['price_per_guest' => 1000, 'min_guests' => 50, ...$attributes]);
}
