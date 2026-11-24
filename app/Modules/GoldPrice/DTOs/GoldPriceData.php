<?php

namespace App\Modules\GoldPrice\DTOs;

use Carbon\CarbonImmutable;

final readonly class GoldPriceData
{
    public function __construct(
        public string $price,
        public string $currency,
        public string $unit,
        public CarbonImmutable $fetchedAt,
    ) {
        if (! is_numeric($price) || (float) $price <= 0) {
            throw new \InvalidArgumentException(
                'Gold price must be a positive numeric value.'
            );
        }
    }
}
