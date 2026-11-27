<?php

namespace Tests\Modules\Alerts\Feature;

use App\Modules\Users\Models\User;
use App\Modules\Alerts\Actions\DeliverMatchingAlerts;
use App\Modules\Alerts\Mail\AlertTriggeredMail;
use App\Modules\Alerts\Models\Alert;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class DeliverMatchingAlertsTest extends TestCase
{
    use DatabaseMigrations;

    public function test_crossing_price_queues_mail_and_deletes_the_alert(): void
    {
        Mail::fake();

        $user = User::factory()->create(['email' => 'ada@example.com']);

        $alert = Alert::factory()->create([
            'user_id' => $user->id,
            'target_price' => '2600.00000000',
            'direction' => 'above',
        ]);

        app(DeliverMatchingAlerts::class)->execute('2700');

        Mail::assertQueued(AlertTriggeredMail::class, function (AlertTriggeredMail $mail): bool {
            return $mail->hasTo('ada@example.com')
                && $mail->currentPrice === '2700';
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

        app(DeliverMatchingAlerts::class)->execute('2700');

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

        $action = app(DeliverMatchingAlerts::class);

        $action->execute('2700');
        $action->execute('2700');

        Mail::assertQueued(AlertTriggeredMail::class, 1);
        $this->assertDatabaseCount('alerts', 0);
    }

    public function test_it_keeps_claiming_until_every_crossed_alert_is_delivered(): void
    {
        Mail::fake();
        config(['alerts.claim_batch' => 2]);
        Alert::factory()->count(5)->create([
            'target_price' => '2600.00000000',
            'direction' => 'above',
        ]);
        app(DeliverMatchingAlerts::class)->execute('2700');
        Mail::assertQueued(AlertTriggeredMail::class, 5);
        $this->assertDatabaseCount('alerts', 0);
    }
}
