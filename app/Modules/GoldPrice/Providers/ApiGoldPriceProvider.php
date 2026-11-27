<?php

namespace App\Modules\GoldPrice\Providers;

use App\Modules\GoldPrice\Contracts\GoldPriceProvider;
use App\Modules\GoldPrice\DTOs\GoldPriceData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class ApiGoldPriceProvider implements GoldPriceProvider
{
    public function getCurrentPrice(?string $previousPrice = null): GoldPriceData
    {
        $url = config('gold-price.api.url');

        if (! is_string($url) || $url === '') {
            throw new RuntimeException('Gold price API URL is not configured.');
        }

        $request = Http::timeout((int) config('gold-price.api.timeout'))
            ->retry(
                (int) config('gold-price.api.retries'),
                (int) config('gold-price.api.retry_sleep_ms'),
            )
            ->acceptJson();

        $key = config('gold-price.api.key');

        if (is_string($key) && $key !== '') {
            $request = $request->withToken($key);
        }

        $payload = $request->get($url)->throw()->json();

        $price = is_array($payload) ? ($payload['price'] ?? null) : null;

        if (! is_numeric($price)) {
            throw new RuntimeException('Gold price API returned no numeric price.');
        }

        return new GoldPriceData(
            price: (string) $price,
            currency: is_string($payload['currency'] ?? null) ? $payload['currency'] : 'USD',
            unit: is_string($payload['unit'] ?? null) ? $payload['unit'] : 'troy_ounce',
            fetchedAt: CarbonImmutable::now(),
        );
    }
}
