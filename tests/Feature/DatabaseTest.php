<?php

use App\Enums\BookingStatus;
use App\Enums\Shift;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Hall;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\SmsLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\UniqueConstraintViolationException;

test('demo seeder builds a realistic data set', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::where('email', 'admin@demo.test')->first()->isAdmin())->toBeTrue()
        ->and(User::where('email', 'manager@demo.test')->first()->isManager())->toBeTrue()
        ->and(Hall::count())->toBe(3)
        ->and(Customer::count())->toBe(40)
        ->and(Booking::count())->toBe(60)
        ->and(Payment::count())->toBeGreaterThan(80)
        ->and(Enquiry::count())->toBe(10)
        ->and(SmsLog::count())->toBeGreaterThan(0);

    foreach (BookingStatus::cases() as $status) {
        expect(Booking::where('status', $status)->exists())->toBeTrue();
    }

    expect(Booking::where('event_date', '<', today())->exists())->toBeTrue()
        ->and(Booking::where('event_date', '>', today())->exists())->toBeTrue();
});

test('every seeded booking gets a booking number', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Booking::whereNull('booking_no')->count())->toBe(0)
        ->and(Booking::first()->booking_no)->toMatch('/^HB-\\d{4}-\\d{4}$/');
});

test('seeded data never double books or overpays', function () {
    $this->seed(DatabaseSeeder::class);

    $duplicates = BookingSlot::whereNotNull('active_key')
        ->selectRaw('hall_id, date, shift, count(*) as c')
        ->groupBy('hall_id', 'date', 'shift')
        ->havingRaw('count(*) > 1')
        ->get();

    expect($duplicates)->toBeEmpty();

    Booking::withSum('payments', 'amount')->get()->each(function (Booking $booking) {
        expect((int) $booking->payments_sum_amount)->toBeLessThanOrEqual($booking->total);
    });

    expect(Booking::active()->doesntHave('slots')->exists())->toBeFalse()
        ->and(Booking::where('status', BookingStatus::Confirmed)->doesntHave('payments')->exists())->toBeFalse();
});

test('the slot index rejects a second active booking for the same hall, date and shift', function () {
    $hall = Hall::factory()->create();
    [$first, $second] = Booking::factory()->count(2)->create(['hall_id' => $hall->id]);

    $slot = fn (Booking $booking, ?int $active) => BookingSlot::create([
        'booking_id' => $booking->id,
        'hall_id' => $hall->id,
        'date' => '2027-01-15',
        'shift' => Shift::Dinner,
        'active_key' => $active,
    ]);

    $slot($first, BookingSlot::ACTIVE);

    expect(fn () => $slot($second, BookingSlot::ACTIVE))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('released slots do not block new bookings', function () {
    $hall = Hall::factory()->create();
    [$first, $second, $third] = Booking::factory()->count(3)->create(['hall_id' => $hall->id]);

    foreach ([[$first, null], [$second, null], [$third, BookingSlot::ACTIVE]] as [$booking, $active]) {
        BookingSlot::create([
            'booking_id' => $booking->id,
            'hall_id' => $hall->id,
            'date' => '2027-01-15',
            'shift' => Shift::Lunch,
            'active_key' => $active,
        ]);
    }

    expect(BookingSlot::count())->toBe(3);
});

test('booking numbers come from the id and receipt numbers run per year', function () {
    $booking = Booking::factory()->create();

    expect($booking->fresh()->booking_no)->toBe(sprintf('HB-%s-%04d', now()->format('Y'), $booking->id))
        ->and(Payment::nextReceiptNumber(2027))->toBe('MR-2027-00001');

    Payment::factory()->create(['receipt_no' => 'MR-2027-00009']);

    expect(Payment::nextReceiptNumber(2027))->toBe('MR-2027-00010');
});

test('settings fall back to defaults and cache stored values', function () {
    expect(Setting::get('tentative_hold_days'))->toBe(3);

    Setting::put('tentative_hold_days', 5);
    Setting::put('vat_percent', 7.5);

    expect(Setting::get('tentative_hold_days'))->toBe(5)
        ->and(Setting::get('vat_percent'))->toBe(7.5)
        ->and(Setting::get('venue_name'))->toBe('Shapla Convention Hall');
});

test('a booking reports paid and due amounts', function () {
    $booking = Booking::factory()->create(['total' => 100000]);
    Payment::factory()->create(['booking_id' => $booking->id, 'amount' => 30000]);
    Payment::factory()->create(['booking_id' => $booking->id, 'amount' => 20000]);

    expect($booking->paidAmount())->toBe(50000)
        ->and($booking->dueAmount())->toBe(50000);
});
