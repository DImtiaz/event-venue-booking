<?php

namespace App\Models;

use App\Enums\AddonPriceType;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Add-on line on a booking, with the price snapshotted at booking time.
 *
 * @property int $quantity
 * @property AddonPriceType $price_type
 * @property int $unit_price
 * @property int $line_total
 */
class BookingAddon extends Pivot
{
    protected $table = 'booking_addon';

    public $incrementing = true;

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'price_type' => AddonPriceType::class,
            'unit_price' => 'integer',
            'line_total' => 'integer',
        ];
    }
}
