<?php

namespace Tests\Modules\Alerts\Feature;

use App\Modules\Alerts\Contracts\AlertIndex;
use App\Modules\Alerts\Jobs\ProcessPriceChange;
use App\Modules\GoldPrice\Contracts\GoldPriceProvider;
use App\Modules\GoldPrice\DTOs\GoldPriceData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

final class WatchGoldPriceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Queue::fake();

        config([
            'alerts.watch.interval_ms' => 0,
            'alerts.watch.max_ticks' => 3,
        ]);
        $this->mock(AlertIndex::class, function ($mock): void {
            $mock->shouldReceive('crosses')->andReturn(true);
        });
    }

    public function test_it_stops_after_the_tick_limit_and_dispatches_only_on_change(): void
    {
        $this->freezeTime();

        $this->mock(GoldPriceProvider::class, function ($mock): void {
            $mock->shouldReceive('getCurrentPrice')
                ->times(3)
                ->andReturn($this->quote('2650'), $this->quote('2650'), $this->quote('2700'));
        });

        $this->artisan('alerts:watch')->assertSuccessful();

        Queue::assertPushed(ProcessPriceChange::class, 2);
        Queue::assertPushed(ProcessPriceChange::class, fn (ProcessPriceChange $job): bool => $job->price === '2700'
            && $job->currency === 'USD'
            && $job->fetchedAt->equalTo(CarbonImmutable::now()));
    }

    public function test_a_failing_tick_does_not_stop_the_loop(): void
    {
        Exceptions::fake();
        $this->mock(GoldPriceProvider::class, function ($mock): void {
            $mock->shouldReceive('getCurrentPrice')
                ->times(3)
                ->andReturnUsing(
                    fn () => throw new RuntimeException('Provider down'),
                    fn () => $this->quote('2650'),
                    fn () => $this->quote('2650'),
                );
        });
        $this->artisan('alerts:watch')->assertSuccessful();
        Exceptions::assertReported(fn (RuntimeException $e): bool => $e->getMessage() === 'Provider down');
        Queue::assertPushed(ProcessPriceChange::class, 1);
    }

    public function test_it_exits_when_the_memory_limit_is_reached(): void
    {
        config(['alerts.watch.memory_mb' => 1]);

        $this->mock(GoldPriceProvider::class, function ($mock): void {
            $mock->shouldReceive('getCurrentPrice')->once()->andReturn($this->quote('2650'));
        });

        $this->artisan('alerts:watch')
            ->expectsOutputToContain('Memory limit reached')
            ->assertSuccessful();
    }

    private function quote(string $price): GoldPriceData
    {
        return new GoldPriceData(
            price: $price,
            currency: 'USD',
            unit: 'troy_ounce',
            fetchedAt: CarbonImmutable::now(),
        );
    }
}
