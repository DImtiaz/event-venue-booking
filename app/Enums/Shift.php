<?php

namespace App\Enums;

/** A single bookable slot of a hall on a date. */
enum Shift: string
{
    case Lunch = 'lunch';
    case Dinner = 'dinner';
}
