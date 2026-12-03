<?php

use App\Enums\BookingStatus;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Hall;
use App\Models\Payment;
use App\Models\User;
use App\Services\BookingService;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/BookingTestHelpers.php';

beforeEach(function () {
    $this->manager = User::factory()->create();
    $this->admin = User::factory()->admin()->create();
    $this->hall = Hall::factory()->create(['capacity' => 500, 'base_rent' => 40000]);
});

function heldBooking(Hall $hall, User $by, array $overrides = []): Booking
{
    return app(BookingService::class)->create(bookingPayload($hall, $overrides), $by);
}

function pay(Booking $booking, int $amount): Payment
{
    return Payment::factory()->create(['booking_id' => $booking->id, 'amount' => $amount]);
}

test('a tentative booking cannot be confirmed without a payment', function () {
    $booking = heldBooking($this->hall, $this->manager);

    $this->actingAs($this->manager)
        ->post(route('bookings.confirm', $booking))
        ->assertSessionHasErrors('status');

    expect($booking->fresh()->status)->toBe(BookingStatus::Tentative);
});

test('a tentative booking with an advance can be confirmed', function () {
    $booking = heldBooking($this->hall, $this->manager);
    pay($booking, 10000);

    $this->actingAs($this->manager)
        ->post(route('bookings.confirm', $booking))
        ->assertSessionHasNoErrors();

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->confirmed_at)->not->toBeNull()
        ->and($booking->tentative_expires_at)->toBeNull()
        ->and(ActivityLog::where('action', 'confirmed')->where('subject_id', $booking->id)->exists())->toBeTrue();
});

test('a booking cannot be completed before its event date', function () {
    $booking = heldBooking($this->hall, $this->manager);
    pay($booking, 10000);
    $booking->update(['status' => BookingStatus::Confirmed]);

    $this->actingAs($this->manager)
        ->post(route('bookings.complete', $booking))
        ->assertSessionHasErrors('status');

    $this->travelTo($booking->event_date->copy()->setTime(20, 0));

    $this->actingAs($this->manager)
        ->post(route('bookings.complete', $booking))
        ->assertSessionHasNoErrors();

    expect($booking->fresh()->status)->toBe(BookingStatus::Completed);
});

test('a tentative booking cannot be completed', function () {
    $booking = heldBooking($this->hall, $this->manager);

    $this->travelTo($booking->event_date->copy()->addDay());

    $this->actingAs($this->manager)
        ->post(route('bookings.complete', $booking))
        ->assertSessionHasErrors('status');
});

test('cancelling needs a reason and frees the slot', function () {
    $booking = heldBooking($this->hall, $this->manager);

    $this->actingAs($this->manager)
        ->post(route('bookings.cancel', $booking), ['reason' => ''])
        ->assertSessionHasErrors('reason');

    $this->actingAs($this->manager)
        ->post(route('bookings.cancel', $booking), ['reason' => 'Family emergency', 'refund_amount' => 0])
        ->assertSessionHasNoErrors();

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Cancelled)
        ->and($booking->cancel_reason)->toBe('Family emergency')
        ->and($booking->slots()->whereNotNull('active_key')->count())->toBe(0);

    // The same slot can now be taken by someone else.
    $this->actingAs($this->manager)
        ->post(route('bookings.store'), bookingPayload($this->hall, ['customer' => ['phone' => '01812345678']]))
        ->assertSessionHasNoErrors();
});

test('the refund cannot be more than what was paid', function () {
    $booking = heldBooking($this->hall, $this->manager);
    pay($booking, 5000);

    $this->actingAs($this->manager)
        ->post(route('bookings.cancel', $booking), ['reason' => 'Changed venue', 'refund_amount' => 6000])
        ->assertSessionHasErrors('refund_amount');

    $this->actingAs($this->manager)
        ->post(route('bookings.cancel', $booking), ['reason' => 'Changed venue', 'refund_amount' => 4000])
        ->assertSessionHasNoErrors();

    expect($booking->fresh()->refund_amount)->toBe(4000);
});

test('a cancelled booking cannot change status again', function () {
    $booking = heldBooking($this->hall, $this->manager);
    pay($booking, 5000);
    $this->actingAs($this->manager)->post(route('bookings.cancel', $booking), ['reason' => 'No longer needed']);

    $this->actingAs($this->manager)->post(route('bookings.confirm', $booking))->assertForbidden();
    $this->actingAs($this->manager)->post(route('bookings.cancel', $booking), ['reason' => 'Again'])->assertForbidden();
});

test('only an admin can delete a booking, which frees its slot', function () {
    $booking = heldBooking($this->hall, $this->manager);

    $this->actingAs($this->manager)->delete(route('bookings.destroy', $booking))->assertForbidden();

    $this->actingAs($this->admin)
        ->delete(route('bookings.destroy', $booking))
        ->assertRedirect(route('bookings.index'));

    expect(Booking::find($booking->id))->toBeNull()
        ->and($booking->slots()->whereNotNull('active_key')->count())->toBe(0);
});

test('the detail page shows the booking with payments and allowed actions', function () {
    $booking = heldBooking($this->hall, $this->manager);
    pay($booking, 15000);

    $this->actingAs($this->manager)
        ->get(route('bookings.show', $booking))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('bookings/show')
            ->where('booking.booking_no', $booking->booking_no)
            ->where('booking.paid', 15000)
            ->where('booking.due', $booking->total - 15000)
            ->has('payments', 1)
            ->where('can.confirm', true)
            ->where('can.cancel', true)
            ->where('can.complete', false)
            ->where('can.delete', false)
            ->where('timeline.0.type', 'created')
            ->where('timeline.1.type', 'payment'));

    $this->actingAs($this->admin)
        ->get(route('bookings.show', $booking))
        ->assertInertia(fn (Assert $page) => $page->where('can.delete', true));
});

test('saving a booking opens its detail page', function () {
    $this->actingAs($this->manager)
        ->post(route('bookings.store'), bookingPayload($this->hall))
        ->assertRedirect(route('bookings.show', Booking::first()));
});
