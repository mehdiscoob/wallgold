<?php

namespace App\Modules\GoldPrice\Tests\Unit;

use App\Modules\GoldPrice\Contracts\GoldPriceProvider;
use App\Modules\GoldPrice\DTOs\GoldPriceData;
use App\Modules\GoldPrice\Services\GoldPriceService;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

final class GoldPriceServiceTest extends TestCase
{
    public function test_it_returns_current_gold_price_from_provider(): void
    {
        $expected = new GoldPriceData(
            price: '2650.75',
            currency: 'USD',
            unit: 'troy_ounce',
            fetchedAt: CarbonImmutable::now(),
        );

        $provider = $this->createMock(GoldPriceProvider::class);

        $provider
            ->expects($this->once())
            ->method('getCurrentPrice')
            ->willReturn($expected);

        $service = new GoldPriceService($provider);

        $actual = $service->getCurrentPrice();

        $this->assertSame($expected, $actual);
    }
}
