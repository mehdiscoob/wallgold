<?php

namespace App\Modules\Alerts\Jobs;

use App\Modules\Alerts\Contracts\AlertIndex;
use App\Modules\Alerts\Mail\AlertTriggeredMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

final class DeliverAlertChunk implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly string $price,
    ) {
        $this->onQueue('alerts');
    }

    public function backoff(): array
    {
        return [1, 5];
    }

    public function handle(AlertIndex $index): void
    {
        $limit = (int) config('alerts.claim_batch');

        $claimed = $index->claim($this->price, $limit);

        foreach ($claimed as $alert) {
            $email = $alert->user?->email;

            if ($email === null) {
                continue;
            }

            Mail::to($email)->queue(new AlertTriggeredMail(
                targetPrice: (string) $alert->target_price,
                currentPrice: $this->price,
            ));
        }

        if ($claimed->count() === $limit) {
            self::dispatch($this->price);
        }
    }
}
