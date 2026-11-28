<?php

namespace Tests\Modules\Alerts\Feature;

use App\Modules\Alerts\Mail\AlertTriggeredMail;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

final class AlertTriggeredMailTest extends TestCase
{
    public function test_it_renders_the_prices_in_the_quote_currency(): void
    {
        $mail = new AlertTriggeredMail(
            alertId: 1,
            targetPrice: '2600.00000000',
            currentPrice: '2700',
            currency: 'EUR',
        );

        $mail->assertSeeInHtml('2700 EUR');
        $mail->assertSeeInHtml('2600.00000000 EUR');
        $mail->assertDontSeeInHtml('USD');
    }

    public function test_a_permanent_failure_is_logged_with_the_alert_details(): void
    {
        Log::shouldReceive('error')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                return $context['alert_id'] === 42
                    && $context['to'] === ['ada@example.com']
                    && $context['current_price'] === '2700';
            });

        (new AlertTriggeredMail(
            alertId: 42,
            targetPrice: '2600.00000000',
            currentPrice: '2700',
            currency: 'USD',
        ))->to('ada@example.com')->failed(new RuntimeException('SMTP down'));
    }
}
