<?php

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->manager = User::factory()->create();
});

test('managers cannot manage users', function () {
    $this->actingAs($this->manager)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($this->manager)->post(route('admin.users.store'), [])->assertForbidden();
    $this->actingAs($this->manager)->put(route('admin.users.update', $this->manager), ['name' => 'x', 'email' => 'x@x.test', 'role' => 'admin'])->assertForbidden();

    expect($this->manager->fresh()->role)->toBe(Role::Manager);
});

test('an admin creates a manager who can sign in straight away', function () {
    $this->actingAs($this->admin)->post(route('admin.users.store'), [
        'name' => 'Nasrin Akter', 'email' => 'nasrin@demo.test', 'role' => 'manager', 'is_active' => true, 'password' => 'secret-pass-123',
    ])->assertRedirect(route('admin.users.index'))->assertSessionHasNoErrors();

    $user = User::where('email', 'nasrin@demo.test')->sole();
    expect($user->role)->toBe(Role::Manager)
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('secret-pass-123', $user->password))->toBeTrue()
        ->and(ActivityLog::where('action', 'created')->where('subject_id', $user->id)->exists())->toBeTrue();

    auth()->logout();
    $this->post(route('login.store'), ['email' => 'nasrin@demo.test', 'password' => 'secret-pass-123'])
        ->assertRedirect(route('dashboard'));
});

test('editing keeps the password unless a new one is given', function () {
    $old = $this->manager->password;

    $this->actingAs($this->admin)->put(route('admin.users.update', $this->manager), [
        'name' => 'Renamed', 'email' => $this->manager->email, 'role' => 'manager', 'is_active' => true, 'password' => '',
    ])->assertSessionHasNoErrors();

    expect($this->manager->fresh()->name)->toBe('Renamed')
        ->and($this->manager->fresh()->password)->toBe($old);
});

test('a deactivated manager is signed out and logged', function () {
    $this->actingAs($this->admin)->put(route('admin.users.update', $this->manager), [
        'name' => $this->manager->name, 'email' => $this->manager->email, 'role' => 'manager', 'is_active' => false,
    ])->assertSessionHasNoErrors();

    expect(ActivityLog::where('action', 'deactivated')->exists())->toBeTrue();

    $this->actingAs($this->manager->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
});

test('admins cannot demote or deactivate themselves', function () {
    $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), [
        'name' => $this->admin->name, 'email' => $this->admin->email, 'role' => 'manager', 'is_active' => false,
    ])->assertSessionHasErrors(['role', 'is_active']);

    expect($this->admin->fresh()->role)->toBe(Role::Admin)->and($this->admin->fresh()->is_active)->toBeTrue();
});

test('emails must be unique', function () {
    $this->actingAs($this->admin)->post(route('admin.users.store'), [
        'name' => 'Dup', 'email' => $this->manager->email, 'role' => 'manager', 'password' => 'secret-pass-123',
    ])->assertSessionHasErrors('email');
});
