<?php

namespace App\Models;

use App\Enums\AddonPriceType;
use App\Models\Concerns\LogsActivity;
use Database\Factories\AddonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $name
 * @property AddonPriceType $price_type
 * @property int $price
 * @property bool $is_active
 * @property-read BookingAddon $pivot loaded through a booking's add-ons
 */
#[Fillable(['name', 'price_type', 'price', 'is_active'])]
class Addon extends Model
{
    /** @use HasFactory<AddonFactory> */
    use HasFactory, LogsActivity;

    protected function casts(): array
    {
        return [
            'price_type' => AddonPriceType::class,
            'price' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Booking, $this, BookingAddon> */
    public function bookings(): BelongsToMany
    {
        return $this->belongsToMany(Booking::class, 'booking_addon')->using(BookingAddon::class)->withTimestamps();
    }

    /** @param Builder<Addon> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
