<?php

use App\Enums\BookingStatus;
use App\Models\Hall;
use App\Models\Payment;
use App\Models\User;
use App\Services\BookingService;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Bookings/BookingTestHelpers.php';

beforeEach(function () {
    $this->manager = User::factory()->create();
    $this->admin = User::factory()->admin()->create();
    $hall = Hall::factory()->create(['capacity' => 500, 'base_rent' => 50000]);
    // Hall rent only: total ৳50,000.
    $this->booking = app(BookingService::class)->create(bookingPayload($hall), $this->manager);
});

function paymentPayload(array $overrides = []): array
{
    return [
        'amount' => 20000,
        'method' => 'cash',
        'transaction_ref' => null,
        'paid_on' => now()->toDateString(),
        'note' => null,
        ...$overrides,
    ];
}

test('a manager records a payment and the due goes down', function () {
    expect($this->booking->total)->toBe(50000);

    $this->actingAs($this->manager)
        ->post(route('bookings.payments.store', $this->booking), paymentPayload())
        ->assertRedirect(route('bookings.show', $this->booking))
        ->assertSessionHasNoErrors();

    $payment = Payment::sole();
    expect($payment->received_by)->toBe($this->manager->id)
        ->and($payment->receipt_no)->toBe('MR-'.now()->format('Y').'-00001')
        ->and($this->booking->fresh()->dueAmount())->toBe(30000);

    $this->actingAs($this->manager)->post(route('bookings.payments.store', $this->booking), paymentPayload(['amount' => 5000]));
    expect(Payment::latest('id')->first()->receipt_no)->toBe('MR-'.now()->format('Y').'-00002')
        ->and($this->booking->fresh()->dueAmount())->toBe(25000);
});

test('the first advance can confirm a tentative booking', function () {
    $this->actingAs($this->manager)
        ->post(route('bookings.payments.store', $this->booking), paymentPayload(['confirm_booking' => true]))
        ->assertSessionHasNoErrors();

    expect($this->booking->fresh()->status)->toBe(BookingStatus::Confirmed);
});

test('managers cannot overpay; admins can only when they say so', function () {
    $this->actingAs($this->manager)
        ->post(route('bookings.payments.store', $this->booking), paymentPayload(['amount' => 50001]))
        ->assertSessionHasErrors('amount');

    $this->actingAs($this->manager)
        ->post(route('bookings.payments.store', $this->booking), paymentPayload(['amount' => 50001, 'allow_overpayment' => true]))
        ->assertSessionHasErrors('amount');

    $this->actingAs($this->admin)
        ->post(route('bookings.payments.store', $this->booking), paymentPayload(['amount' => 50001]))
        ->assertSessionHasErrors('amount');

    expect(Payment::count())->toBe(0);

    $this->actingAs($this->admin)
        ->post(route('bookings.payments.store', $this->booking), paymentPayload(['amount' => 50001, 'allow_overpayment' => true]))
        ->assertSessionHasNoErrors();

    expect($this->booking->fresh()->dueAmount())->toBe(0);
});

test('paying exactly the due is allowed', function () {
    $this->actingAs($this->manager)
        ->post(route('bookings.payments.store', $this->booking), paymentPayload(['amount' => 50000]))
        ->assertSessionHasNoErrors();
});

test('mobile, bank and cheque payments need a reference; dates cannot be in the future', function () {
    $this->actingAs($this->manager)
        ->post(route('bookings.payments.store', $this->booking), paymentPayload(['method' => 'bkash']))
        ->assertSessionHasErrors('transaction_ref');

    $this->actingAs($this->manager)
        ->post(route('bookings.payments.store', $this->booking), paymentPayload(['paid_on' => now()->addDay()->toDateString()]))
        ->assertSessionHasErrors('paid_on');
});

test('a cancelled booking takes no payments', function () {
    $this->booking->update(['status' => BookingStatus::Cancelled]);

    $this->actingAs($this->manager)
        ->post(route('bookings.payments.store', $this->booking), paymentPayload())
        ->assertSessionHasErrors('amount');
});

test('editing a payment is checked against the due without it', function () {
    $this->actingAs($this->manager)->post(route('bookings.payments.store', $this->booking), paymentPayload(['amount' => 40000]));
    $payment = Payment::sole();

    $this->actingAs($this->manager)
        ->put(route('payments.update', $payment), paymentPayload(['amount' => 50000]))
        ->assertSessionHasNoErrors();

    $this->actingAs($this->manager)
        ->put(route('payments.update', $payment), paymentPayload(['amount' => 50001]))
        ->assertSessionHasErrors('amount');

    expect($payment->fresh()->amount)->toBe(50000);
});

test('staff can only edit payments they took today; admins can edit any', function () {
    $this->actingAs($this->manager)->post(route('bookings.payments.store', $this->booking), paymentPayload());
    $payment = Payment::sole();
    $other = User::factory()->create();

    $this->actingAs($other)->put(route('payments.update', $payment), paymentPayload(['amount' => 1000]))->assertForbidden();

    $this->travel(1)->day();
    $this->actingAs($this->manager)->put(route('payments.update', $payment), paymentPayload(['amount' => 1000, 'paid_on' => $payment->paid_on->toDateString()]))->assertForbidden();
    $this->actingAs($this->admin)->put(route('payments.update', $payment), paymentPayload(['amount' => 1000, 'paid_on' => $payment->paid_on->toDateString()]))->assertSessionHasNoErrors();

    expect($payment->fresh()->amount)->toBe(1000);
});

test('only admins delete payments, and not the last one on a confirmed booking', function () {
    $this->actingAs($this->manager)->post(route('bookings.payments.store', $this->booking), paymentPayload(['confirm_booking' => true]));
    $payment = Payment::sole();

    $this->actingAs($this->manager)->delete(route('payments.destroy', $payment))->assertForbidden();
    $this->actingAs($this->admin)->delete(route('payments.destroy', $payment))->assertSessionHasErrors('payment');

    $this->actingAs($this->admin)->post(route('bookings.payments.store', $this->booking), paymentPayload(['amount' => 1000]));
    $this->actingAs($this->admin)->delete(route('payments.destroy', $payment))->assertSessionHasNoErrors();

    expect(Payment::count())->toBe(1);
});

test('the payments list shows money totals to admins only', function () {
    $this->actingAs($this->manager)->post(route('bookings.payments.store', $this->booking), paymentPayload());
    $this->actingAs($this->manager)->post(route('bookings.payments.store', $this->booking), paymentPayload(['amount' => 5000, 'method' => 'nagad', 'transaction_ref' => 'NG123']));

    $this->actingAs($this->manager)
        ->get(route('payments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('payments/index')
            ->has('payments.data', 2)
            ->where('summary', null));

    $this->actingAs($this->admin)
        ->get(route('payments.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.total', 25000)
            ->where('summary.count', 2));

    $this->actingAs($this->admin)
        ->get(route('payments.index', ['method' => 'nagad']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('payments.data', 1)
            ->where('summary.total', 5000));

    $this->actingAs($this->admin)
        ->get(route('payments.index', ['q' => 'NG123']))
        ->assertInertia(fn (Assert $page) => $page->has('payments.data', 1));
});

test('the money receipt is a PDF', function () {
    $this->actingAs($this->manager)->post(route('bookings.payments.store', $this->booking), paymentPayload());
    $payment = Payment::sole();

    $response = $this->actingAs($this->manager)->get(route('payments.receipt', $payment));

    $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($response->getContent(), 0, 5))->toBe('%PDF-');

    auth()->logout();
    $this->get(route('payments.receipt', $payment))->assertRedirect(route('login'));
});

test('the detail page offers payment actions by role', function () {
    $this->actingAs($this->manager)->post(route('bookings.payments.store', $this->booking), paymentPayload());

    $this->actingAs($this->manager)
        ->get(route('bookings.show', $this->booking))
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.add_payment', true)
            ->where('payments.0.can_edit', true)
            ->where('payments.0.can_delete', false));
});

test('an installment plan cannot exceed the booking total and shows overdue dates', function () {
    $this->actingAs($this->manager)
        ->put(route('bookings.installments.update', $this->booking), ['installments' => [
            ['due_date' => now()->addDays(5)->toDateString(), 'amount' => 30000],
            ['due_date' => now()->addDays(10)->toDateString(), 'amount' => 30000],
        ]])
        ->assertSessionHasErrors('installments');

    $this->actingAs($this->manager)
        ->put(route('bookings.installments.update', $this->booking), ['installments' => [
            ['due_date' => now()->addDays(10)->toDateString(), 'amount' => 30000],
            ['due_date' => now()->addDays(5)->toDateString(), 'amount' => 20000],
        ]])
        ->assertSessionHasNoErrors();

    expect($this->booking->installments()->pluck('amount')->all())->toBe([20000, 30000]);

    // Six days later the first installment has passed unpaid.
    $this->travel(6)->days();

    $this->actingAs($this->manager)
        ->get(route('bookings.show', $this->booking))
        ->assertInertia(fn (Assert $page) => $page
            ->where('installments.0.overdue', true)
            ->where('installments.1.overdue', false));

    $this->actingAs($this->manager)->post(route('bookings.payments.store', $this->booking), paymentPayload(['amount' => 20000]));

    $this->actingAs($this->manager)
        ->get(route('bookings.show', $this->booking))
        ->assertInertia(fn (Assert $page) => $page->where('installments.0.overdue', false));

    // An empty list clears the plan.
    $this->actingAs($this->manager)
        ->put(route('bookings.installments.update', $this->booking), ['installments' => []])
        ->assertSessionHasNoErrors();
    expect($this->booking->installments()->count())->toBe(0);
});
