<?php

namespace App\Modules\Alerts\Actions;

use App\Modules\Alerts\Jobs\ProcessPriceChange;
use App\Modules\GoldPrice\DTOs\GoldPriceData;
use App\Modules\GoldPrice\Services\GoldPriceService;

final readonly class CheckGoldPrice
{
    public function __construct(
        private GoldPriceService $prices,
    ) {}

    public function execute(): ?GoldPriceData
    {
        $price = $this->prices->refreshIfChanged();

        if ($price !== null) {
            ProcessPriceChange::dispatch($price->price, $price->currency, $price->fetchedAt);
        }

        return $price;
    }
}
