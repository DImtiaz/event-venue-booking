<?php

use App\Models\Addon;
use App\Models\Hall;
use App\Models\Package;
use App\Models\User;

dataset('admin pages', [
    'halls' => fn () => route('admin.halls.index'),
    'hall create' => fn () => route('admin.halls.create'),
    'hall edit' => fn () => route('admin.halls.edit', Hall::factory()->create()),
    'packages' => fn () => route('admin.packages.index'),
    'package edit' => fn () => route('admin.packages.edit', Package::factory()->create()),
    'addons' => fn () => route('admin.addons.index'),
    'addon edit' => fn () => route('admin.addons.edit', Addon::factory()->create()),
    'settings' => fn () => route('admin.venue-settings.edit'),
]);

test('managers are refused admin pages', function (string $url) {
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
})->with('admin pages');

test('guests are sent to login', function (string $url) {
    $this->get($url)->assertRedirect(route('login'));
})->with('admin pages');

test('admins can open admin pages', function (string $url) {
    $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
})->with('admin pages');

test('managers cannot change catalogue or settings', function () {
    $manager = User::factory()->create();
    $hall = Hall::factory()->create();

    $this->actingAs($manager)->post(route('admin.halls.store'), ['name' => 'X', 'capacity' => 10, 'base_rent' => 1])->assertForbidden();
    $this->actingAs($manager)->delete(route('admin.halls.destroy', $hall))->assertForbidden();
    $this->actingAs($manager)->put(route('admin.venue-settings.update'), [])->assertForbidden();

    expect($hall->fresh()->trashed())->toBeFalse();
});
