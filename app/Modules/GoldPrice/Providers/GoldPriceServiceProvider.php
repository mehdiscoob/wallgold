<?php

namespace App\Modules\GoldPrice\Providers;

use App\Modules\GoldPrice\Contracts\GoldPriceProvider;
use App\Modules\GoldPrice\Sources\ApiGoldPriceProvider;
use App\Modules\GoldPrice\Sources\MockGoldPriceProvider;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

final class GoldPriceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/gold-price.php', 'gold-price');

        $this->app->bind(
            GoldPriceProvider::class,
            function ($app): GoldPriceProvider {
                return match (config('gold-price.provider')) {
                    'mock' => $app->make(MockGoldPriceProvider::class, [
                        'basePrice' => (string) config('gold-price.mock.base_price'),
                        'step' => (string) config('gold-price.mock.step'),
                    ]),

                    'api' => $app->make(ApiGoldPriceProvider::class),

                    default => throw new InvalidArgumentException(
                        'Unsupported gold price provider.'
                    ),
                };
            }
        );
    }
}
