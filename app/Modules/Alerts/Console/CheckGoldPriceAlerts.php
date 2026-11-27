<?php

namespace App\Modules\Alerts\Console;

use App\Modules\Alerts\Actions\DeliverMatchingAlerts;
use App\Modules\GoldPrice\Services\GoldPriceService;
use Illuminate\Console\Command;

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
