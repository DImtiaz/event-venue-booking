<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records payments against bookings. Payments may not take a booking past its
 * total unless an admin says so.
 *
 * @phpstan-type PaymentInput array{amount: int, method: string, transaction_ref?: string|null, paid_on: string, note?: string|null, allow_overpayment?: bool}
 */
class PaymentService
{
    public function __construct(private readonly SmsNotifier $sms) {}

    /** @param PaymentInput $data */
    public function record(Booking $booking, array $data, User $by): Payment
    {
        if ($booking->status === BookingStatus::Cancelled) {
            throw ValidationException::withMessages(['amount' => __('Payments cannot be added to a cancelled booking.')]);
        }

        $this->guardOverpayment($booking, $data, $by, null);

        // Two receipts issued at the same moment may pick the same number; the unique index catches it.
        for ($attempt = 1; ; $attempt++) {
            try {
                $payment = DB::transaction(fn (): Payment => $booking->payments()->create([
                    ...$this->fields($data),
                    'receipt_no' => Payment::nextReceiptNumber((int) substr($data['paid_on'], 0, 4)),
                    'received_by' => $by->id,
                ]));
                break;
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 3) {
                    throw $e;
                }
            }
        }

        $this->log($payment, $by, 'payment', "Recorded payment {$payment->receipt_no} on {$booking->booking_no}");
        $this->sms->paymentReceived($payment);

        return $payment;
    }

    /** @param PaymentInput $data */
    public function update(Payment $payment, array $data, User $by): Payment
    {
        $this->guardOverpayment($payment->booking, $data, $by, $payment);

        $payment->update($this->fields($data));
        $this->log($payment, $by, 'payment_updated', "Edited payment {$payment->receipt_no}");

        return $payment;
    }

    public function delete(Payment $payment, User $by): void
    {
        $booking = $payment->booking;

        if ($booking->status === BookingStatus::Confirmed && $booking->payments()->count() === 1) {
            throw ValidationException::withMessages([
                'payment' => __('This is the only payment on a confirmed booking. Cancel the booking instead.'),
            ]);
        }

        $payment->delete();
        $this->log($payment, $by, 'payment_deleted', "Deleted payment {$payment->receipt_no} on {$booking->booking_no}");
    }

    /** Sum of payments up to and including this one, for the receipt's "paid to date". */
    public function paidUpTo(Payment $payment): int
    {
        return (int) $payment->booking->payments()
            ->where(fn ($q) => $q->whereDate('paid_on', '<', $payment->paid_on)
                ->orWhere(fn ($w) => $w->whereDate('paid_on', $payment->paid_on)->where('id', '<=', $payment->id)))
            ->sum('amount');
    }

    /** @param PaymentInput $data */
    private function guardOverpayment(Booking $booking, array $data, User $by, ?Payment $existing): void
    {
        $paidElsewhere = (int) $booking->payments()
            ->when($existing, fn ($q, Payment $p) => $q->whereKeyNot($p->id))
            ->sum('amount');
        $room = max(0, $booking->total - $paidElsewhere);

        if ($data['amount'] <= $room) {
            return;
        }

        if (! $by->isAdmin()) {
            throw ValidationException::withMessages([
                'amount' => __('This is more than the :due due. Ask an admin to record an overpayment.', ['due' => '৳'.number_format($room)]),
            ]);
        }

        if (! ($data['allow_overpayment'] ?? false)) {
            throw ValidationException::withMessages([
                'amount' => __('This is more than the :due due. Tick "Allow overpayment" to record it anyway.', ['due' => '৳'.number_format($room)]),
            ]);
        }
    }

    /**
     * @param  PaymentInput  $data
     * @return array<string, mixed>
     */
    private function fields(array $data): array
    {
        return [
            'amount' => $data['amount'],
            'method' => $data['method'],
            'transaction_ref' => $data['transaction_ref'] ?? null,
            'paid_on' => $data['paid_on'],
            'note' => $data['note'] ?? null,
        ];
    }

    private function log(Payment $payment, User $by, string $action, string $description): void
    {
        ActivityLog::create([
            'user_id' => $by->id,
            'action' => $action,
            'subject_type' => $payment->booking->getMorphClass(),
            'subject_id' => $payment->booking_id,
            'description' => $description,
            'properties' => ['receipt_no' => $payment->receipt_no, 'amount' => $payment->amount],
        ]);
    }
}
