<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Hall;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use App\Services\EventSheet;
use Carbon\CarbonImmutable;

require_once __DIR__.'/Bookings/BookingTestHelpers.php';

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('the booking agreement is a PDF for signed-in staff only', function () {
    $hall = Hall::factory()->create(['capacity' => 500]);
    $booking = app(BookingService::class)->create(bookingPayload($hall), $this->user);

    $response = $this->actingAs($this->user)->get(route('bookings.agreement', $booking));

    $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($response->getContent(), 0, 5))->toBe('%PDF-')
        ->and($response->headers->get('Content-Disposition'))->toContain("Agreement-{$booking->booking_no}.pdf");

    auth()->logout();
    $this->get(route('bookings.agreement', $booking))->assertRedirect(route('login'));
});

test('the event sheet groups a day\'s live bookings by hall and shift', function () {
    $date = CarbonImmutable::parse('2027-01-15');
    $a = Hall::factory()->create(['name' => 'A Hall']);
    $b = Hall::factory()->create(['name' => 'B Hall']);

    Booking::factory()->create(['hall_id' => $b->id, 'event_date' => $date, 'shift' => 'dinner', 'guest_count' => 100]);
    Booking::factory()->create(['hall_id' => $b->id, 'event_date' => $date, 'shift' => 'lunch', 'guest_count' => 50]);
    Booking::factory()->create(['hall_id' => $a->id, 'event_date' => $date, 'shift' => 'full_day', 'guest_count' => 200]);
    Booking::factory()->cancelled()->create(['hall_id' => $a->id, 'event_date' => $date, 'shift' => 'lunch']);
    Booking::factory()->create(['hall_id' => $a->id, 'event_date' => $date->addDay()]);

    $sheet = app(EventSheet::class)->forDate($date);

    expect($sheet['events'])->toBe(3)
        ->and($sheet['guests'])->toBe(350)
        ->and(array_column($sheet['halls'], 'name'))->toBe(['A Hall', 'B Hall'])
        ->and(array_column($sheet['halls'][1]['rows'], 'shift'))->toBe(['Lunch', 'Dinner'])
        ->and($sheet['halls'][1]['rows'][0])->not->toHaveKeys(['total', 'due', 'paid']);
});

test('the event sheet PDF defaults to today and validates the date', function () {
    $this->actingAs($this->user)
        ->get(route('event-sheet'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $this->actingAs($this->user)
        ->get(route('event-sheet', ['date' => 'tomorrow']))
        ->assertSessionHasErrors('date');
});

test('agreement terms come from settings, one per line', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.venue-settings.update'), [
            ...Setting::allValues(),
            'agreement_terms' => "First term\n\nSecond term",
        ])
        ->assertSessionHasNoErrors();

    expect(Setting::get('agreement_terms'))->toBe("First term\n\nSecond term");
});

test('cancelled bookings still print an agreement for the record', function () {
    $booking = Booking::factory()->create(['status' => BookingStatus::Cancelled]);

    $this->actingAs($this->user)->get(route('bookings.agreement', $booking))->assertOk();
});
