<?php

namespace App\Auth;

use App\Enums\CodeGuard;
use App\Models\PhoneCode;
use Closure;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * One-time sign-in codes sent by phone (D-081): 4 digits, valid 5 minutes,
 * 5 tries, a new one after 30 seconds. Codes are stored hashed.
 */
final class PhoneCodes
{
    public const LENGTH = 4;

    public const TTL_MINUTES = 5;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_AFTER = 30;

    private static ?Closure $generator = null;

    public function __construct(private readonly SmsSender $sms) {}

    /** Tests fix the code with this; pass null to go back to random codes. */
    public static function generateUsing(?Closure $generator): void
    {
        self::$generator = $generator;
    }

    /** Codes are sent by Taqnyat anywhere, or written to the log on local and staging only (D-080, docs/07-payments-shipping.md, part 9). */
    public function available(): bool
    {
        return config('services.sms.driver') === 'taqnyat' || app()->environment(['local', 'staging']);
    }

    /** Seconds left before another code may be sent; 0 when sent now. */
    public function send(string $phone, CodeGuard $guard): int
    {
        $last = $this->latest($phone, $guard);
        if ($last) {
            $left = self::RESEND_AFTER - (int) $last->created_at->diffInSeconds(now(), true);
            if ($left > 0) {
                return $left;
            }
        }

        PhoneCode::query()->where('phone', $phone)->where('guard', $guard)->delete();

        $code = self::$generator
            ? (string) (self::$generator)()
            : str_pad((string) random_int(0, 10 ** self::LENGTH - 1), self::LENGTH, '0', STR_PAD_LEFT);

        $row = PhoneCode::create([
            'phone' => $phone,
            'guard' => $guard,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        try {
            $this->sms->send($phone, __('store.login.sms', ['code' => $code]));
        } catch (Throwable $e) {
            // Nothing reached the phone: forget the code, so "resend" works at once (part 9).
            $row->delete();
            Log::error('Sign-in code not sent: '.$e->getMessage());

            throw new CodeNotSent(__('store.login.errors.not_sent'), previous: $e);
        }

        return 0;
    }

    public function verify(string $phone, CodeGuard $guard, string $code): CodeResult
    {
        $row = $this->latest($phone, $guard);
        if (! $row || $row->used_at || $row->expires_at->isPast() || $row->attempts >= self::MAX_ATTEMPTS) {
            return CodeResult::Renew;
        }

        if (Hash::check($code, $row->code_hash)) {
            $row->forceFill(['used_at' => now()])->save();

            return CodeResult::Ok;
        }

        $row->increment('attempts');

        return $row->attempts >= self::MAX_ATTEMPTS ? CodeResult::Renew : CodeResult::Wrong;
    }

    private function latest(string $phone, CodeGuard $guard): ?PhoneCode
    {
        return PhoneCode::query()->where('phone', $phone)->where('guard', $guard)->latest('id')->first();
    }
}
