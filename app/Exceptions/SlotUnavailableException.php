<?php

namespace App\Exceptions;

use App\Enums\Shift;
use RuntimeException;

class SlotUnavailableException extends RuntimeException
{
    /** @param list<Shift> $shifts */
    public function __construct(public readonly array $shifts = [])
    {
        parent::__construct('The requested hall slot is already booked.');
    }
}
