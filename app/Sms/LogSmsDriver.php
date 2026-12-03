<?php

namespace App\Sms;

use App\Enums\SmsType;
use App\Models\Booking;
use App\Models\SmsLog;

/** Demo-safe driver: writes each message to sms_logs instead of sending it. */
class LogSmsDriver implements SmsDriver
{
    public function send(string $phone, string $message, SmsType $type, ?Booking $booking = null, string $locale = 'bn'): void
    {
        SmsLog::create([
            'phone' => $phone,
            'type' => $type,
            'locale' => $locale,
            'message' => $message,
            'booking_id' => $booking?->id,
            'driver' => 'log',
        ]);
    }
}
