<?php

namespace App\Auth;

/** Sends a text message. The real provider replaces the log sender in section 07 (D-080). */
interface SmsSender
{
    public function send(string $phone, string $message): void;
}
