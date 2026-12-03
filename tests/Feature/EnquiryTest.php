<?php

use App\Enums\BookingStatus;
use App\Enums\EnquiryStatus;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Hall;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Bookings/BookingTestHelpers.php';

beforeEach(function () {
    RateLimiter::clear('enquiry:127.0.0.1');
    $this->hall = Hall::factory()->create(['capacity' => 300]);
    $this->manager = User::factory()->create();
});

function enquiryPayload(array $overrides = []): array
{
    return [
        'name' => 'Farhana Akter',
        'phone' => '01712345678',
        'event_date' => now()->addMonths(2)->toDateString(),
        'shift' => 'dinner',
        'hall_id' => null,
        'guest_count' => 200,
        'event_type' => 'wedding',
        'message' => 'Holud the night before as well?',
        'website' => '',
        ...$overrides,
    ];
}

/** Enquiry columns only, for the model factory. */
function enquiryRow(array $overrides = []): array
{
    return array_diff_key(enquiryPayload($overrides), ['website' => true]);
}

test('a visitor can send an enquiry', function () {
    $this->post(route('enquiry.store'), enquiryPayload(['hall_id' => $this->hall->id]))
        ->assertRedirect(route('enquiry.create'))
        ->assertSessionHas('enquiry_sent', true);

    $enquiry = Enquiry::sole();
    expect($enquiry->status)->toBe(EnquiryStatus::New)
        ->and($enquiry->hall_id)->toBe($this->hall->id);

    $this->get(route('enquiry.create'))
        ->assertInertia(fn (Assert $page) => $page->component('public/enquiry')->where('sent', true));
});

test('enquiries are validated', function () {
    $this->post(route('enquiry.store'), enquiryPayload([
        'phone' => '12345',
        'event_date' => now()->subDay()->toDateString(),
        'guest_count' => 2,
    ]))->assertSessionHasErrors(['phone', 'event_date', 'guest_count']);

    expect(Enquiry::count())->toBe(0);
});

test('the honeypot quietly drops bot submissions', function () {
    $this->post(route('enquiry.store'), enquiryPayload(['website' => 'http://spam.example']))
        ->assertRedirect(route('enquiry.create'))
        ->assertSessionHas('enquiry_sent', true);

    expect(Enquiry::count())->toBe(0);
});

test('enquiries are rate limited per visitor', function () {
    foreach (range(1, 5) as $n) {
        $this->post(route('enquiry.store'), enquiryPayload(['phone' => '0171234567'.$n]))->assertRedirect();
    }

    $this->post(route('enquiry.store'), enquiryPayload(['phone' => '01812345678']))->assertTooManyRequests();
    expect(Enquiry::count())->toBe(5);
});

test('converting an enquiry creates a tentative booking and links it', function () {
    $enquiry = Enquiry::factory()->create([...enquiryRow(['hall_id' => $this->hall->id]), 'status' => EnquiryStatus::New]);

    $this->actingAs($this->manager)
        ->post(route('enquiries.convert', $enquiry))
        ->assertRedirect(route('bookings.show', Booking::sole()));

    $booking = Booking::sole();
    $enquiry->refresh();

    expect($booking->status)->toBe(BookingStatus::Tentative)
        ->and($booking->hall_id)->toBe($this->hall->id)
        ->and($booking->event_date->toDateString())->toBe($enquiry->event_date->toDateString())
        ->and($booking->guest_count)->toBe(200)
        ->and($booking->customer->phone)->toBe('01712345678')
        ->and($booking->created_by)->toBe($this->manager->id)
        ->and($booking->slots()->whereNotNull('active_key')->count())->toBe(1)
        ->and($enquiry->status)->toBe(EnquiryStatus::Converted)
        ->and($enquiry->booking_id)->toBe($booking->id);
});

test('an enquiry without a hall needs one chosen at conversion', function () {
    $enquiry = Enquiry::factory()->create(enquiryRow());

    $this->actingAs($this->manager)->post(route('enquiries.convert', $enquiry))->assertSessionHasErrors('hall_id');

    $small = Hall::factory()->create(['capacity' => 100]);
    $this->actingAs($this->manager)->post(route('enquiries.convert', $enquiry), ['hall_id' => $small->id])->assertSessionHasErrors('hall_id');

    $this->actingAs($this->manager)->post(route('enquiries.convert', $enquiry), ['hall_id' => $this->hall->id])->assertSessionHasNoErrors();
    expect(Booking::count())->toBe(1);
});

test('conversion fails cleanly when the slot was booked meanwhile', function () {
    $enquiry = Enquiry::factory()->create(enquiryRow(['hall_id' => $this->hall->id]));
    app(BookingService::class)->create(bookingPayload($this->hall, [
        'event_date' => $enquiry->event_date->toDateString(),
        'shift' => 'full_day',
        'customer' => ['phone' => '01912345678'],
    ]), $this->manager);

    $this->actingAs($this->manager)->post(route('enquiries.convert', $enquiry))->assertSessionHasErrors('shift');

    expect(Booking::count())->toBe(1)
        ->and($enquiry->fresh()->status)->toBe(EnquiryStatus::New)
        ->and(Customer::where('phone', '01712345678')->exists())->toBeFalse();
});

test('a converted enquiry cannot be converted or closed again', function () {
    $enquiry = Enquiry::factory()->create(enquiryRow(['hall_id' => $this->hall->id]));
    $this->actingAs($this->manager)->post(route('enquiries.convert', $enquiry));

    $this->actingAs($this->manager)->post(route('enquiries.convert', $enquiry))->assertSessionHasErrors('enquiry');
    $this->actingAs($this->manager)->post(route('enquiries.close', $enquiry))->assertSessionHasErrors('enquiry');
    expect(Booking::count())->toBe(1);
});

test('enquiries can be closed and reopened', function () {
    $enquiry = Enquiry::factory()->create(enquiryRow());

    $this->actingAs($this->manager)->post(route('enquiries.close', $enquiry));
    expect($enquiry->fresh()->status)->toBe(EnquiryStatus::Closed);

    $this->actingAs($this->manager)->post(route('enquiries.reopen', $enquiry));
    expect($enquiry->fresh()->status)->toBe(EnquiryStatus::New);
});

test('staff see new enquiries by default with slot status; guests cannot', function () {
    Enquiry::factory()->create(enquiryRow(['hall_id' => $this->hall->id]));
    Enquiry::factory()->create([...enquiryRow(), 'status' => EnquiryStatus::Closed]);

    $this->actingAs($this->manager)
        ->get(route('enquiries.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('enquiries/index')
            ->has('enquiries.data', 1)
            ->where('enquiries.data.0.slot_free', true)
            ->where('counts.new', 1));

    $this->actingAs($this->manager)
        ->get(route('enquiries.index', ['status' => 'closed']))
        ->assertInertia(fn (Assert $page) => $page->has('enquiries.data', 1));

    auth()->logout();
    $this->get(route('enquiries.index'))->assertRedirect(route('login'));
});
