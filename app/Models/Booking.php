<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\EventType;
use App\Enums\ShiftOption;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $booking_no
 * @property int $customer_id
 * @property int $hall_id
 * @property int|null $package_id
 * @property Carbon $event_date
 * @property ShiftOption $shift
 * @property EventType $event_type
 * @property int $guest_count
 * @property int $subtotal
 * @property string $vat_percent
 * @property int $vat_amount
 * @property int $discount
 * @property int $total
 * @property array<string, mixed>|null $price_breakdown
 * @property BookingStatus $status
 * @property Carbon|null $tentative_expires_at
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $cancelled_at
 * @property string|null $cancel_reason
 * @property int|null $refund_amount
 * @property string|null $notes
 * @property int|null $created_by
 * @property int|null $payments_sum_amount
 */
#[Fillable([
    'booking_no', 'customer_id', 'hall_id', 'package_id', 'event_date', 'shift', 'event_type',
    'guest_count', 'subtotal', 'vat_percent', 'vat_amount', 'discount', 'total', 'price_breakdown',
    'status', 'tentative_expires_at', 'confirmed_at', 'completed_at', 'cancelled_at',
    'cancel_reason', 'refund_amount', 'notes', 'created_by',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'shift' => ShiftOption::class,
            'event_type' => EventType::class,
            'status' => BookingStatus::class,
            'guest_count' => 'integer',
            'subtotal' => 'integer',
            'vat_percent' => 'decimal:2',
            'vat_amount' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
            'refund_amount' => 'integer',
            'price_breakdown' => 'array',
            'tentative_expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Booking numbers come from the row id (HB-2026-0042), so two bookings
     * saved at the same moment can never be given the same number.
     */
    protected static function booted(): void
    {
        static::created(function (Booking $booking): void {
            if ($booking->booking_no === null) {
                $booking->booking_no = self::formatNumber($booking->id, (int) ($booking->created_at ?? now())->format('Y'));
                $booking->saveQuietly();
            }
        });
    }

    public static function formatNumber(int $id, int $year): string
    {
        return sprintf('HB-%d-%04d', $year, $id);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /** @return BelongsTo<Hall, $this> */
    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class)->withTrashed();
    }

    /** @return BelongsTo<Package, $this> */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsToMany<Addon, $this, BookingAddon> */
    public function addons(): BelongsToMany
    {
        return $this->belongsToMany(Addon::class, 'booking_addon')
            ->using(BookingAddon::class)
            ->withPivot(['quantity', 'price_type', 'unit_price', 'line_total'])
            ->withTimestamps();
    }

    /** @return HasMany<BookingSlot, $this> */
    public function slots(): HasMany
    {
        return $this->hasMany(BookingSlot::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<Installment, $this> */
    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class)->orderBy('due_date');
    }

    public function paidAmount(): int
    {
        return (int) ($this->payments_sum_amount ?? $this->payments()->sum('amount'));
    }

    public function dueAmount(): int
    {
        return max(0, $this->total - $this->paidAmount());
    }

    /** @param Builder<Booking> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', BookingStatus::active());
    }
}
