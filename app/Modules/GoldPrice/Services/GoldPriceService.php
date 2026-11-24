<?php

namespace App\Modules\GoldPrice\Services;

use App\Modules\GoldPrice\Contracts\GoldPriceProvider;
use App\Modules\GoldPrice\DTOs\GoldPriceData;

final readonly class GoldPriceService
{
    public function __construct(
        private GoldPriceProvider $provider,
    ) {}

    public function getCurrentPrice(): GoldPriceData
    {
        return $this->provider->getCurrentPrice();
    }
}
