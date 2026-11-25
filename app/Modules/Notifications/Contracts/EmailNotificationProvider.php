<?php

namespace App\Modules\Notifications\Contracts;

use App\Modules\Notifications\DTOs\EmailMessage;

interface EmailNotificationProvider
{
    public function send(EmailMessage $message): void;
}
