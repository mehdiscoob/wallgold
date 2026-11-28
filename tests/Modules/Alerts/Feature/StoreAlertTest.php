<?php

namespace Tests\Modules\Alerts\Feature;

use App\Modules\Alerts\Models\Alert;
use App\Modules\GoldPrice\Services\GoldPriceService;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class StoreAlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forever(GoldPriceService::CACHE_KEY, [
            'price' => '2650.75',
            'currency' => 'USD',
            'unit' => 'troy_ounce',
            'fetched_at' => '2026-11-27T12:00:00+00:00',
        ]);
    }

    public function test_it_creates_an_above_alert_for_a_higher_target(): void
    {
        $response = $this->postJson('/api/alerts', [
            'email' => 'ada@example.com',
            'target_price' => '2700',
        ]);

        $response->assertCreated()
            ->assertJsonPath('email', 'ada@example.com')
            ->assertJsonPath('direction', 'above');

        $this->assertDatabaseHas('alerts', [
            'direction' => 'above',
        ]);
    }

    public function test_it_creates_a_below_alert_when_the_target_is_not_higher(): void
    {
        $this->postJson('/api/alerts', [
            'email' => 'ada@example.com',
            'target_price' => '2600',
        ])->assertCreated()
            ->assertJsonPath('direction', 'below');
    }

    public function test_it_reuses_the_existing_user_for_the_same_email(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        $this->postJson('/api/alerts', [
            'email' => 'ada@example.com',
            'target_price' => '2700',
        ])->assertCreated();

        $this->assertSame(1, User::query()->count());
        $this->assertSame(1, Alert::query()->count());
    }

    public function test_it_rejects_invalid_input(): void
    {
        $this->postJson('/api/alerts', [
            'email' => 'not-an-email',
            'target_price' => 0,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'target_price']);

        $this->assertSame(0, Alert::query()->count());
    }

    public function test_it_rejects_an_empty_or_non_numeric_price(): void
    {
        $this->postJson('/api/alerts', [
            'email' => 'not-an-email',
            'target_price' => '',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'target_price']);

        $this->postJson('/api/alerts', [
            'email' => 'ada@example.com',
            'target_price' => 'abc',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['target_price']);

        $this->assertSame(0, Alert::query()->count());
    }

    public function test_the_same_email_and_price_returns_the_existing_alert(): void
    {
        $first = $this->postJson('/api/alerts', [
            'email' => 'ada@example.com',
            'target_price' => '2700',
        ])->assertCreated();

        $this->postJson('/api/alerts', [
            'email' => '  ADA@Example.com ',
            'target_price' => '2700.00',
        ])->assertOk()
            ->assertJsonPath('id', $first->json('id'));

        $this->assertSame(1, User::query()->count());
        $this->assertSame(1, Alert::query()->count());
    }

    public function test_it_accepts_up_to_eight_decimals(): void
    {
        $this->postJson('/api/alerts', [
            'email' => 'ada@example.com',
            'target_price' => '2700.12345678',
        ])->assertCreated()
            ->assertJsonPath('target_price', '2700.12345678');
    }

    public function test_it_rejects_prices_the_column_cannot_store(): void
    {
        foreach (['1e30', '10000000000', '2700.123456789', '-5'] as $price) {
            $this->postJson('/api/alerts', [
                'email' => 'ada@example.com',
                'target_price' => $price,
            ])->assertUnprocessable()
                ->assertJsonValidationErrors(['target_price']);
        }

        $this->assertSame(0, Alert::query()->count());
    }

    public function test_it_throttles_alert_creation_per_ip(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/alerts', [
                'email' => "user{$i}@example.com",
                'target_price' => (string) (2700 + $i),
            ])->assertCreated();
        }

        $this->postJson('/api/alerts', [
            'email' => 'late@example.com',
            'target_price' => '2800',
        ])->assertTooManyRequests();
    }
}
