
<?php

namespace App\Modules\Alerts\Enums;

enum AlertStatus: string
{
    case ACTIVE = 'active';
    case TRIGGERED = 'triggered';
    case SENT = 'sent';
    case CANCELLED = 'cancelled';
}
