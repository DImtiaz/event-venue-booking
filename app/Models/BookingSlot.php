<?php

namespace App\Models;

use App\Enums\Shift;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $booking_id
 * @property int $hall_id
 * @property Carbon $date
 * @property Shift $shift
 * @property int|null $active_key
 */
#[Fillable(['booking_id', 'hall_id', 'date', 'shift', 'active_key'])]
class BookingSlot extends Model
{
    /** Value of active_key while the slot is held. */
    public const ACTIVE = 1;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'shift' => Shift::class,
            'active_key' => 'integer',
        ];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<Hall, $this> */
    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class);
    }
}
