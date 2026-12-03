<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Enquiry;
use App\Models\Hall;
use App\Models\Installment;
use App\Models\Payment;
use App\Models\User;
use App\Services\BookingService;
use App\Services\BookingStatusService;
use App\Services\DashboardService;
use App\Services\PaymentService;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Bookings/BookingTestHelpers.php';

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-06-15 10:00', 'Asia/Dhaka'));
    $this->admin = User::factory()->admin()->create();
    $this->manager = User::factory()->create();
    $this->hall = Hall::factory()->create(['name' => 'Rooftop', 'capacity' => 500, 'base_rent' => 50000]);
    $this->bookings = app(BookingService::class);
    $this->payments = app(PaymentService::class);
});

function payOn(Booking $booking, int $amount, string $on, User $by): Payment
{
    return app(PaymentService::class)->record($booking, [
        'amount' => $amount, 'method' => 'cash', 'transaction_ref' => null, 'paid_on' => $on, 'note' => null,
    ], $by);
}

test('the dashboard sends revenue to admins only', function () {
    $booking = $this->bookings->create(bookingPayload($this->hall, ['event_date' => '2026-06-20']), $this->admin);
    payOn($booking, 20000, '2026-06-10', $this->admin);
    payOn($booking, 5000, '2026-05-02', $this->admin);

    $this->actingAs($this->admin)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('revenue.month_revenue', 20000)
            ->where('revenue.previous_month_revenue', 5000)
            ->has('revenue.chart', 6)
            ->where('revenue.chart.5.month', '2026-06')
            ->where('revenue.shifts.booked', 1)
            ->where('revenue.shifts.free', 59)
            ->where('operations.counts.upcoming', 1));

    $response = $this->actingAs($this->manager)->get(route('dashboard'));
    $response->assertInertia(fn (Assert $page) => $page
        ->component('dashboard')
        ->missing('revenue')
        ->where('operations.counts.upcoming', 1));

    // Belt and braces: no revenue keys anywhere in the manager's page data.
    expect($response->getContent())->not->toContain('month_revenue')
        ->not->toContain('previous_month_revenue');
});

test('the dashboard lists today, expiring holds and new enquiries', function () {
    $today = $this->bookings->create(bookingPayload($this->hall, ['event_date' => '2026-06-15']), $this->manager);
    $hold = $this->bookings->create(bookingPayload($this->hall, ['event_date' => '2026-07-01']), $this->manager);
    $hold->update(['tentative_expires_at' => now()->addDay()]);
    Enquiry::factory()->count(2)->create(['status' => 'new']);

    $this->actingAs($this->manager)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('operations.today.0.id', $today->id)
            ->where('operations.expiring.0.id', $hold->id)
            ->where('operations.counts.enquiries', 2));
});

test('overdue dues come from a passed event or a missed instalment', function () {
    $past = $this->bookings->create(bookingPayload($this->hall, ['event_date' => '2026-07-01']), $this->admin);
    payOn($past, 10000, '2026-05-01', $this->admin);
    $past->update(['status' => BookingStatus::Completed, 'event_date' => '2026-06-01']);

    $missed = $this->bookings->create(bookingPayload($this->hall, ['event_date' => '2026-08-01']), $this->admin);
    payOn($missed, 10000, '2026-06-01', $this->admin);
    $missed->update(['status' => BookingStatus::Confirmed]);
    Installment::create(['booking_id' => $missed->id, 'due_date' => '2026-06-10', 'amount' => 30000]);

    $onTrack = $this->bookings->create(bookingPayload($this->hall, ['event_date' => '2026-09-01']), $this->admin);
    payOn($onTrack, 10000, '2026-06-01', $this->admin);
    $onTrack->update(['status' => BookingStatus::Confirmed]);
    Installment::create(['booking_id' => $onTrack->id, 'due_date' => '2026-07-10', 'amount' => 30000]);

    $rows = app(DashboardService::class)->overdue(CarbonImmutable::today());

    expect(array_column($rows, 'id'))->toBe([$past->id, $missed->id])
        ->and($rows[0]['due'])->toBe(40000)
        ->and($rows[1]['overdue_since'])->toBe('2026-06-10');
});

test('managers cannot open or export reports', function () {
    $this->actingAs($this->manager)->get(route('admin.reports.index'))->assertForbidden();
    $this->actingAs($this->manager)->get(route('admin.reports.export', ['format' => 'csv']))->assertForbidden();
    $this->actingAs($this->manager)->get(route('admin.reports.export', ['format' => 'pdf']))->assertForbidden();
});

test('revenue by month and by hall add up the payments in range', function () {
    $other = Hall::factory()->create(['name' => 'Banquet', 'capacity' => 500, 'base_rent' => 40000]);
    $a = $this->bookings->create(bookingPayload($this->hall, ['event_date' => '2026-07-01']), $this->admin);
    $b = $this->bookings->create(bookingPayload($other, ['event_date' => '2026-07-02']), $this->admin);
    payOn($a, 10000, '2026-04-20', $this->admin);
    payOn($a, 15000, '2026-06-01', $this->admin);
    payOn($b, 8000, '2026-06-05', $this->admin);
    payOn($b, 1000, '2026-03-31', $this->admin); // outside the range

    $reports = app(ReportService::class);
    $from = CarbonImmutable::parse('2026-04-01');
    $to = CarbonImmutable::parse('2026-06-30');

    $monthly = $reports->build('revenue-month', $from, $to);
    expect(array_column($monthly['rows'], 'revenue'))->toBe([10000, 0, 23000])
        ->and($monthly['totals']['revenue'])->toBe(33000);

    $byHall = $reports->build('revenue-hall', $from, $to);
    expect(collect($byHall['rows'])->pluck('revenue', 'hall')->all())->toBe(['Banquet' => 8000, 'Rooftop' => 25000])
        ->and($byHall['totals']['revenue'])->toBe(33000);
});

test('occupancy counts booked shifts out of two per day', function () {
    $this->bookings->create(bookingPayload($this->hall, ['event_date' => '2026-06-20', 'shift' => 'full_day']), $this->admin);
    $cancelled = $this->bookings->create(bookingPayload($this->hall, ['event_date' => '2026-06-21']), $this->admin);
    app(BookingStatusService::class)->cancel($cancelled, $this->admin, 'Changed plans', 0);

    $report = app(ReportService::class)->build('occupancy', CarbonImmutable::parse('2026-06-16'), CarbonImmutable::parse('2026-06-25'));

    expect($report['rows'][0])->toMatchArray(['hall' => 'Rooftop', 'booked' => 2, 'available' => 20, 'occupancy' => 10.0]);
});

test('admins see a report page and can export it as csv and pdf', function () {
    $booking = $this->bookings->create(bookingPayload($this->hall, ['event_date' => '2026-06-20']), $this->admin);
    payOn($booking, 20000, '2026-06-10', $this->admin);

    $this->actingAs($this->admin)
        ->get(route('admin.reports.index', ['type' => 'dues', 'from' => '2026-06-01', 'to' => '2026-06-30']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/index')
            ->where('filters.type', 'dues')
            ->where('report.type', 'dues'));

    $booking->update(['status' => BookingStatus::Confirmed]);

    $csv = $this->actingAs($this->admin)
        ->get(route('admin.reports.export', ['type' => 'bookings', 'format' => 'csv', 'from' => '2026-06-01', 'to' => '2026-06-30']));
    $csv->assertOk()->assertDownload('bookings-2026-06-01-to-2026-06-30.csv');
    $content = $csv->streamedContent();
    expect($content)->toContain('"Booking no","Event date"')
        ->toContain($booking->booking_no)
        ->toContain('Kamrul Hossain')
        ->toContain('"1 booking"');

    $this->actingAs($this->admin)
        ->get(route('admin.reports.export', ['type' => 'occupancy', 'format' => 'pdf']))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

test('an unknown report type is rejected', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.index', ['type' => 'payroll']))
        ->assertSessionHasErrors('type');
});
