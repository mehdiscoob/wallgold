<?php

namespace App\Modules\GoldPrice\Tests\Unit;

use App\Modules\GoldPrice\Providers\ApiGoldPriceProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

final class ApiGoldPriceProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'gold-price.api.url' => 'https://gold.test/price',
            'gold-price.api.key' => 'secret',
            'gold-price.api.timeout' => 2,
            'gold-price.api.retries' => 3,
            'gold-price.api.retry_sleep_ms' => 0,
        ]);
    }

    public function test_it_maps_a_successful_response(): void
    {
        Http::fake([
            'https://gold.test/price' => Http::response([
                'price' => '2660.10',
                'currency' => 'USD',
                'unit' => 'troy_ounce',
            ]),
        ]);

        $price = (new ApiGoldPriceProvider())->getCurrentPrice();

        $this->assertSame('2660.10', $price->price);
        $this->assertSame('USD', $price->currency);
        $this->assertSame('troy_ounce', $price->unit);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://gold.test/price'
                && $request->hasHeader('Authorization', 'Bearer secret');
        });
    }

    public function test_it_retries_a_server_error_and_then_reads_the_price(): void
    {
        Http::fake([
            'https://gold.test/price' => Http::sequence()
                ->push(['error' => true], 500)
                ->push([
                    'price' => '2661.00',
                    'currency' => 'USD',
                    'unit' => 'troy_ounce',
                ], 200),
        ]);

        $price = (new ApiGoldPriceProvider())->getCurrentPrice();

        $this->assertSame('2661.00', $price->price);
        Http::assertSentCount(2);
    }

    public function test_it_rejects_a_response_without_a_numeric_price(): void
    {
        Http::fake([
            'https://gold.test/price' => Http::response(['currency' => 'USD']),
        ]);

        $this->expectException(RuntimeException::class);

        (new ApiGoldPriceProvider())->getCurrentPrice();
    }

    public function test_it_does_not_call_the_network_without_a_url(): void
    {
        config(['gold-price.api.url' => null]);

        Http::fake();

        $this->expectException(RuntimeException::class);

        try {
            (new ApiGoldPriceProvider())->getCurrentPrice();
        } finally {
            Http::assertNothingSent();
        }
    }
}
