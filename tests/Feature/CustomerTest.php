<?php

use App\Models\Booking;
use App\Models\Customer;
use App\Models\User;

test('staff can list, search and view customers', function () {
    $user = User::factory()->create();
    $ayesha = Customer::factory()->create(['name' => 'Ayesha Rahman', 'phone' => '01911111111']);
    Customer::factory()->create(['name' => 'Tanvir Ahmed', 'phone' => '01822222222']);
    Booking::factory()->create(['customer_id' => $ayesha->id]);

    $this->actingAs($user)->get(route('customers.index', ['q' => '0191']))
        ->assertInertia(fn ($page) => $page->has('customers.data', 1)->where('customers.data.0.name', 'Ayesha Rahman'));

    $this->actingAs($user)->get(route('customers.show', $ayesha))
        ->assertInertia(fn ($page) => $page->component('customers/show')->has('bookings', 1)->where('canDelete', false));
});

test('staff can add and edit customers', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('customers.store'), ['name' => 'Rokeya Begum', 'phone' => '01555555555'])->assertRedirect();
    $customer = Customer::sole();

    $this->actingAs($user)->put(route('customers.update', $customer), ['name' => 'Rokeya Begum', 'phone' => '01555555555', 'address' => 'Pallabi'])
        ->assertRedirect(route('customers.show', $customer));

    expect($customer->fresh()->address)->toBe('Pallabi');
});

test('customer phone must be unique and valid', function () {
    $user = User::factory()->create();
    Customer::factory()->create(['phone' => '01555555555']);

    $this->actingAs($user)->post(route('customers.store'), ['name' => 'X', 'phone' => '01555555555'])->assertSessionHasErrors('phone');
    $this->actingAs($user)->post(route('customers.store'), ['name' => 'X', 'phone' => '+8801555555555'])->assertSessionHasErrors('phone');
});

test('only admins delete customers, and not while they have active bookings', function () {
    $customer = Customer::factory()->create();
    Booking::factory()->create(['customer_id' => $customer->id]);

    $this->actingAs(User::factory()->create())->delete(route('customers.destroy', $customer))->assertForbidden();

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->delete(route('customers.destroy', $customer));
    expect($customer->fresh()->trashed())->toBeFalse();

    $free = Customer::factory()->create();
    $this->actingAs($admin)->delete(route('customers.destroy', $free))->assertRedirect(route('customers.index'));
    expect($free->fresh()->trashed())->toBeTrue();
});

test('phone lookup returns the matching customer for auto-fill', function () {
    $user = User::factory()->create();
    Customer::factory()->create(['phone' => '01711112222', 'name' => 'Habibur Rahman']);

    $this->actingAs($user)->getJson(route('customers.lookup', ['phone' => '01711112222']))
        ->assertJsonPath('customer.name', 'Habibur Rahman');

    $this->actingAs($user)->getJson(route('customers.lookup', ['phone' => '01799999999']))
        ->assertJsonPath('customer', null);

    auth()->logout();

    $this->getJson(route('customers.lookup', ['phone' => '01711112222']))->assertUnauthorized();
});
