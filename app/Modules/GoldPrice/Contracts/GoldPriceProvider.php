<?php

namespace App\Modules\GoldPrice\Contracts;

use App\Modules\GoldPrice\DTOs\GoldPriceData;

interface GoldPriceProvider
{
    public function getCurrentPrice(?string $previousPrice = null): GoldPriceData;
}
