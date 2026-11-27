<?php

namespace Tests\Feature;

use App\Modules\GoldPrice\Contracts\GoldPriceProvider;
use App\Modules\GoldPrice\DTOs\GoldPriceData;
use App\Modules\GoldPrice\Services\GoldPriceService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class CheckGoldPriceAlertsTest extends TestCase
{
    public function test_it_does_not_query_the_database_when_the_price_is_unchanged(): void
    {
        Cache::forever(GoldPriceService::CACHE_KEY, [
            'price' => '2650.75',
            'currency' => 'USD',
            'unit' => 'troy_ounce',
            'fetched_at' => '2026-11-27T12:00:00+00:00',
        ]);

        $this->mock(GoldPriceProvider::class, function ($mock): void {
            $mock->shouldReceive('getCurrentPrice')
                ->once()
                ->with('2650.75')
                ->andReturn(new GoldPriceData(
                    price: '2650.75',
                    currency: 'USD',
                    unit: 'troy_ounce',
                    fetchedAt: CarbonImmutable::parse('2026-11-27T12:00:01+00:00'),
                ));
        });

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->artisan('alerts:check')->assertSuccessful();

        $this->assertSame([], DB::getQueryLog());
    }
}
