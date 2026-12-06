<?php

namespace App\Payments;

use App\Support\Amount;
use App\Support\Currency;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The Moyasar API (D-140, docs/07-payments-shipping.md, parts 3, 4 and 7).
 * The secret key stays on the server; the page gets the publishable key only.
 * Amounts go in halalas.
 */
class Moyasar
{
    public const GATEWAY = 'moyasar';

    public const CURRENCY = 'SAR';

    /** Card shows at checkout only when it can work (part 3). */
    public static function available(): bool
    {
        if (! config('services.moyasar.publishable_key') || ! config('services.moyasar.secret_key')) {
            return false;
        }
        if (Currency::code() !== self::CURRENCY) {
            return false;
        }
        // A real key never works on local or staging.
        if (self::live() && ! app()->environment('production')) {
            Log::error('Moyasar live keys are set outside production; card payments are off.');

            return false;
        }

        return true;
    }

    /** True for live keys, false for test keys. */
    public static function live(): bool
    {
        return str_starts_with((string) config('services.moyasar.secret_key'), 'sk_live_')
            || str_starts_with((string) config('services.moyasar.publishable_key'), 'pk_live_');
    }

    /** Stored amount ("171.350") to halalas (17135). */
    public static function toHalalas(string $amount): int
    {
        return intdiv(Amount::milli($amount), 10);
    }

    /** Halalas (17135) to a stored amount ("171.350"). */
    public static function fromHalalas(int $halalas): string
    {
        return Amount::stored($halalas * 10);
    }

    public function fetch(string $id): GatewayPayment
    {
        $response = $this->http()->get('/payments/'.rawurlencode($id))->throw();

        return GatewayPayment::from($response->json());
    }

    /** Sends money back; the amount in halalas. */
    public function refund(string $id, int $halalas): GatewayPayment
    {
        $response = $this->http()->post('/payments/'.rawurlencode($id).'/refund', ['amount' => $halalas])->throw();

        return GatewayPayment::from($response->json());
    }

    /** Answers the code Moyasar sends to a new webhook, so it starts getting events. */
    public function verifyWebhook(string $webhookId, string $code): void
    {
        $this->http()->post('/webhooks/'.rawurlencode($webhookId).'/verify', ['code' => $code])->throw();
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl((string) config('services.moyasar.url'))
            ->withBasicAuth((string) config('services.moyasar.secret_key'), '')
            ->acceptJson()
            ->asJson()
            ->timeout(15);
    }
}
