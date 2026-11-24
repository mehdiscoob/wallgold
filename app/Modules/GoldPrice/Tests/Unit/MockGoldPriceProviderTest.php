<?php

namespace App\Modules\GoldPrice\Tests\Unit;

use App\Modules\GoldPrice\Providers\MockGoldPriceProvider;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

final class MockGoldPriceProviderTest extends TestCase
{
    public function test_it_returns_valid_mock_gold_price(): void
    {
        $provider = new MockGoldPriceProvider();

        $result = $provider->getCurrentPrice();

        $this->assertSame('2650.75', $result->price);
        $this->assertSame('USD', $result->currency);
        $this->assertSame('troy_ounce', $result->unit);

        $this->assertInstanceOf(
            CarbonImmutable::class,
            $result->fetchedAt,
        );
    }
}
