<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Hall;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('guests cannot see the calendar', function () {
    $this->get(route('calendar'))->assertRedirect(route('login'));
    $this->getJson(route('calendar.events', ['start' => '2026-12-01', 'end' => '2027-01-01']))->assertUnauthorized();
});

test('the calendar page lists active halls', function () {
    Hall::factory()->create(['name' => 'Rooftop']);
    Hall::factory()->create(['name' => 'Closed hall', 'is_active' => false]);

    $this->actingAs($this->user)
        ->get(route('calendar'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('calendar/index')
            ->has('halls', 1)
            ->where('halls.0.name', 'Rooftop'));
});

test('events cover the requested range, filter by hall and carry no money', function () {
    $a = Hall::factory()->create();
    $b = Hall::factory()->create();

    Booking::factory()->create(['hall_id' => $a->id, 'event_date' => '2026-12-10']);
    Booking::factory()->create(['hall_id' => $b->id, 'event_date' => '2026-12-12']);
    Booking::factory()->create(['hall_id' => $a->id, 'event_date' => '2027-02-01']);
    Booking::factory()->cancelled()->create(['hall_id' => $a->id, 'event_date' => '2026-12-15']);

    $range = ['start' => '2026-11-29', 'end' => '2027-01-10'];

    $all = $this->actingAs($this->user)->getJson(route('calendar.events', $range))->assertOk()->json();
    expect($all)->toHaveCount(2)
        ->and($all[0])->not->toHaveKeys(['total', 'due', 'paid'])
        ->and($all[0]['date'])->toBe('2026-12-10');

    $hallA = $this->actingAs($this->user)->getJson(route('calendar.events', [...$range, 'hall' => $a->id]))->json();
    expect($hallA)->toHaveCount(1);

    $withCancelled = $this->actingAs($this->user)->getJson(route('calendar.events', [...$range, 'cancelled' => 1]))->json();
    expect($withCancelled)->toHaveCount(3)
        ->and(collect($withCancelled)->pluck('status'))->toContain(BookingStatus::Cancelled->value);
});
