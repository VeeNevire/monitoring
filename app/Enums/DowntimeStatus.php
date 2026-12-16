<?php

namespace App\Enums;

enum DowntimeStatus: string
{
    case Open = 'OPEN';
    case Resolved = 'RESOLVED';
}
