<?php

namespace App\Enums;

enum EnquiryStatus: string
{
    case New = 'new';
    case Converted = 'converted';
    case Closed = 'closed';
}
