<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Database\Factories\PackageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property list<string>|null $included_items
 * @property int $price_per_guest
 * @property int $min_guests
 * @property bool $is_active
 */
#[Fillable(['name', 'description', 'included_items', 'price_per_guest', 'min_guests', 'is_active'])]
class Package extends Model
{
    /** @use HasFactory<PackageFactory> */
    use HasFactory, LogsActivity;

    protected function casts(): array
    {
        return [
            'included_items' => 'array',
            'price_per_guest' => 'integer',
            'min_guests' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @param Builder<Package> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
