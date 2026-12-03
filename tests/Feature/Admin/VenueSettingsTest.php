<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->admin = User::factory()->admin()->create();
});

function validSettings(array $overrides = []): array
{
    return [
        'venue_name' => 'Event venue booking',
        'venue_name_bn' => 'ইভেন্ট ভেন্যু বুকিং',
        'address' => 'Mirpur, Dhaka',
        'phone' => '01711000000',
        'vat_percent' => '7.5',
        'lunch_start' => '11:00',
        'lunch_end' => '16:00',
        'dinner_start' => '18:00',
        'dinner_end' => '23:00',
        'tentative_hold_days' => '5',
        'receipt_footer' => 'Thank you',
        ...$overrides,
    ];
}

test('admin saves venue settings with a logo', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.venue-settings.update'), validSettings(['logo' => UploadedFile::fake()->image('logo.png')]))
        ->assertRedirect(route('admin.venue-settings.edit'));

    expect(Setting::get('vat_percent'))->toBe(7.5)
        ->and(Setting::get('tentative_hold_days'))->toBe(5);

    Storage::disk('public')->assertExists(Setting::get('logo_path'));
});

test('removing the logo deletes the file', function () {
    $path = UploadedFile::fake()->image('logo.png')->store('branding', 'public');
    Setting::put('logo_path', $path);

    $this->actingAs($this->admin)->put(route('admin.venue-settings.update'), validSettings(['remove_logo' => '1']));

    expect(Setting::get('logo_path'))->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

test('shift times must run in order', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.venue-settings.update'), validSettings(['lunch_end' => '19:00']))
        ->assertSessionHasErrors('dinner_start');
});

test('phone must be a Bangladeshi mobile number', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.venue-settings.update'), validSettings(['phone' => '0171100']))
        ->assertSessionHasErrors('phone');
});

test('the venue name is shared with every page', function () {
    Setting::put('venue_name', 'Kodom Community Centre');

    $this->get(route('home'))->assertInertia(fn ($page) => $page->where('name', 'Kodom Community Centre'));
});
