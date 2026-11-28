<?php

namespace App\Modules\Alerts\Jobs;

use App\Modules\Alerts\Contracts\AlertIndex;
use App\Modules\Alerts\Mail\AlertTriggeredMail;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

final class DeliverAlertChunk implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly string $price,
        public readonly string $currency,
        public readonly CarbonImmutable $fetchedAt
    ) {
        $this->onQueue('alerts');
    }

    public function handle(AlertIndex $index): void
    {
        $limit = (int) config('alerts.claim_batch');

        $claimed = $index->claim($this->price, $this->fetchedAt, $limit);

        foreach ($claimed as $alert) {
            $email = $alert->user?->email;

            if ($email === null) {
                continue;
            }

            Mail::to($email)->queue(new AlertTriggeredMail(
                alertId: $alert->id,
                targetPrice: (string) $alert->target_price,
                currentPrice: $this->price,
                currency: $this->currency,
            ));
        }

        if ($claimed->count() === $limit) {
            self::dispatch($this->price, $this->currency, $this->fetchedAt);
        }
    }
}
