<?php

namespace Tests\Feature\Modules\Alerts;

use App\Modules\Alerts\Models\Alert;
use App\Modules\Alerts\Queries\FindMatchingAlerts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class FindMatchingAlertsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_matching_active_alerts_for_both_directions(): void
    {
        Alert::factory()->create([
            'target_price' => '4000.00000000',
            'direction' => 'above',
        ]);

        Alert::factory()->create([
            'target_price' => '5000.00000000',
            'direction' => 'below',
        ]);

        Alert::factory()->create([
            'target_price' => '5000.00000000',
            'direction' => 'above',
        ]);

        Alert::factory()->create([
            'target_price' => '4000.00000000',
            'direction' => 'below',
        ]);

        $alerts = app(FindMatchingAlerts::class)
            ->execute('4500.00000000');

        $this->assertCount(2, $alerts);

        $this->assertEqualsCanonicalizing(
            ['4000.00000000', '5000.00000000'],
            $alerts->pluck('target_price')->all(),
        );
    }

    public function test_it_includes_alerts_when_current_price_equals_target_price(): void
    {
        $alert = Alert::factory()->create([
            'target_price' => '4500.00000000',
            'direction' => 'above',
        ]);

        $alerts = app(FindMatchingAlerts::class)
            ->execute('4500.00000000');

        $this->assertTrue(
            $alerts->contains('id', $alert->id),
        );
    }

    public function test_it_returns_empty_collection_when_no_alert_matches(): void
    {
        Alert::factory()->create([
            'target_price' => '5000.00000000',
            'direction' => 'above',
        ]);

        $alerts = app(FindMatchingAlerts::class)
            ->execute('4000.00000000');

        $this->assertCount(0, $alerts);
    }

    public function test_it_returns_empty_collection_when_no_alerts_exist(): void
    {
        $alerts = app(FindMatchingAlerts::class)
            ->execute('4500.00000000');

        $this->assertCount(0, $alerts);
    }
}
