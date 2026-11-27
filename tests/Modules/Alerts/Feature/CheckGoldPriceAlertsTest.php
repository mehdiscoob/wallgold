<?php

namespace Tests\Modules\Alerts\Feature;

use App\Modules\Alerts\Mail\AlertTriggeredMail;
use App\Modules\Alerts\Models\Alert;
use App\Modules\GoldPrice\Contracts\GoldPriceProvider;
use App\Modules\GoldPrice\DTOs\GoldPriceData;
use App\Modules\GoldPrice\Services\GoldPriceService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class CheckGoldPriceAlertsTest extends TestCase
{
    use DatabaseMigrations;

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
                ->andReturn($this->quote('2650.75'));
        });

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->artisan('alerts:check')->assertSuccessful();

        $this->assertSame([], DB::getQueryLog());
    }

    public function test_a_crossing_price_queues_mail_and_deletes_the_alert(): void
    {
        Mail::fake();
        $this->rememberPrice('2650.75');

        $alert = Alert::factory()->create([
            'target_price' => '2600.00000000',
            'direction' => 'above',
        ]);

        $this->mock(GoldPriceProvider::class, function ($mock): void {
            $mock->shouldReceive('getCurrentPrice')
                ->once()
                ->andReturn($this->quote('2700'));
        });

        $this->artisan('alerts:check')->assertSuccessful();

        Mail::assertQueued(AlertTriggeredMail::class);
        $this->assertModelMissing($alert);
    }

    public function test_a_price_that_does_not_cross_sends_nothing(): void
    {
        Mail::fake();
        $this->rememberPrice('2650.75');

        $alert = Alert::factory()->create([
            'target_price' => '3000.00000000',
            'direction' => 'above',
        ]);

        $this->mock(GoldPriceProvider::class, function ($mock): void {
            $mock->shouldReceive('getCurrentPrice')
                ->once()
                ->andReturn($this->quote('2660'));
        });

        $this->artisan('alerts:check')->assertSuccessful();

        Mail::assertNothingQueued();
        $this->assertModelExists($alert);
    }

    public function test_running_the_same_tick_again_does_not_send_again(): void
    {
        Mail::fake();
        $this->rememberPrice('2650.75');

        Alert::factory()->create([
            'target_price' => '2600.00000000',
            'direction' => 'above',
        ]);

        $this->mock(GoldPriceProvider::class, function ($mock): void {
            $mock->shouldReceive('getCurrentPrice')
                ->twice()
                ->andReturn($this->quote('2700'));
        });

        $this->artisan('alerts:check')->assertSuccessful();
        $this->artisan('alerts:check')->assertSuccessful();

        Mail::assertQueued(AlertTriggeredMail::class, 1);
    }

    private function rememberPrice(string $price): void
    {
        Cache::forever(GoldPriceService::CACHE_KEY, [
            'price' => $price,
            'currency' => 'USD',
            'unit' => 'troy_ounce',
            'fetched_at' => '2026-11-27T12:00:00+00:00',
        ]);
    }

    private function quote(string $price): GoldPriceData
    {
        return new GoldPriceData(
            price: $price,
            currency: 'USD',
            unit: 'troy_ounce',
            fetchedAt: CarbonImmutable::parse('2026-11-27T12:00:01+00:00'),
        );
    }
}
