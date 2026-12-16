<?php

namespace App\Enums;

enum MaintenanceType: string
{
    case Preventive = 'PREVENTIVE';
    case Corrective = 'CORRECTIVE';
}
