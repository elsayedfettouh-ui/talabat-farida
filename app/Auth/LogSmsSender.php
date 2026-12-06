<?php

namespace App\Auth;

use Illuminate\Support\Facades\Log;

/**
 * Writes the message to the application log on local and staging (D-080). On production
 * the number and the text (which can hold a sign-in code) are left out (docs/09-security.md, item 16).
 */
final class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        if (app()->isProduction()) {
            Log::warning('SMS not sent: SMS_DRIVER=log.');

            return;
        }

        Log::info("SMS {$phone}: {$message}");
    }
}
