<?php

namespace App\Console\Commands;

use App\Modules\GoldPrice\Services\GoldPriceService;
use Illuminate\Console\Command;

final class CheckGoldPriceAlerts extends Command
{
    protected $signature = 'alerts:check';

    protected $description = 'Fetch the gold price and process alerts when it changes';

    public function handle(GoldPriceService $prices): int
    {
        $price = $prices->refreshIfChanged();

        if ($price === null) {
            return self::SUCCESS;
        }

        $this->info("Price is {$price->price} {$price->currency}.");

        return self::SUCCESS;
    }
}
