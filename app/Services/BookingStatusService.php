<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves a booking through its life cycle:
 * tentative → confirmed → completed, or tentative/confirmed → cancelled.
 */
class BookingStatusService
{
    public function __construct(
        private readonly SlotLocker $slots,
        private readonly SmsNotifier $sms,
    ) {}

    /** Confirmation needs an advance payment on record. */
    public function confirm(Booking $booking, User $by): void
    {
        $this->expect($booking, [BookingStatus::Tentative]);

        if (! $booking->payments()->exists()) {
            $this->fail(__('Record an advance payment before confirming.'));
        }

        $booking->update([
            'status' => BookingStatus::Confirmed,
            'confirmed_at' => now(),
            'tentative_expires_at' => null,
        ]);

        $this->log($booking, $by, 'confirmed', 'Confirmed booking :no');
        $this->sms->bookingConfirmed($booking);
    }

    /**
     * Ends a tentative hold whose time ran out: the booking is cancelled by
     * the system and its slots are freed for others.
     */
    public function expire(Booking $booking): void
    {
        $this->expect($booking, [BookingStatus::Tentative]);

        DB::transaction(function () use ($booking): void {
            $booking->update([
                'status' => BookingStatus::Cancelled,
                'cancelled_at' => now(),
                'cancel_reason' => 'Tentative hold expired without an advance.',
                'refund_amount' => 0,
                'tentative_expires_at' => null,
            ]);

            $this->slots->release($booking);
        });

        $this->log($booking, null, 'expired', 'Tentative hold on :no expired');
    }

    /** Only a confirmed booking whose event day has come can be completed. */
    public function complete(Booking $booking, User $by): void
    {
        $this->expect($booking, [BookingStatus::Confirmed]);

        if ($booking->event_date->isAfter(today())) {
            $this->fail(__('A booking can be completed only on or after its event date.'));
        }

        $booking->update([
            'status' => BookingStatus::Completed,
            'completed_at' => now(),
        ]);

        $this->log($booking, $by, 'completed', 'Completed booking :no');
    }

    /** Cancels the booking and frees its slots for others. */
    public function cancel(Booking $booking, User $by, string $reason, int $refund): void
    {
        $this->expect($booking, BookingStatus::active());

        if ($refund > $booking->paidAmount()) {
            throw ValidationException::withMessages([
                'refund_amount' => __('The refund cannot be more than the amount paid.'),
            ]);
        }

        DB::transaction(function () use ($booking, $reason, $refund): void {
            $booking->update([
                'status' => BookingStatus::Cancelled,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
                'refund_amount' => $refund,
                'tentative_expires_at' => null,
            ]);

            $this->slots->release($booking);
        });

        $this->log($booking, $by, 'cancelled', 'Cancelled booking :no', ['reason' => $reason, 'refund_amount' => $refund]);
    }

    /** Soft-deletes the booking (admin only); an active booking also frees its slots. */
    public function delete(Booking $booking, User $by): void
    {
        DB::transaction(function () use ($booking): void {
            $this->slots->release($booking);
            $booking->delete();
        });

        $this->log($booking, $by, 'deleted', 'Deleted booking :no');
    }

    /** @param list<BookingStatus> $allowed */
    private function expect(Booking $booking, array $allowed): void
    {
        if (! in_array($booking->status, $allowed, true)) {
            $this->fail(__('This action is not available for a :status booking.', [
                'status' => __(ucfirst($booking->status->value)),
            ]));
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['status' => $message]);
    }

    /** @param array<string, mixed> $properties */
    private function log(Booking $booking, ?User $by, string $action, string $description, array $properties = []): void
    {
        ActivityLogger::record($by, $action, $booking, str_replace(':no', (string) $booking->booking_no, $description), $properties);
    }
}
