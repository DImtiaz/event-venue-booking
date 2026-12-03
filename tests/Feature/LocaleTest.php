<?php

use App\Models\User;

test('guests can switch language via session', function () {
    $this->post(route('locale.update'), ['locale' => 'bn'])->assertRedirect();

    $this->get(route('home'))
        ->assertInertia(fn ($page) => $page
            ->where('locale', 'bn')
            ->where('translations.Dashboard', 'ড্যাশবোর্ড'));
});

test('signed in users have their language saved to the profile', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('locale.update'), ['locale' => 'bn']);

    expect($user->fresh()->locale)->toBe('bn');

    $this->actingAs($user->fresh())
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('locale', 'bn'));
});

test('unsupported locales are rejected', function () {
    $this->post(route('locale.update'), ['locale' => 'fr'])
        ->assertSessionHasErrors('locale');
});
