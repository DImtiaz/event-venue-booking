<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Enums\SmsType;
use App\Models\Booking;
use App\Services\BookingStatusService;
use App\Services\SmsNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bookings:expire-holds')]
#[Description('Release tentative holds whose time ran out, and warn customers whose hold ends within a day')]
class ExpireTentativeHolds extends Command
{
    public function handle(BookingStatusService $status, SmsNotifier $sms): int
    {
        $expired = 0;
        Booking::query()
            ->where('status', BookingStatus::Tentative)
            ->whereNotNull('tentative_expires_at')
            ->where('tentative_expires_at', '<=', now())
            ->each(function (Booking $booking) use ($status, &$expired): void {
                $status->expire($booking);
                $expired++;
            });

        $warned = 0;
        Booking::query()
            ->where('status', BookingStatus::Tentative)
            ->whereBetween('tentative_expires_at', [now(), now()->addDay()])
            ->with('customer')
            ->each(function (Booking $booking) use ($sms, &$warned): void {
                if (! $sms->alreadySent($booking, SmsType::TentativeExpiring)) {
                    $sms->tentativeExpiring($booking);
                    $warned++;
                }
            });

        $this->info("Expired {$expired} hold(s); warned {$warned} customer(s).");

        return self::SUCCESS;
    }
}
