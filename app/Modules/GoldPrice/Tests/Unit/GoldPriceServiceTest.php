<?php

namespace App\Modules\GoldPrice\Tests\Unit;

use App\Modules\GoldPrice\Contracts\GoldPriceProvider;
use App\Modules\GoldPrice\DTOs\GoldPriceData;
use App\Modules\GoldPrice\Services\GoldPriceService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class GoldPriceServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_it_stores_the_refreshed_price_and_reads_it_back(): void
    {
        $fetchedAt = CarbonImmutable::parse('2026-11-27 12:00:00');

        $provider = $this->createMock(GoldPriceProvider::class);
        $provider->expects($this->once())
            ->method('getCurrentPrice')
            ->with(null)
            ->willReturn(new GoldPriceData(
                price: '2651.25',
                currency: 'USD',
                unit: 'troy_ounce',
                fetchedAt: $fetchedAt,
            ));

        $service = new GoldPriceService($provider);

        $refreshed = $service->refresh();
        $latest = $service->latest();

        $this->assertSame('2651.25', $refreshed->price);
        $this->assertSame('2651.25', $latest->price);
        $this->assertTrue($latest->fetchedAt->equalTo($fetchedAt));
    }

    public function test_refresh_passes_the_cached_price_to_the_provider(): void
    {
        $provider = $this->createMock(GoldPriceProvider::class);
        $provider->expects($this->exactly(2))
            ->method('getCurrentPrice')
            ->willReturnCallback(function (?string $previous): GoldPriceData {
                return new GoldPriceData(
                    price: $previous === null ? '2650.75' : '2652.00',
                    currency: 'USD',
                    unit: 'troy_ounce',
                    fetchedAt: CarbonImmutable::parse('2026-11-27 12:00:00'),
                );
            });

        $service = new GoldPriceService($provider);

        $this->assertSame('2650.75', $service->refresh()->price);
        $this->assertSame('2652.00', $service->refresh()->price);
        $this->assertSame('2652.00', $service->latest()->price);
    }
}
