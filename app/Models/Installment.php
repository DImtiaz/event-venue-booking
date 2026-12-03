<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Planned payment on a booking's schedule. Whether it is met is derived from
 * cumulative payments against cumulative planned amounts.
 *
 * @property int $id
 * @property int $booking_id
 * @property Carbon $due_date
 * @property int $amount
 * @property string|null $note
 */
#[Fillable(['booking_id', 'due_date', 'amount', 'note'])]
class Installment extends Model
{
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'amount' => 'integer',
        ];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
