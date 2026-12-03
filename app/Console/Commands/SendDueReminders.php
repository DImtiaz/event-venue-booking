<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Enums\SmsType;
use App\Models\Booking;
use App\Services\SmsNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bookings:due-reminders {--days=3 : Remind this many days before the event}')]
#[Description('Text customers who still owe money a few days before their event')]
class SendDueReminders extends Command
{
    public function handle(SmsNotifier $sms): int
    {
        $date = today()->addDays((int) $this->option('days'))->toDateString();
        $sent = 0;

        Booking::query()
            ->where('status', BookingStatus::Confirmed)
            ->whereDate('event_date', $date)
            ->withSum('payments', 'amount')
            ->with('customer')
            ->each(function (Booking $booking) use ($sms, &$sent): void {
                if ($booking->dueAmount() > 0 && ! $sms->alreadySent($booking, SmsType::DueReminder)) {
                    $sms->dueReminder($booking);
                    $sent++;
                }
            });

        $this->info("Sent {$sent} due reminder(s) for {$date}.");

        return self::SUCCESS;
    }
}
