<?php

namespace App\Modules\Notifications\DTOs;

final readonly class EmailMessage
{
    public function __construct(
        public string $recipient,
        public string $subject,
        public string $body,
    ) {
        if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException(
                'Invalid email recipient.'
            );
        }

        if (trim($subject) === '') {
            throw new \InvalidArgumentException(
                'Email subject cannot be empty.'
            );
        }

        if (trim($body) === '') {
            throw new \InvalidArgumentException(
                'Email body cannot be empty.'
            );
        }
    }
}
