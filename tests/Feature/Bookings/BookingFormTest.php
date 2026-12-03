<?php

use App\Enums\AddonPriceType;
use App\Enums\BookingStatus;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Hall;
use App\Models\Setting;
use App\Models\User;

require_once __DIR__.'/BookingTestHelpers.php';

beforeEach(function () {
    $this->manager = User::factory()->create();
    $this->hall = Hall::factory()->create(['capacity' => 300, 'base_rent' => 40000]);
});

test('staff can open the booking pages', function () {
    $this->actingAs($this->manager)->get(route('bookings.index'))->assertOk();
    $this->actingAs($this->manager)->get(route('bookings.create', ['hall_id' => $this->hall->id, 'event_date' => '2027-01-10', 'shift' => 'lunch']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('bookings/form')->where('prefill.shift', 'lunch'));
});

test('a new booking is tentative with a hold expiry and a price snapshot', function () {
    Setting::put('tentative_hold_days', 5);
    Setting::put('vat_percent', 5);
    $package = makePackage(['price_per_guest' => 1000]);
    $stage = Addon::factory()->create(['price' => 15000, 'price_type' => AddonPriceType::Fixed]);
    $chairs = Addon::factory()->perGuest(30)->create();

    $this->actingAs($this->manager)->post(route('bookings.store'), bookingPayload($this->hall, [
        'package_id' => $package->id,
        'guest_count' => 200,
        'addons' => [['id' => $stage->id, 'quantity' => 2], ['id' => $chairs->id]],
        'discount' => 5000,
        'notes' => 'Bride side seated left',
    ]))->assertRedirect(route('bookings.show', Booking::first()))->assertSessionHasNoErrors();

    $booking = Booking::with('addons')->sole();

    // 40,000 hall + 200,000 package + 30,000 stage + 6,000 chairs = 276,000; VAT 13,800; minus 5,000
    expect($booking->status)->toBe(BookingStatus::Tentative)
        ->and($booking->tentative_expires_at->toDateString())->toBe(now()->addDays(5)->toDateString())
        ->and($booking->subtotal)->toBe(276000)
        ->and($booking->vat_amount)->toBe(13800)
        ->and($booking->total)->toBe(284800)
        ->and($booking->created_by)->toBe($this->manager->id)
        ->and($booking->booking_no)->toStartWith('HB-')
        ->and($booking->addons)->toHaveCount(2)
        ->and($booking->price_breakdown['package']['price_per_guest'])->toBe(1000);
});

test('an existing customer is matched by phone and updated', function () {
    $customer = Customer::factory()->create(['phone' => '01712345678', 'name' => 'Old Name', 'address' => 'Mirpur 10']);

    $this->actingAs($this->manager)->post(route('bookings.store'), bookingPayload($this->hall, [
        'customer' => ['phone' => '01712345678', 'name' => 'Kamrul Hossain'],
    ]));

    expect(Customer::count())->toBe(1)
        ->and($customer->fresh()->name)->toBe('Kamrul Hossain')
        ->and($customer->fresh()->address)->toBe('Mirpur 10')
        ->and(Booking::sole()->customer_id)->toBe($customer->id);
});

test('later price changes do not change an existing booking when edited', function () {
    $package = makePackage(['price_per_guest' => 1000]);
    $addon = Addon::factory()->create(['price' => 10000]);

    $this->actingAs($this->manager)->post(route('bookings.store'), bookingPayload($this->hall, [
        'package_id' => $package->id,
        'addons' => [['id' => $addon->id]],
    ]));
    $booking = Booking::sole();
    expect($booking->total)->toBe(40000 + 100000 + 10000);

    $this->hall->update(['base_rent' => 99000]);
    $package->update(['price_per_guest' => 5000]);
    $addon->update(['price' => 50000]);

    $this->actingAs($this->manager)->put(route('bookings.update', $booking), bookingPayload($this->hall, [
        'package_id' => $package->id,
        'guest_count' => 120,
        'addons' => [['id' => $addon->id]],
    ]))->assertSessionHasNoErrors();

    expect($booking->fresh()->total)->toBe(40000 + 120000 + 10000);
});

test('booking validation catches bad input', function (array $overrides, string $field) {
    makePackage(['min_guests' => 200]);

    $this->actingAs($this->manager)
        ->post(route('bookings.store'), bookingPayload($this->hall, $overrides))
        ->assertSessionHasErrors($field);
})->with([
    'bad phone' => [['customer' => ['phone' => '0171234']], 'customer.phone'],
    'non BD prefix' => [['customer' => ['phone' => '01212345678']], 'customer.phone'],
    'missing name' => [['customer' => ['name' => '']], 'customer.name'],
    'past date' => [['event_date' => '2020-01-01'], 'event_date'],
    'unknown shift' => [['shift' => 'breakfast'], 'shift'],
    'over capacity' => [['guest_count' => 301], 'guest_count'],
    'bad NID' => [['customer' => ['nid' => '123']], 'customer.nid'],
]);

test('guest count must meet the package minimum', function () {
    $package = makePackage(['min_guests' => 200]);

    $this->actingAs($this->manager)
        ->post(route('bookings.store'), bookingPayload($this->hall, ['package_id' => $package->id, 'guest_count' => 150]))
        ->assertSessionHasErrors('guest_count');
});

test('inactive halls, packages and add-ons cannot be chosen for new bookings', function () {
    $inactiveHall = Hall::factory()->inactive()->create();
    $package = makePackage(['is_active' => false]);
    $addon = Addon::factory()->create(['is_active' => false]);

    $this->actingAs($this->manager)
        ->post(route('bookings.store'), bookingPayload($inactiveHall, ['package_id' => $package->id, 'addons' => [['id' => $addon->id]]]))
        ->assertSessionHasErrors(['hall_id', 'package_id', 'addons.0.id']);
});

test('cancelled and completed bookings cannot be edited', function () {
    $booking = Booking::factory()->cancelled()->create(['hall_id' => $this->hall->id]);

    $this->actingAs($this->manager)->get(route('bookings.edit', $booking))->assertRedirect(route('bookings.show', $booking));
    $this->actingAs($this->manager)->put(route('bookings.update', $booking), bookingPayload($this->hall))->assertForbidden();
});

test('the quote endpoint prices a booking and reports availability', function () {
    $this->actingAs($this->manager)->post(route('bookings.store'), bookingPayload($this->hall, ['shift' => 'lunch']));
    $date = now()->addMonth()->toDateString();

    $this->actingAs($this->manager)
        ->getJson(route('bookings.quote', ['hall_id' => $this->hall->id, 'shift' => 'full_day', 'guest_count' => 100, 'event_date' => $date]))
        ->assertOk()
        ->assertJsonPath('breakdown.hall.amount', 80000)
        ->assertJsonPath('breakdown.total', 80000)
        ->assertJsonPath('availability.lunch', false)
        ->assertJsonPath('availability.dinner', true);
});

test('booking list searches by booking number, phone and name and filters by status', function () {
    $this->actingAs($this->manager)->post(route('bookings.store'), bookingPayload($this->hall, ['customer' => ['phone' => '01911111111', 'name' => 'Ayesha Rahman']]));
    $this->actingAs($this->manager)->post(route('bookings.store'), bookingPayload($this->hall, ['shift' => 'lunch', 'customer' => ['phone' => '01822222222', 'name' => 'Tanvir Ahmed']]));
    $ayesha = Booking::whereHas('customer', fn ($q) => $q->where('name', 'Ayesha Rahman'))->sole();

    foreach (['01911111111', 'Ayesha', $ayesha->booking_no] as $q) {
        $this->actingAs($this->manager)->get(route('bookings.index', ['q' => $q]))
            ->assertInertia(fn ($page) => $page->has('bookings.data', 1)->where('bookings.data.0.id', $ayesha->id));
    }

    $this->actingAs($this->manager)->get(route('bookings.index', ['status' => 'confirmed']))
        ->assertInertia(fn ($page) => $page->has('bookings.data', 0));
});

test('booking list never carries a revenue total', function () {
    Booking::factory()->count(3)->create(['hall_id' => $this->hall->id]);

    $this->actingAs($this->manager)->get(route('bookings.index'))
        ->assertInertia(fn ($page) => $page->missing('totals')->missing('revenue'));
});
