<?php

namespace App\Modules\Alerts\Jobs;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class ProcessPriceChange implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $price,
        public readonly string $currency,
        public readonly CarbonImmutable $fetchedAt,
    )
    {
        $this->onQueue('alerts');
    }

    public function handle(): void
    {
        $workers = max(1, (int)config('alerts.claim_workers'));

        for ($i = 0; $i < $workers; $i++) {
            DeliverAlertChunk::dispatch($this->price, $this->currency, $this->fetchedAt);
        }
    }
}
