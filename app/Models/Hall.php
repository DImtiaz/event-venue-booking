<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Database\Factories\HallFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property int $capacity
 * @property string|null $description
 * @property list<string>|null $photos
 * @property int $base_rent
 * @property bool $is_active
 * @property int|null $upcoming_bookings_count
 */
#[Fillable(['name', 'slug', 'capacity', 'description', 'photos', 'base_rent', 'is_active'])]
class Hall extends Model
{
    /** @use HasFactory<HallFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    public const MAX_PHOTOS = 5;

    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'capacity' => 'integer',
            'base_rent' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @return HasMany<BookingSlot, $this> */
    public function slots(): HasMany
    {
        return $this->hasMany(BookingSlot::class);
    }

    /** @param Builder<Hall> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @return list<string> public URLs of the hall's photos */
    public function photoUrls(): array
    {
        $urls = [];
        foreach ($this->photos ?? [] as $path) {
            $urls[] = Storage::disk('public')->url($path);
        }

        return $urls;
    }
}
