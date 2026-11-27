<?php

namespace App\Modules\Alerts\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class AlertTriggeredMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(
        public string $targetPrice,
        public string $currentPrice,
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
}
