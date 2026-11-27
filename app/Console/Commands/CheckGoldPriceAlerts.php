<?php

namespace App\Console\Commands;

use App\Modules\GoldPrice\Services\GoldPriceService;
use Illuminate\Console\Command;
use App\Modules\Alerts\Actions\DeliverMatchingAlerts;

final class CheckGoldPriceAlerts extends Command
{
    protected $signature = 'alerts:check';

    protected $description = 'Fetch the gold price and process alerts when it changes';

    public function handle(GoldPriceService $prices, DeliverMatchingAlerts $alerts): int
    {
        $price = $prices->refreshIfChanged();
        if ($price === null) {
            return self::SUCCESS;
        }
        $alerts->execute($price->price);
        $this->info("Price is {$price->price} {$price->currency}.");
        return self::SUCCESS;
    }
}
