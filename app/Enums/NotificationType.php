<?php

namespace App\Enums;

enum NotificationType: string
{
    case Info = 'INFO';
    case Warning = 'WARNING';
    case Alert = 'ALERT';
    case TargetAchieved = 'TARGET_ACHIEVED';
}
