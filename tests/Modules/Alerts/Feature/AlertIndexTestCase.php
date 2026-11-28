<?php

namespace Tests\Modules\Alerts\Feature;

use App\Modules\Alerts\Contracts\AlertIndex;
use App\Modules\Alerts\Models\Alert;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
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

        $claimed = $this->claim('4500');

        $this->assertEqualsCanonicalizing([$above->id, $below->id], $claimed->modelKeys());
        $this->assertModelMissing($above);
        $this->assertModelMissing($below);
        $this->assertDatabaseCount('alerts', 2);
    }

    public function test_a_price_equal_to_the_target_crosses_it(): void
    {
        $alert = $this->alert('4500', 'above');

        $this->assertSame([$alert->id], $this->claim('4500')->modelKeys());
    }

    public function test_it_claims_nothing_when_no_alert_is_crossed(): void
    {
        $alert = $this->alert('5000', 'above');

        $this->assertTrue($this->claim('4000')->isEmpty());
        $this->assertModelExists($alert);
    }

    public function test_a_claimed_alert_is_not_claimed_again(): void
    {
        $this->alert('4000', 'above');

        $this->assertCount(1, $this->claim('4500'));
        $this->assertCount(0, $this->claim('4500'));
    }

    public function test_it_respects_the_limit_across_directions(): void
    {
        $this->alert('4000', 'above');
        $this->alert('4100', 'above');
        $this->alert('5000', 'below');

        $this->assertCount(2, $this->claim('4500', 2));
        $this->assertCount(1, $this->claim('4500', 2));
        $this->assertCount(0, $this->claim('4500', 2));
    }

    public function test_claimed_alerts_come_with_their_user(): void
    {
        $alert = $this->alert('4000', 'above');

        $claimed = $this->claim('4500')->first();

        $this->assertTrue($claimed->relationLoaded('user'));
        $this->assertSame($alert->user_id, $claimed->user->id);
    }

    public function test_a_price_fetched_before_the_alert_was_created_does_not_claim_it(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-01 12:00:00'));
        $fetchedAt = CarbonImmutable::now();

        $this->travel(5)->seconds();
        $alert = $this->alert('2650', 'below');

        $this->assertTrue($this->index()->claim('2600', $fetchedAt, 100)->isEmpty());
        $this->assertModelExists($alert);

        $this->assertSame([$alert->id], $this->claim('2600')->modelKeys());
    }

    public function test_a_too_new_alert_does_not_shrink_the_batch(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-01 12:00:00'));
        $old = $this->alert('4000', 'above');
        $fetchedAt = CarbonImmutable::now();

        $this->travel(5)->seconds();
        $this->alert('3900', 'above');
        $older = $this->alert('4100', 'above');
        $older->forceFill(['created_at' => $fetchedAt])->save();

        $claimed = $this->index()->claim('4500', $fetchedAt, 2);

        $this->assertEqualsCanonicalizing([$old->id, $older->id], $claimed->modelKeys());
    }

    /**
     * @return Collection<int, Alert>
     */
    protected function claim(string $price, int $limit = 100): Collection
    {
        return $this->index()->claim($price, CarbonImmutable::now(), $limit);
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

    public function test_it_sees_a_crossing_from_the_nearest_targets(): void
    {
        $this->assertFalse($this->index()->crosses('4500'));

        $this->alert('5000', 'above');
        $this->alert('4000', 'below');

        $this->assertFalse($this->index()->crosses('4500'));
        $this->assertTrue($this->index()->crosses('5000'));
        $this->assertTrue($this->index()->crosses('4000'));
    }
}
