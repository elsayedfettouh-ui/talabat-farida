<?php

namespace App\Account;

use App\Models\MerchantUser;
use Illuminate\Support\Facades\Auth;

/**
 * Merchant and staff sign-in with Google, and the Google account a new merchant is signing
 * up with (docs/15-pre-launch.md, part 43, D-501 to D-503).
 */
final class MerchantGoogle
{
    /** Minutes a new merchant has to finish the sign-up form with the Google account. */
    public const SIGN_UP_MINUTES = 60;

    private const KEY = 'google.merchant';

    /** The account of this Google id, else the one with the same email; deleted ones too. */
    public function find(string $googleId, string $email): ?MerchantUser
    {
        return MerchantUser::withTrashed()->where('google_id', $googleId)->first()
            ?? MerchantUser::withTrashed()->where('email', $email)->first();
    }

    /**
     * Links the Google account on its first use and signs in. False for a deleted account, one
     * linked to another Google account, or an email that only looks the same to the database.
     */
    public function login(MerchantUser $user, string $googleId, string $email, bool $remember): bool
    {
        $linked = $user->google_id === $googleId;
        if ($user->trashed() || (! $linked && ($user->google_id !== null || $user->email !== $email))) {
            return false;
        }
        if (! $linked) {
            $user->forceFill(['google_id' => $googleId])->save();
        }
        $this->forget();
        Auth::guard('merchant')->login($user, $remember);
        session()->regenerate();

        return true;
    }

    /** Keeps the confirmed Google account for the sign-up form. */
    public function startSignUp(string $googleId, string $email, ?string $name): void
    {
        session()->put(self::KEY, [
            'id' => $googleId, 'email' => $email, 'name' => mb_substr((string) $name, 0, 100),
            'until' => now()->addMinutes(self::SIGN_UP_MINUTES)->getTimestamp(),
        ]);
    }

    /** @return array{id: string, email: string, name: string, until: int}|null */
    public function signUp(): ?array
    {
        $google = session(self::KEY);

        return is_array($google) && $google['until'] >= now()->getTimestamp() ? $google : null;
    }

    public function forget(): void
    {
        session()->forget(self::KEY);
    }
}
