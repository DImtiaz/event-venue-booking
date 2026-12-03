<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Tentative = 'tentative';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /** Active bookings hold their hall slots. */
    public function holdsSlot(): bool
    {
        return in_array($this, [self::Tentative, self::Confirmed], true);
    }

    /** @return list<self> */
    public static function active(): array
    {
        return [self::Tentative, self::Confirmed];
    }
}
