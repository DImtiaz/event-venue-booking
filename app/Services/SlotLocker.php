<?php

namespace App\Services;

use App\Enums\Shift;
use App\Enums\ShiftOption;
use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\BookingSlot;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;

/**
 * Holds and releases hall/date/shift slots.
 *
 * The unique index on booking_slots (hall_id, date, shift, active_key) is the
 * real guard: two requests can both pass takenShifts(), but only one insert
 * survives. The loser gets SlotUnavailableException. Callers run this inside
 * a transaction so a failed hold rolls back the whole booking write.
 */
class SlotLocker
{
    /** @return list<Shift> shifts of $option already held by other active bookings */
    public function takenShifts(int $hallId, Carbon|string $date, ShiftOption $option, ?int $ignoreBookingId = null): array
    {
        $taken = BookingSlot::query()
            ->where('hall_id', $hallId)
            ->whereDate('date', $date)
            ->whereNotNull('active_key')
            ->whereIn('shift', array_map(fn (Shift $s) => $s->value, $option->shifts()))
            ->when($ignoreBookingId, fn ($q) => $q->where('booking_id', '!=', $ignoreBookingId))
            ->pluck('shift')
            ->all();

        /** @var list<Shift> $taken */
        return $taken;
    }

    /**
     * Which shifts of a hall are held on a date.
     *
     * @return array<string, bool> e.g. ['lunch' => true, 'dinner' => false]
     */
    public function dayAvailability(int $hallId, Carbon|string $date, ?int $ignoreBookingId = null): array
    {
        $taken = $this->takenShifts($hallId, $date, ShiftOption::FullDay, $ignoreBookingId);

        $result = [];
        foreach (Shift::cases() as $shift) {
            $result[$shift->value] = ! in_array($shift, $taken, true);
        }

        return $result;
    }

    /** Replace whatever the booking holds with its current hall/date/shifts. */
    public function hold(Booking $booking): void
    {
        // Only an existing booking can hold slots. Skipping the delete for new rows
        // also avoids InnoDB gap locks that would make concurrent inserts deadlock.
        if (! $booking->wasRecentlyCreated) {
            $booking->slots()->delete();
        }

        $shifts = $booking->shift->shifts();
        $taken = $this->takenShifts($booking->hall_id, $booking->event_date, $booking->shift, $booking->id);

        if ($taken !== []) {
            throw new SlotUnavailableException($taken);
        }

        try {
            foreach ($shifts as $shift) {
                BookingSlot::create([
                    'booking_id' => $booking->id,
                    'hall_id' => $booking->hall_id,
                    'date' => $booking->event_date->toDateString(),
                    'shift' => $shift,
                    'active_key' => BookingSlot::ACTIVE,
                ]);
            }
        } catch (UniqueConstraintViolationException) {
            // Lost a race with another request between the check and the insert.
            throw new SlotUnavailableException($shifts);
        }
    }

    /** Free the booking's slots (kept as history with active_key NULL). */
    public function release(Booking $booking): void
    {
        $booking->slots()->whereNotNull('active_key')->update(['active_key' => null]);
    }
}
