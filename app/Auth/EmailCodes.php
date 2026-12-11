<?php

namespace App\Auth;

use App\Mail\StoreMessage;
use App\Models\EmailCode;
use Closure;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * One-time codes sent by email (docs/14-egypt.md, part 3, D-224): 4 digits, valid 5 minutes,
 * 5 tries, a new one after 30 seconds. Codes are stored hashed. Sent at once, not queued,
 * so a failure shows on the page.
 */
final class EmailCodes
{
    public const LENGTH = 4;

    public const TTL_MINUTES = 5;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_AFTER = 30;

    /** Confirming the email when a merchant signs up. */
    public const MERCHANT_REGISTER = 'merchant_register';

    /** Confirming a new sign-in email from the account page. */
    public const EMAIL_CHANGE = 'email_change';

    private static ?Closure $generator = null;

    /** Tests fix the code with this; pass null to go back to random codes. */
    public static function generateUsing(?Closure $generator): void
    {
        self::$generator = $generator;
    }

    /**
     * Seconds left before another code may be sent; 0 when sent now.
     *
     * @throws CodeNotSent when the mail server did not take it.
     */
    public function send(string $email, string $purpose): int
    {
        $email = mb_strtolower($email);
        $last = $this->latest($email, $purpose);
        if ($last) {
            $left = self::RESEND_AFTER - (int) $last->created_at->diffInSeconds(now(), true);
            if ($left > 0) {
                return $left;
            }
        }

        EmailCode::query()->where('email', $email)->where('purpose', $purpose)->delete();

        $code = self::$generator
            ? (string) (self::$generator)()
            : str_pad((string) random_int(0, 10 ** self::LENGTH - 1), self::LENGTH, '0', STR_PAD_LEFT);

        $row = EmailCode::create([
            'email' => $email,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        try {
            Mail::to($email)->send(new StoreMessage(
                __('mail.code.'.$purpose.'.title'),
                [__('mail.code.'.$purpose.'.text', ['code' => $code]), __('mail.code.ignore')],
            ));
        } catch (Throwable $e) {
            // Nothing reached the inbox: forget the code, so "resend" works at once.
            $row->delete();
            Log::error('Email code not sent: '.$e->getMessage());

            throw new CodeNotSent(__('merchant.code.not_sent'), previous: $e);
        }

        return 0;
    }

    public function verify(string $email, string $purpose, string $code): CodeResult
    {
        $row = $this->latest(mb_strtolower($email), $purpose);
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

    private function latest(string $email, string $purpose): ?EmailCode
    {
        return EmailCode::query()->where('email', $email)->where('purpose', $purpose)->latest('id')->first();
    }
}
