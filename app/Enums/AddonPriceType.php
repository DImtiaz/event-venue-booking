<?php

namespace App\Enums;

enum AddonPriceType: string
{
    case Fixed = 'fixed';
    case PerGuest = 'per_guest';
}
