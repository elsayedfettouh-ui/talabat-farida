<?php

namespace App\Http\Controllers;

use App\Payments\CardPayments;
use App\Payments\Moyasar;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Moyasar tells the store about payments here (docs/07-payments-shipping.md, part 4).
 * The secret token is checked first; then each event is handled once, and the payment
 * itself is read again from Moyasar. A failure answers 500 so Moyasar sends it again.
 */
class MoyasarWebhookController extends Controller
{
    private const PAYMENT_EVENTS = ['payment_paid', 'payment_failed', 'payment_refunded', 'payment_voided', 'payment_captured'];

    public function __invoke(Request $request, CardPayments $cards, Moyasar $gateway): Response
    {
        $secret = (string) config('services.moyasar.webhook_secret');
        $token = $request->input('secret_token');
        if ($secret === '' || ! is_string($token) || ! hash_equals($secret, $token)) {
            Log::warning('Moyasar webhook refused: wrong secret token.', ['ip' => $request->ip()]);

            return response('', 401);
        }

        $type = (string) $request->input('type', '');
        $data = $request->input('data');

        // A new webhook proves it reaches us by answering its code (no live flag on this event).
        if ($type === 'webhook_verification') {
            $gateway->verifyWebhook((string) ($data['webhook_id'] ?? ''), (string) ($data['verification_code'] ?? ''));
            Log::info('Moyasar webhook verified.');

            return response('ok');
        }

        if ($request->boolean('live') !== Moyasar::live()) {
            Log::warning('Moyasar webhook refused: live flag does not match the keys.');

            return response('', 401);
        }

        $eventId = (string) $request->input('id', '');
        if ($eventId === '' || strlen($eventId) > 64) {
            return response('', 422);
        }

        try {
            DB::transaction(function () use ($eventId, $type, $data, $cards) {
                DB::table('webhook_events')->insert([
                    'gateway' => Moyasar::GATEWAY, 'event_id' => $eventId, 'type' => mb_substr($type, 0, 40), 'created_at' => now(),
                ]);
                $paymentId = is_array($data) ? (string) ($data['id'] ?? '') : '';
                if (in_array($type, self::PAYMENT_EVENTS, true) && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $paymentId)) {
                    $cards->sync($paymentId);
                }
            });
        } catch (UniqueConstraintViolationException) {
            return response('ok'); // Seen before: nothing changes (part 4).
        }

        return response('ok');
    }
}
