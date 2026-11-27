<?php

namespace App\Modules\GoldPrice\Providers;

use App\Modules\GoldPrice\Contracts\GoldPriceProvider;
use App\Modules\GoldPrice\DTOs\GoldPriceData;

final class ApiGoldPriceProvider implements GoldPriceProvider
{
    public function getCurrentPrice(?string $previousPrice = null): GoldPriceData
    {
        // External API integration will be implemented here.
        throw new \LogicException(
            'Gold price API provider is not configured yet.'
        );
    }
}
