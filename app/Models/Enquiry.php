<?php

namespace App\Models;

use App\Enums\EnquiryStatus;
use App\Enums\EventType;
use App\Enums\ShiftOption;
use Database\Factories\EnquiryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $phone
 * @property Carbon $event_date
 * @property ShiftOption $shift
 * @property int|null $hall_id
 * @property int $guest_count
 * @property EventType $event_type
 * @property string|null $message
 * @property EnquiryStatus $status
 * @property int|null $booking_id
 */
#[Fillable(['name', 'phone', 'event_date', 'shift', 'hall_id', 'guest_count', 'event_type', 'message', 'status', 'booking_id'])]
class Enquiry extends Model
{
    /** @use HasFactory<EnquiryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'shift' => ShiftOption::class,
            'event_type' => EventType::class,
            'status' => EnquiryStatus::class,
            'guest_count' => 'integer',
        ];
    }

    /** @return BelongsTo<Hall, $this> */
    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class)->withTrashed();
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
