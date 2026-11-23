<?php

namespace App\Modules\Alerts\DTOs;

use App\Modules\Alerts\Enums\AlertDirection;

final readonly class CreateAlertData
{
    public function __construct(
        public string $targetPrice,
        public AlertDirection $direction,
    ) {}
}
