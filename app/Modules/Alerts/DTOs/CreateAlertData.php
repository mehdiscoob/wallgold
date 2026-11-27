<?php

namespace App\Modules\Alerts\DTOs;

final readonly class CreateAlertData
{
    public function __construct(
        public string $targetPrice,
    ) {}
}
