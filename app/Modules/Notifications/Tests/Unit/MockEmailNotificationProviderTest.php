<?php

namespace App\Modules\Notifications\Tests\Unit;

use App\Modules\Notifications\DTOs\EmailMessage;
use App\Modules\Notifications\Providers\MockEmailNotificationProvider;
use PHPUnit\Framework\TestCase;

final class MockEmailNotificationProviderTest extends TestCase
{
    public function test_it_stores_sent_email_messages(): void
    {
        $provider = new MockEmailNotificationProvider();

        $message = new EmailMessage(
            recipient: 'user@example.com',
            subject: 'Gold Price Alert',
            body: 'Gold price reached your target.'
        );

        $provider->send($message);

        $sentMessages = $provider->sentMessages();

        self::assertCount(1, $sentMessages);
        self::assertSame($message, $sentMessages[0]);
    }

    public function test_it_returns_empty_array_when_no_email_was_sent(): void
    {
        $provider = new MockEmailNotificationProvider();

        self::assertSame([], $provider->sentMessages());
    }

    public function test_it_stores_multiple_email_messages(): void
    {
        $provider = new MockEmailNotificationProvider();

        $firstMessage = new EmailMessage(
            'first@example.com',
            'First Alert',
            'First message.'
        );

        $secondMessage = new EmailMessage(
            'second@example.com',
            'Second Alert',
            'Second message.'
        );

        $provider->send($firstMessage);
        $provider->send($secondMessage);

        self::assertCount(2, $provider->sentMessages());
        self::assertSame(
            [$firstMessage, $secondMessage],
            $provider->sentMessages()
        );
    }

    public function test_it_rejects_invalid_email_recipient(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new EmailMessage(
            'invalid-email',
            'Gold Alert',
            'Gold price reached target.'
        );
    }

    public function test_it_rejects_empty_subject(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new EmailMessage(
            'user@example.com',
            '   ',
            'Gold price reached target.'
        );
    }

    public function test_it_rejects_empty_body(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new EmailMessage(
            'user@example.com',
            'Gold Alert',
            '   '
        );
    }
}
