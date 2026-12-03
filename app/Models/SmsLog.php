<?php

namespace App\Models;

use App\Enums\SmsType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $phone
 * @property SmsType $type
 * @property string $locale
 * @property string $message
 * @property int|null $booking_id
 * @property string $driver
 */
#[Fillable(['phone', 'type', 'locale', 'message', 'booking_id', 'driver'])]
class SmsLog extends Model
{
    protected function casts(): array
    {
        return ['type' => SmsType::class];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class)->withTrashed();
    }
}
