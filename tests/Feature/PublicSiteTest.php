<?php

use App\Models\Booking;
use App\Models\Hall;
use App\Models\Package;
use App\Models\User;
use App\Services\BookingService;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Bookings/BookingTestHelpers.php';

test('the home page lists active halls and packages without booking data', function () {
    $rooftop = Hall::factory()->create(['name' => 'Rooftop', 'capacity' => 150]);
    Hall::factory()->create(['name' => 'Closed', 'is_active' => false]);
    Package::factory()->create(['name' => 'Wedding', 'included_items' => ['Biryani', 'Borhani']]);
    Package::factory()->create(['is_active' => false]);
    Booking::factory()->count(3)->create(['hall_id' => $rooftop->id]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/home')
            ->has('venue.name')
            ->has('halls', 1)
            ->where('halls.0.name', 'Rooftop')
            ->has('packages', 1)
            ->where('packages.0.included_items', ['Biryani', 'Borhani'])
            ->missing('bookings'));
});

test('a hall page is found by slug and hides inactive halls', function () {
    $hall = Hall::factory()->create(['name' => 'Banquet', 'slug' => 'banquet']);
    $closed = Hall::factory()->create(['slug' => 'closed', 'is_active' => false]);

    $this->get(route('halls.show', 'banquet'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('public/hall')->where('hall.id', $hall->id));

    $this->get(route('halls.show', $closed->slug))->assertNotFound();
});

test('availability says free or booked per shift and nothing about who booked', function () {
    $a = Hall::factory()->create(['capacity' => 300]);
    $b = Hall::factory()->create(['capacity' => 100]);
    $date = now()->addMonth()->toDateString();

    app(BookingService::class)->create(bookingPayload($a, ['event_date' => $date, 'shift' => 'dinner', 'guest_count' => 50]), User::factory()->create());

    $json = $this->getJson(route('availability', ['date' => $date, 'guests' => 200]))
        ->assertOk()
        ->json('halls');

    $byId = collect($json)->keyBy('id');
    expect($byId[$a->id])->toMatchArray(['lunch' => true, 'dinner' => false, 'fits' => true])
        ->and($byId[$b->id])->toMatchArray(['lunch' => true, 'dinner' => true, 'fits' => false])
        ->and(array_keys($byId[$a->id]))->toEqualCanonicalizing(['id', 'name', 'slug', 'capacity', 'lunch', 'dinner', 'fits']);

    $this->getJson(route('availability', ['date' => now()->subDay()->toDateString()]))->assertUnprocessable();
});
