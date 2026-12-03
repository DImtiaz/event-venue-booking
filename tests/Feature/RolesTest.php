<?php

use App\Models\User;

test('admin passes the admin and revenue gates', function () {
    $admin = User::factory()->admin()->create();

    expect($admin->can('admin'))->toBeTrue()
        ->and($admin->can('view-revenue'))->toBeTrue();
});

test('manager fails the admin and revenue gates', function () {
    $manager = User::factory()->create();

    expect($manager->can('admin'))->toBeFalse()
        ->and($manager->can('view-revenue'))->toBeFalse();
});

test('role flags are shared with inertia pages', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('auth.can.admin', false)
            ->where('auth.can.viewRevenue', false)
            ->where('auth.user.role', 'manager'));

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('auth.can.admin', true));
});

test('deactivated users are signed out', function () {
    $user = User::factory()->inactive()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('public registration is disabled', function () {
    $this->get('/register')->assertNotFound();
});
