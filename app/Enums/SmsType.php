<?php

namespace App\Enums;

enum SmsType: string
{
    case BookingConfirmed = 'booking_confirmed';
    case PaymentReceived = 'payment_received';
    case DueReminder = 'due_reminder';
    case TentativeExpiring = 'tentative_expiring';
}
