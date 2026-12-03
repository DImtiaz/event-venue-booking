<?php

namespace App\Enums;

/** What a booking or enquiry asks for: one shift or the full day. */
enum ShiftOption: string
{
    case Lunch = 'lunch';
    case Dinner = 'dinner';
    case FullDay = 'full_day';

    /** @return list<Shift> */
    public function shifts(): array
    {
        return match ($this) {
            self::Lunch => [Shift::Lunch],
            self::Dinner => [Shift::Dinner],
            self::FullDay => [Shift::Lunch, Shift::Dinner],
        };
    }

    public function shiftCount(): int
    {
        return count($this->shifts());
    }
}
