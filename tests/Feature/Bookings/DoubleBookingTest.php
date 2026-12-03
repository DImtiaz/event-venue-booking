<?php

use App\Enums\BookingStatus;
use App\Enums\Shift;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Hall;
use App\Models\User;
use App\Services\SlotLocker;

require_once __DIR__.'/BookingTestHelpers.php';

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->hall = Hall::factory()->create(['capacity' => 500, 'base_rent' => 40000]);
});

test('the same hall, date and shift cannot be booked twice', function () {
    $this->actingAs($this->user)->post(route('bookings.store'), bookingPayload($this->hall))->assertSessionHasNoErrors();

    $this->actingAs($this->user)
        ->post(route('bookings.store'), bookingPayload($this->hall, ['customer' => ['phone' => '01812345678']]))
        ->assertSessionHasErrors('shift');

    expect(Booking::count())->toBe(1);
});

test('a different shift on the same date is allowed', function () {
    $this->actingAs($this->user)->post(route('bookings.store'), bookingPayload($this->hall, ['shift' => 'lunch']));
    $this->actingAs($this->user)->post(route('bookings.store'), bookingPayload($this->hall, ['shift' => 'dinner']))->assertSessionHasNoErrors();

    expect(Booking::count())->toBe(2);
});

test('a full day booking blocks both shifts and is blocked by either', function () {
    $this->actingAs($this->user)->post(route('bookings.store'), bookingPayload($this->hall, ['shift' => 'lunch']));

    $this->actingAs($this->user)
        ->post(route('bookings.store'), bookingPayload($this->hall, ['shift' => 'full_day']))
        ->assertSessionHasErrors('shift');

    $other = Hall::factory()->create(['capacity' => 500]);
    $this->actingAs($this->user)->post(route('bookings.store'), bookingPayload($other, ['shift' => 'full_day']))->assertSessionHasNoErrors();

    $this->actingAs($this->user)
        ->post(route('bookings.store'), bookingPayload($other, ['shift' => 'dinner']))
        ->assertSessionHasErrors('shift');
});

test('another hall on the same date and shift is allowed', function () {
    $other = Hall::factory()->create(['capacity' => 500]);

    $this->actingAs($this->user)->post(route('bookings.store'), bookingPayload($this->hall));
    $this->actingAs($this->user)->post(route('bookings.store'), bookingPayload($other))->assertSessionHasNoErrors();

    expect(Booking::count())->toBe(2);
});

test('a cancelled booking releases its slot for a new booking', function () {
    $this->actingAs($this->user)->post(route('bookings.store'), bookingPayload($this->hall));
    $first = Booking::sole();

    $first->update(['status' => BookingStatus::Cancelled, 'cancelled_at' => now()]);
    app(SlotLocker::class)->release($first);

    $this->actingAs($this->user)->post(route('bookings.store'), bookingPayload($this->hall))->assertSessionHasNoErrors();

    expect(Booking::count())->toBe(2)
        ->and(BookingSlot::whereNotNull('active_key')->count())->toBe(1);
});

test('a booking that loses the race at the database is rejected cleanly', function () {
    // Simulate another request winning between our availability check and our insert:
    // the first time we write a slot, a competing booking's slot appears first.
    $rival = Booking::factory()->create(['hall_id' => $this->hall->id]);
    $date = now()->addMonth()->toDateString();
    $injected = false;

    BookingSlot::creating(function (BookingSlot $slot) use (&$injected, $rival, $date) {
        if (! $injected && $slot->booking_id !== $rival->id) {
            $injected = true;
            BookingSlot::create(['booking_id' => $rival->id, 'hall_id' => $rival->hall_id, 'date' => $date, 'shift' => Shift::Dinner, 'active_key' => BookingSlot::ACTIVE]);
        }
    });

    $this->actingAs($this->user)
        ->post(route('bookings.store'), bookingPayload($this->hall))
        ->assertSessionHasErrors('shift');

    // The losing booking was rolled back entirely.
    expect(Booking::count())->toBe(1)
        ->and(BookingSlot::where('booking_id', '!=', $rival->id)->count())->toBe(0);
});

test('editing a booking onto a taken slot is rejected', function () {
    $this->actingAs($this->user)->post(route('bookings.store'), bookingPayload($this->hall, ['shift' => 'lunch']));
    $this->actingAs($this->user)->post(route('bookings.store'), bookingPayload($this->hall, ['shift' => 'dinner', 'customer' => ['phone' => '01812345678']]));
    $dinner = Booking::where('shift', 'dinner')->sole();

    $this->actingAs($this->user)
        ->put(route('bookings.update', $dinner), bookingPayload($this->hall, ['shift' => 'full_day', 'customer' => ['phone' => '01812345678']]))
        ->assertSessionHasErrors('shift');

    expect($dinner->fresh()->shift->value)->toBe('dinner');
});

test('a booking can be edited while keeping its own slot', function () {
    $this->actingAs($this->user)->post(route('bookings.store'), bookingPayload($this->hall));
    $booking = Booking::sole();

    $this->actingAs($this->user)
        ->put(route('bookings.update', $booking), bookingPayload($this->hall, ['guest_count' => 300]))
        ->assertSessionHasNoErrors();

    expect($booking->fresh()->guest_count)->toBe(300)
        ->and(BookingSlot::whereNotNull('active_key')->count())->toBe(1);
});
