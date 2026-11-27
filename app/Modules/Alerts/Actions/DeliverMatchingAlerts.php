<?php

namespace App\Modules\Alerts\Actions;

use App\Modules\Alerts\Contracts\AlertIndex;
use App\Modules\Alerts\Mail\AlertTriggeredMail;
use Illuminate\Support\Facades\Mail;

final readonly class DeliverMatchingAlerts
{
    public function __construct(
        private AlertIndex $index,
    ) {}

    public function execute(string $currentPrice): void
    {
        $batch = (int) config('alerts.claim_batch');

        while (($claimed = $this->index->claim($currentPrice, $batch))->isNotEmpty()) {
            foreach ($claimed as $alert) {
                $email = $alert->user?->email;

                if ($email === null) {
                    continue;
                }

                Mail::to($email)->queue(new AlertTriggeredMail(
                    targetPrice: (string) $alert->target_price,
                    currentPrice: $currentPrice,
                ));
            }
        }
    }
}
