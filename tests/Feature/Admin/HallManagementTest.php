<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Hall;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->admin = User::factory()->admin()->create();
});

test('admin creates a hall with photos', function () {
    $this->actingAs($this->admin)->post(route('admin.halls.store'), [
        'name' => 'Ground Floor Hall',
        'capacity' => 500,
        'base_rent' => 60000,
        'description' => 'Largest hall',
        'is_active' => '1',
        'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
    ])->assertRedirect(route('admin.halls.index'));

    $hall = Hall::sole();

    expect($hall->slug)->toBe('ground-floor-hall')
        ->and($hall->base_rent)->toBe(60000)
        ->and($hall->photos)->toHaveCount(2);

    foreach ($hall->photos as $path) {
        Storage::disk('public')->assertExists($path);
    }
});

test('updating a hall removes dropped photos and keeps the rest', function () {
    $hall = Hall::factory()->create([
        'photos' => [
            UploadedFile::fake()->image('keep.jpg')->store('halls', 'public'),
            $drop = UploadedFile::fake()->image('drop.jpg')->store('halls', 'public'),
        ],
    ]);
    $keep = $hall->photos[0];

    $this->actingAs($this->admin)->put(route('admin.halls.update', $hall), [
        'name' => $hall->name,
        'capacity' => 200,
        'base_rent' => 30000,
        'is_active' => '0',
        'keep_photos' => [$keep],
        'photos' => [UploadedFile::fake()->image('new.webp')],
    ])->assertRedirect();

    $hall->refresh();

    expect($hall->photos)->toHaveCount(2)
        ->and($hall->photos[0])->toBe($keep)
        ->and($hall->is_active)->toBeFalse();

    Storage::disk('public')->assertMissing($drop);
});

test('a hall cannot have more than five photos', function () {
    $this->actingAs($this->admin)->post(route('admin.halls.store'), [
        'name' => 'Rooftop',
        'capacity' => 150,
        'base_rent' => 25000,
        'photos' => array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg"), range(1, 6)),
    ])->assertSessionHasErrors('photos');

    expect(Hall::count())->toBe(0);
});

test('keep_photos only accepts the hall\'s own photos', function () {
    $hall = Hall::factory()->create(['photos' => []]);

    $this->actingAs($this->admin)->put(route('admin.halls.update', $hall), [
        'name' => $hall->name,
        'capacity' => 100,
        'base_rent' => 1000,
        'keep_photos' => ['../../.env'],
    ])->assertSessionHasErrors('keep_photos.0');
});

test('hall validation rejects bad input', function () {
    Hall::factory()->create(['name' => 'Rooftop']);

    $this->actingAs($this->admin)->post(route('admin.halls.store'), [
        'name' => 'Rooftop',
        'capacity' => 0,
        'base_rent' => -5,
    ])->assertSessionHasErrors(['name', 'capacity', 'base_rent']);
});

test('a hall with upcoming bookings cannot be deleted', function () {
    $hall = Hall::factory()->create();
    Booking::factory()->create(['hall_id' => $hall->id, 'event_date' => now()->addWeek()->toDateString()]);

    $this->actingAs($this->admin)->delete(route('admin.halls.destroy', $hall));

    expect($hall->fresh()->trashed())->toBeFalse();
});

test('a hall with only past or cancelled bookings is soft deleted', function () {
    $hall = Hall::factory()->create();
    Booking::factory()->create(['hall_id' => $hall->id, 'event_date' => now()->subWeek()->toDateString(), 'status' => BookingStatus::Completed]);
    Booking::factory()->cancelled()->create(['hall_id' => $hall->id, 'event_date' => now()->addWeek()->toDateString()]);

    $this->actingAs($this->admin)->delete(route('admin.halls.destroy', $hall))->assertRedirect(route('admin.halls.index'));

    expect($hall->fresh()->trashed())->toBeTrue();
});
