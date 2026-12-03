<?php

namespace App\Enums;

enum EventType: string
{
    case Wedding = 'wedding';
    case GayeHolud = 'gaye_holud';
    case Reception = 'reception';
    case Akika = 'akika';
    case Birthday = 'birthday';
    case Corporate = 'corporate';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Wedding => 'Wedding',
            self::GayeHolud => 'Gaye Holud',
            self::Reception => 'Reception (Bou Bhat)',
            self::Akika => 'Akika',
            self::Birthday => 'Birthday',
            self::Corporate => 'Corporate',
            self::Other => 'Other',
        };
    }
}
