<?php

use App\Enums\AddonPriceType;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\Package;
use App\Models\User;

beforeEach(fn () => $this->admin = User::factory()->admin()->create());

test('package included items are read one per line', function () {
    $this->actingAs($this->admin)->post(route('admin.packages.store'), [
        'name' => 'Wedding',
        'price_per_guest' => 1200,
        'min_guests' => 200,
        'included_items' => "Kacchi biryani\r\n\r\n  Borhani  \nFirni",
        'is_active' => '1',
    ])->assertRedirect(route('admin.packages.index'));

    expect(Package::sole()->included_items)->toBe(['Kacchi biryani', 'Borhani', 'Firni']);
});

test('admin updates a package', function () {
    $package = Package::factory()->create();

    $this->actingAs($this->admin)->put(route('admin.packages.update', $package), [
        'name' => 'Akika',
        'price_per_guest' => 700,
        'min_guests' => 80,
        'included_items' => 'Polao',
        'is_active' => '0',
    ])->assertRedirect();

    expect($package->fresh())
        ->name->toBe('Akika')
        ->price_per_guest->toBe(700)
        ->is_active->toBeFalse();
});

test('a package used by a booking cannot be deleted', function () {
    $package = Package::factory()->create();
    Booking::factory()->create(['package_id' => $package->id]);

    $this->actingAs($this->admin)->delete(route('admin.packages.destroy', $package));

    expect(Package::find($package->id))->not->toBeNull();
});

test('an unused package can be deleted', function () {
    $package = Package::factory()->create();

    $this->actingAs($this->admin)->delete(route('admin.packages.destroy', $package));

    expect(Package::find($package->id))->toBeNull();
});

test('admin creates a per-guest add-on', function () {
    $this->actingAs($this->admin)->post(route('admin.addons.store'), [
        'name' => 'Extra chairs',
        'price_type' => 'per_guest',
        'price' => 30,
        'is_active' => '1',
    ])->assertRedirect(route('admin.addons.index'));

    expect(Addon::sole()->price_type)->toBe(AddonPriceType::PerGuest);
});

test('add-on price type must be known', function () {
    $this->actingAs($this->admin)->post(route('admin.addons.store'), [
        'name' => 'Stage',
        'price_type' => 'hourly',
        'price' => 100,
    ])->assertSessionHasErrors('price_type');
});

test('an add-on used by a booking cannot be deleted', function () {
    $addon = Addon::factory()->create();
    $booking = Booking::factory()->create();
    $booking->addons()->attach($addon->id, ['quantity' => 1, 'price_type' => 'fixed', 'unit_price' => 100, 'line_total' => 100]);

    $this->actingAs($this->admin)->delete(route('admin.addons.destroy', $addon));

    expect(Addon::find($addon->id))->not->toBeNull();
});
