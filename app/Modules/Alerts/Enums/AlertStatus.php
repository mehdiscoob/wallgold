<?php

namespace App\Modules\Alerts\Enums;

enum AlertStatus: string
{
    case ACTIVE = 'active';
    case TRIGGERED = 'triggered';
}
