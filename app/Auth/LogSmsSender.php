<?php

namespace App\Auth;

use Illuminate\Support\Facades\Log;

/** Writes the message to the application log (storage/logs/laravel.log) on local and staging (D-080). */
final class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::info("SMS {$phone}: {$message}");
    }
}
