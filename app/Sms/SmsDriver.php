<?php

namespace App\Sms;

use App\Enums\SmsType;
use App\Models\Booking;

/**
 * Sends one text message. The demo uses LogSmsDriver; a real gateway
 * (SSL Wireless, BulkSMSBD, …) would be another implementation bound in
 * AppServiceProvider, with nothing else changing.
 */
interface SmsDriver
{
    public function send(string $phone, string $message, SmsType $type, ?Booking $booking = null, string $locale = 'bn'): void;
}
