<?php

namespace Tests\Modules\Alerts\Feature;

use App\Modules\Alerts\Contracts\AlertIndex;
use App\Modules\Alerts\Jobs\DeliverAlertChunk;
use App\Modules\Alerts\Jobs\ProcessPriceChange;
use App\Modules\Alerts\Mail\AlertTriggeredMail;
use App\Modules\Alerts\Models\Alert;
use App\Modules\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class DeliverAlertChunkTest extends TestCase
{
    use RefreshDatabase;

    public function test_crossing_price_queues_mail_and_deletes_the_alert(): void
    {
        Mail::fake();

        $user = User::factory()->create(['email' => 'ada@example.com']);

        $alert = Alert::factory()->create([
            'user_id' => $user->id,
            'target_price' => '2600.00000000',
            'direction' => 'above',
        ]);

        DeliverAlertChunk::dispatch('2700', 'USD', CarbonImmutable::now());

        Mail::assertQueued(AlertTriggeredMail::class, function (AlertTriggeredMail $mail): bool {
            return $mail->hasTo('ada@example.com')
                && $mail->currentPrice === '2700'
                && $mail->currency === 'USD'
                && $mail->queue === 'mail';
        });

        $this->assertModelMissing($alert);
    }

    public function test_it_leaves_alerts_untouched_when_the_price_does_not_cross(): void
    {
        Mail::fake();

        $alert = Alert::factory()->create([
            'target_price' => '3000.00000000',
            'direction' => 'above',
        ]);

        DeliverAlertChunk::dispatch('2700', 'USD', CarbonImmutable::now());

        Mail::assertNothingQueued();
        $this->assertModelExists($alert);
    }

    public function test_running_twice_sends_the_email_once(): void
    {
        Mail::fake();

        Alert::factory()->create([
            'target_price' => '2800.00000000',
            'direction' => 'below',
        ]);

        DeliverAlertChunk::dispatch('2700', 'USD', CarbonImmutable::now());
        DeliverAlertChunk::dispatch('2700', 'USD', CarbonImmutable::now());

        Mail::assertQueued(AlertTriggeredMail::class, 1);
        $this->assertDatabaseCount('alerts', 0);
    }

    public function test_a_full_chunk_dispatches_the_next_chunk(): void
    {
        Mail::fake();
        Queue::fake();
        config(['alerts.claim_batch' => 2]);
        $fetchedAt = CarbonImmutable::now();

        Alert::factory()->count(3)->create([
            'target_price' => '2600.00000000',
            'direction' => 'above',
        ]);

        (new DeliverAlertChunk('2700', 'USD', $fetchedAt))->handle(app(AlertIndex::class));

        Mail::assertQueued(AlertTriggeredMail::class, 2);
        Queue::assertPushedOn('alerts', DeliverAlertChunk::class, fn (DeliverAlertChunk $job): bool => $job->price === '2700'
            && $job->currency === 'USD'
            && $job->fetchedAt->equalTo($fetchedAt));
    }

    public function test_a_partial_chunk_ends_the_chain(): void
    {
        Mail::fake();
        Queue::fake();
        config(['alerts.claim_batch' => 2]);

        Alert::factory()->create([
            'target_price' => '2600.00000000',
            'direction' => 'above',
        ]);

        (new DeliverAlertChunk('2700', 'USD', CarbonImmutable::now()))->handle(app(AlertIndex::class));

        Queue::assertNotPushed(DeliverAlertChunk::class);
    }

    public function test_the_chain_delivers_every_crossed_alert(): void
    {
        Mail::fake();
        config(['alerts.claim_batch' => 2]);

        Alert::factory()->count(5)->create([
            'target_price' => '2600.00000000',
            'direction' => 'above',
        ]);

        ProcessPriceChange::dispatch('2700', 'USD', CarbonImmutable::now());

        Mail::assertQueued(AlertTriggeredMail::class, 5);
        $this->assertDatabaseCount('alerts', 0);
    }

    public function test_a_price_change_fans_out_to_the_configured_number_of_workers(): void
    {
        Queue::fake();
        config(['alerts.claim_workers' => 3]);
        $fetchedAt = CarbonImmutable::now();
        (new ProcessPriceChange('2700', 'USD', $fetchedAt))->handle();
        Queue::assertPushedOn('alerts', DeliverAlertChunk::class);
        Queue::assertPushed(DeliverAlertChunk::class, 3);
        Queue::assertPushed(DeliverAlertChunk::class, fn (DeliverAlertChunk $job): bool => $job->fetchedAt->equalTo($fetchedAt));
    }

    public function test_a_stale_price_does_not_trigger_an_alert_created_after_it(): void
    {
        Mail::fake();
        $this->travelTo(CarbonImmutable::parse('2026-01-01 12:00:00'));
        $staleFetchedAt = CarbonImmutable::now();
        $this->travel(5)->seconds();
        $alert = Alert::factory()->create([
            'target_price' => '2650.00000000',
            'direction' => 'below',
        ]);
        DeliverAlertChunk::dispatch('2600', 'USD', $staleFetchedAt);
        Mail::assertNothingQueued();
        $this->assertModelExists($alert);
    }
}
