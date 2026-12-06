<?php

namespace App\Auth;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Sends text messages through Taqnyat (D-147, docs/07-payments-shipping.md, part 9).
 * Chosen with SMS_DRIVER=taqnyat; the token and sender name are in .env only.
 */
final class TaqnyatSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        $response = Http::baseUrl((string) config('services.taqnyat.url'))
            ->withToken((string) config('services.taqnyat.token'))
            ->acceptJson()
            ->asJson()
            ->timeout(10)
            ->post('/messages', [
                'recipients' => [self::international($phone)],
                'body' => $message,
                'sender' => (string) config('services.taqnyat.sender'),
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Taqnyat refused the message: HTTP '.$response->status().' '.mb_substr((string) $response->json('message'), 0, 200));
        }
    }

    /** 0512345678 becomes 966512345678: international, without 00 or +. */
    public static function international(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        return match (true) {
            str_starts_with($digits, '966') => $digits,
            str_starts_with($digits, '05') => '966'.substr($digits, 1),
            str_starts_with($digits, '5') => '966'.$digits,
            default => $digits,
        };
    }
}
