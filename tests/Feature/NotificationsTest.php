<?php

use App\Enums\BookingStatus;
use App\Enums\SmsType;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Hall;
use App\Models\Package;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\BookingService;
use App\Services\BookingStatusService;
use App\Services\PaymentService;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Bookings/BookingTestHelpers.php';

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->manager = User::factory()->create();
    $this->hall = Hall::factory()->create(['name' => 'Rooftop', 'capacity' => 500, 'base_rent' => 50000]);
    $this->bookings = app(BookingService::class);
});

function advance(Booking $booking, User $by, int $amount = 10000): void
{
    app(PaymentService::class)->record($booking, [
        'amount' => $amount, 'method' => 'cash', 'transaction_ref' => null, 'paid_on' => now()->toDateString(), 'note' => null,
    ], $by);
}

test('a payment and a confirmation each write a Bangla SMS to the log', function () {
    $booking = $this->bookings->create(bookingPayload($this->hall), $this->manager);
    advance($booking, $this->manager);
    app(BookingStatusService::class)->confirm($booking->fresh(), $this->manager);

    $payment = SmsLog::where('type', SmsType::PaymentReceived)->sole();
    expect($payment->phone)->toBe('01712345678')
        ->and($payment->locale)->toBe('bn')
        ->and($payment->driver)->toBe('log')
        ->and($payment->message)->toContain('১০,০০০')->not->toContain('Received');

    $confirmed = SmsLog::where('type', SmsType::BookingConfirmed)->sole();
    expect($confirmed->message)->toContain((string) $booking->booking_no)
        ->toContain('নিশ্চিত');
});

test('messages fall back to English when SMS_LOCALE is en', function () {
    config(['app.sms_locale' => 'en']);
    $booking = $this->bookings->create(bookingPayload($this->hall), $this->manager);
    advance($booking, $this->manager, 15000);

    expect(SmsLog::sole()->message)->toStartWith('Received Tk 15,000 for booking '.$booking->booking_no);
});

test('expired holds are cancelled by the system and their slot is freed', function () {
    $booking = $this->bookings->create(bookingPayload($this->hall), $this->manager);
    $booking->update(['tentative_expires_at' => now()->subMinute()]);

    $this->artisan('bookings:expire-holds')->assertSuccessful();

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Cancelled)
        ->and($booking->slots()->whereNotNull('active_key')->count())->toBe(0);

    $log = ActivityLog::where('action', 'expired')->sole();
    expect($log->user_id)->toBeNull()->and($log->subject_id)->toBe($booking->id);

    // Same hall, date and shift can now be booked again.
    expect($this->bookings->create(bookingPayload($this->hall, ['customer' => ['phone' => '01812345678']]), $this->manager)->status)
        ->toBe(BookingStatus::Tentative);
});

test('holds ending within a day get one warning SMS', function () {
    $soon = $this->bookings->create(bookingPayload($this->hall), $this->manager);
    $soon->update(['tentative_expires_at' => now()->addHours(10)]);
    $later = $this->bookings->create(bookingPayload($this->hall, ['shift' => 'lunch']), $this->manager);
    $later->update(['tentative_expires_at' => now()->addDays(2)]);

    $this->artisan('bookings:expire-holds')->assertSuccessful();
    $this->artisan('bookings:expire-holds')->assertSuccessful();

    expect(SmsLog::where('type', SmsType::TentativeExpiring)->pluck('booking_id')->all())->toBe([$soon->id])
        ->and($soon->fresh()->status)->toBe(BookingStatus::Tentative);
});

test('due reminders go once to confirmed bookings three days out that still owe', function () {
    $date = now()->addDays(3)->toDateString();
    $owing = $this->bookings->create(bookingPayload($this->hall, ['event_date' => $date]), $this->manager);
    advance($owing, $this->manager);
    $owing->update(['status' => BookingStatus::Confirmed]);

    $paid = $this->bookings->create(bookingPayload($this->hall, ['event_date' => $date, 'shift' => 'lunch']), $this->manager);
    advance($paid, $this->admin, 50000);
    $paid->update(['status' => BookingStatus::Confirmed]);

    $this->artisan('bookings:due-reminders')->assertSuccessful();
    $this->artisan('bookings:due-reminders')->assertSuccessful();

    expect(SmsLog::where('type', SmsType::DueReminder)->pluck('booking_id')->all())->toBe([$owing->id]);
});

test('demo:reset refuses to run outside demo mode', function () {
    config(['app.demo' => false]);

    $this->artisan('demo:reset')->assertFailed();
    expect(User::count())->toBe(2);
});

test('the scheduler runs the three jobs', function () {
    $this->artisan('schedule:list')
        ->expectsOutputToContain('bookings:expire-holds')
        ->expectsOutputToContain('bookings:due-reminders')
        ->expectsOutputToContain('demo:reset')
        ->assertSuccessful();
});

test('bookings, catalogue edits and settings are logged with who did them', function () {
    $booking = $this->bookings->create(bookingPayload($this->hall), $this->manager);

    $this->actingAs($this->admin)->put(route('admin.packages.update', Package::factory()->create(['name' => 'Wedding'])), [
        'name' => 'Wedding Deluxe', 'included_items' => 'Biryani', 'price_per_guest' => 1200, 'min_guests' => 100, 'is_active' => true,
    ]);

    expect(ActivityLog::where('action', 'created')->where('subject_id', $booking->id)->value('user_id'))->toBe($this->manager->id);

    $edit = ActivityLog::where('action', 'updated')->where('subject_type', (new Package)->getMorphClass())->sole();
    expect($edit->user_id)->toBe($this->admin->id)
        ->and($edit->description)->toBe('Updated package Wedding Deluxe')
        ->and($edit->properties['fields'])->toContain('name');
});

test('only admins see the SMS and activity logs', function () {
    $this->actingAs($this->manager)->get(route('admin.sms-logs.index'))->assertForbidden();
    $this->actingAs($this->manager)->get(route('admin.activity.index'))->assertForbidden();

    $booking = $this->bookings->create(bookingPayload($this->hall), $this->manager);
    advance($booking, $this->manager);

    $this->actingAs($this->admin)->get(route('admin.sms-logs.index', ['type' => 'payment_received']))
        ->assertInertia(fn (Assert $page) => $page->component('admin/sms-logs')->has('messages.data', 1));

    $this->actingAs($this->admin)->get(route('admin.activity.index', ['user' => $this->manager->id]))
        ->assertInertia(fn (Assert $page) => $page->component('admin/activity-log')
            ->where('entries.data.0.user', $this->manager->name));
});
