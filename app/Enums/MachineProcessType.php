<?php

namespace App\Enums;

enum MachineProcessType: string
{
    case Gerek = 'GEREK';
    case Open = 'OPEN';
    case Lainnya = 'LAINNYA';

    public function label(): string
    {
        return match ($this) {
            self::Gerek => 'Mesin Gerek',
            self::Open => 'Mesin Open',
            self::Lainnya => 'Lainnya',
        };
    }
}
