<?php

namespace App\Modules\Alerts\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

final class AlertTriggeredMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(
        public int $alertId,
        public string $targetPrice,
        public string $currentPrice,
        public string $currency,
    ) {
        $this->onQueue('alerts');
    }

    public function backoff(): array
    {
        return [10, 60, 180];
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your gold price alert',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.alerts.triggered',
        );
    }

    public function failed(Throwable $e): void
    {
        Log::error('Gold price alert email failed after all retries', [
            'alert_id' => $this->alertId,
            'to' => array_column($this->to, 'address'),
            'target_price' => $this->targetPrice,
            'current_price' => $this->currentPrice,
            'currency' => $this->currency,
            'exception' => $e,
        ]);
    }
}
