<?php

namespace App\Modules\GoldPrice\Tests\Unit;

use App\Modules\GoldPrice\Providers\MockGoldPriceProvider;
use PHPUnit\Framework\TestCase;

final class MockGoldPriceProviderTest extends TestCase
{
    public function test_it_walks_the_price_within_the_configured_step(): void
    {
        $provider = new MockGoldPriceProvider(
            basePrice: '2650.75',
            step: '1.50',
        );

        $first = $provider->getCurrentPrice();
        $second = $provider->getCurrentPrice($first->price);

        $this->assertSame('USD', $first->currency);
        $this->assertSame('troy_ounce', $first->unit);
        $this->assertNotSame($first->price, $second->price);

        $this->assertLessThanOrEqual(
            1.5,
            abs((float) $second->price - (float) $first->price),
        );
        $this->assertLessThanOrEqual(
            1.5,
            abs((float) $first->price - 2650.75),
        );
    }
}
