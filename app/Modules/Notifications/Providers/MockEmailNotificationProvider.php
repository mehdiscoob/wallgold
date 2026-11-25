<?php

namespace App\Modules\Notifications\Providers;

use App\Modules\Notifications\Contracts\EmailNotificationProvider;
use App\Modules\Notifications\DTOs\EmailMessage;

final class MockEmailNotificationProvider implements EmailNotificationProvider
{
    /**
     * @var list<EmailMessage>
     */
    private array $sentMessages = [];

    public function send(EmailMessage $message): void
    {
        $this->sentMessages[] = $message;
    }

    /**
     * @return list<EmailMessage>
     */
    public function sentMessages(): array
    {
        return $this->sentMessages;
    }
}
