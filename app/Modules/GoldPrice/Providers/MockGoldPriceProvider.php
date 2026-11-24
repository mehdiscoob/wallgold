<?php

namespace App\Modules\GoldPrice\Providers;

use App\Modules\GoldPrice\Contracts\GoldPriceProvider;
use App\Modules\GoldPrice\DTOs\GoldPriceData;
use Carbon\CarbonImmutable;

final class MockGoldPriceProvider implements GoldPriceProvider
{
    public function getCurrentPrice(): GoldPriceData
    {
        return new GoldPriceData(
            price: '2650.75',
            currency: 'USD',
            unit: 'troy_ounce',
            fetchedAt: CarbonImmutable::now(),
        );
    }
}
