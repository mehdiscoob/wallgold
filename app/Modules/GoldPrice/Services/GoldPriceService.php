<?php

namespace App\Modules\GoldPrice\Services;

use App\Modules\GoldPrice\Contracts\GoldPriceProvider;
use App\Modules\GoldPrice\DTOs\GoldPriceData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

final readonly class GoldPriceService
{
    public const CACHE_KEY = 'gold-price:last';

    public function __construct(
        private GoldPriceProvider $provider,
    ) {}

    public function latest(): GoldPriceData
    {
        return $this->read() ?? $this->refresh();
    }

    public function refresh(): GoldPriceData
    {
        $previous = $this->read();

        $price = $this->provider->getCurrentPrice($previous?->price);

        Cache::forever(self::CACHE_KEY, [
            'price' => $price->price,
            'currency' => $price->currency,
            'unit' => $price->unit,
            'fetched_at' => $price->fetchedAt->toIso8601String(),
        ]);

        return $price;
    }

    private function read(): ?GoldPriceData
    {
        $payload = Cache::get(self::CACHE_KEY);

        if (
            ! is_array($payload)
            || ! isset($payload['price'], $payload['currency'], $payload['unit'], $payload['fetched_at'])
        ) {
            return null;
        }

        return new GoldPriceData(
            price: (string) $payload['price'],
            currency: (string) $payload['currency'],
            unit: (string) $payload['unit'],
            fetchedAt: CarbonImmutable::parse($payload['fetched_at']),
        );
    }

    public function refreshIfChanged(): ?GoldPriceData
    {
        $previous = $this->read();
        $current = $this->refresh();

        if ($previous !== null && $this->samePrice($previous->price, $current->price)) {
            return null;
        }

        return $current;
    }

    private function samePrice(string $left, string $right): bool
    {
        return abs((float) $left - (float) $right) < 0.00000001;
    }
}
