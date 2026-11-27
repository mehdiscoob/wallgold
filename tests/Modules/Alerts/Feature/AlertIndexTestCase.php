<?php

namespace Tests\Modules\Alerts\Feature;

use App\Modules\Alerts\Contracts\AlertIndex;
use App\Modules\Alerts\Models\Alert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AlertIndexTestCase extends TestCase
{
    use RefreshDatabase;

    abstract protected function index(): AlertIndex;

    public function test_it_claims_crossed_alerts_in_both_directions(): void
    {
        $above = $this->alert('4000', 'above');
        $below = $this->alert('5000', 'below');
        $this->alert('5000', 'above');
        $this->alert('4000', 'below');

        $claimed = $this->index()->claim('4500', 100);

        $this->assertEqualsCanonicalizing([$above->id, $below->id], $claimed->modelKeys());
        $this->assertModelMissing($above);
        $this->assertModelMissing($below);
        $this->assertDatabaseCount('alerts', 2);
    }

    public function test_a_price_equal_to_the_target_crosses_it(): void
    {
        $alert = $this->alert('4500', 'above');

        $this->assertSame([$alert->id], $this->index()->claim('4500', 100)->modelKeys());
    }

    public function test_it_claims_nothing_when_no_alert_is_crossed(): void
    {
        $alert = $this->alert('5000', 'above');

        $this->assertTrue($this->index()->claim('4000', 100)->isEmpty());
        $this->assertModelExists($alert);
    }

    public function test_a_claimed_alert_is_not_claimed_again(): void
    {
        $this->alert('4000', 'above');

        $this->assertCount(1, $this->index()->claim('4500', 100));
        $this->assertCount(0, $this->index()->claim('4500', 100));
    }

    public function test_it_respects_the_limit_across_directions(): void
    {
        $this->alert('4000', 'above');
        $this->alert('4100', 'above');
        $this->alert('5000', 'below');

        $this->assertCount(2, $this->index()->claim('4500', 2));
        $this->assertCount(1, $this->index()->claim('4500', 2));
        $this->assertCount(0, $this->index()->claim('4500', 2));
    }

    public function test_claimed_alerts_come_with_their_user(): void
    {
        $alert = $this->alert('4000', 'above');

        $claimed = $this->index()->claim('4500', 100)->first();

        $this->assertTrue($claimed->relationLoaded('user'));
        $this->assertSame($alert->user_id, $claimed->user->id);
    }

    protected function alert(string $targetPrice, string $direction): Alert
    {
        $alert = Alert::factory()->create([
            'target_price' => $targetPrice,
            'direction' => $direction,
        ]);

        $this->index()->add($alert);

        return $alert;
    }
}
