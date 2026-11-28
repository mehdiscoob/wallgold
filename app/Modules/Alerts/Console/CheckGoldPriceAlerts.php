<?php

namespace App\Modules\Alerts\Console;

use App\Modules\Alerts\Actions\CheckGoldPrice;
use Illuminate\Console\Command;

final class CheckGoldPriceAlerts extends Command
{
    protected $signature = 'alerts:check';

    protected $description = 'Run a single price check and dispatch alert processing when it changes';

    public function handle(CheckGoldPrice $check): int
    {
        $price = $check->execute();

        if ($price !== null) {
            $this->info("Price is {$price->price} {$price->currency}.");
        }

        return self::SUCCESS;
    }
}
