<?php

namespace App\Services;

use App\Enums\SmsType;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\SmsLog;
use App\Sms\SmsDriver;

/**
 * Writes the customer text messages. Templates live in lang/*.json, so a
 * message is Bangla when SMS_LOCALE=bn and falls back to the English key
 * if a translation is missing.
 */
class SmsNotifier
{
    public function __construct(private readonly SmsDriver $driver) {}

    public function bookingConfirmed(Booking $booking): void
    {
        $this->send($booking, SmsType::BookingConfirmed,
            'Dear :name, your booking :no at :venue on :date (:shift) is confirmed. Due: Tk :due.', [
                'due' => $this->money($booking->dueAmount()),
            ]);
    }

    public function paymentReceived(Payment $payment): void
    {
        $booking = $payment->booking;

        $this->send($booking, SmsType::PaymentReceived,
            'Received Tk :amount for booking :no (receipt :receipt). Remaining due: Tk :due. - :venue', [
                'amount' => $this->money($payment->amount),
                'receipt' => $payment->receipt_no,
                'due' => $this->money($booking->dueAmount()),
            ]);
    }

    public function dueReminder(Booking $booking): void
    {
        $this->send($booking, SmsType::DueReminder,
            'Reminder: your event at :venue is on :date (:shift). Please pay the due Tk :due before the event. Booking :no.', [
                'due' => $this->money($booking->dueAmount()),
            ]);
    }

    public function tentativeExpiring(Booking $booking): void
    {
        $this->send($booking, SmsType::TentativeExpiring,
            'Your hold on :date (:shift) at :venue ends on :expires. Pay an advance to confirm booking :no.', [
                'expires' => $this->digits($booking->tentative_expires_at?->format('d/m/Y h:i A') ?? ''),
            ]);
    }

    /** Whether this message was already sent for the booking (scheduled jobs send once). */
    public function alreadySent(Booking $booking, SmsType $type): bool
    {
        return SmsLog::query()->where('booking_id', $booking->id)->where('type', $type)->exists();
    }

    /** @param array<string, string> $replace */
    private function send(Booking $booking, SmsType $type, string $template, array $replace): void
    {
        $locale = (string) config('app.sms_locale', 'bn');
        $booking->loadMissing('customer');

        $message = __($template, [
            'name' => $booking->customer->name,
            'no' => (string) $booking->booking_no,
            'venue' => (string) Setting::get($locale === 'bn' ? 'venue_name_bn' : 'venue_name') ?: (string) Setting::get('venue_name'),
            'date' => $this->digits($booking->event_date->format('d/m/Y')),
            'shift' => __($booking->shift->label(), [], $locale),
            ...$replace,
        ], $locale);

        $this->driver->send($booking->customer->phone, $message, $type, $booking, $locale);
    }

    private function money(int $amount): string
    {
        return $this->digits(number_format($amount));
    }

    /** Bangla messages use Bangla digits for amounts and dates. */
    private function digits(string $value): string
    {
        return config('app.sms_locale', 'bn') === 'bn'
            ? strtr($value, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯'])
            : $value;
    }
}
