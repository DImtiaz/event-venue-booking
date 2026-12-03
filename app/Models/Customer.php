<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $name
 * @property string $phone
 * @property string|null $alt_phone
 * @property string|null $address
 * @property string|null $nid
 * @property string|null $notes
 * @property int|null $bookings_count
 * @property string|null $bookings_max_event_date
 */
#[Fillable(['name', 'phone', 'alt_phone', 'address', 'nid', 'notes'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /** Bangladeshi mobile: 11 digits, 013–019 operator prefixes. */
    public const PHONE_REGEX = '/^01[3-9]\d{8}$/';

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
