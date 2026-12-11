<?php

namespace App\Http\Controllers;

use App\Account\Customer;
use App\Livewire\Login;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * Buyer sign-in with Google (docs/14-egypt.md, part 2, D-223). The keys are in .env only:
 * GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_REDIRECT_URI. Without them the button
 * is hidden and these routes send back to the sign-in page.
 */
class GoogleController extends Controller
{
    public function redirect(Request $request, Customer $customer): RedirectResponse|SymfonyRedirect
    {
        if ($customer->check()) {
            return redirect()->route('account');
        }
        if (! self::configured()) {
            return redirect()->route('login')->with('google_error', __('store.login.google_off'));
        }
        $request->session()->put('google.remember', $request->boolean('remember'));

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, Customer $customer): RedirectResponse
    {
        if (! self::configured()) {
            return redirect()->route('login')->with('google_error', __('store.login.google_off'));
        }
        try {
            $user = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::warning('Google sign-in failed: '.$e->getMessage());

            return redirect()->route('login')->with('google_error', __('store.login.errors.google'));
        }

        $email = (string) $user->getEmail();
        $verified = (bool) ($user->getRaw()['email_verified'] ?? $user->getRaw()['verified_email'] ?? false);
        if ($email === '' || ! $verified || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->route('login')->with('google_error', __('store.login.errors.google_email'));
        }

        $customer->loginWithGoogle((string) $user->getId(), $email, $user->getName(), (bool) $request->session()->pull('google.remember', false));

        // Back to the store page asked for before signing in, else the account (D-198).
        $url = $request->session()->pull('url.intended');

        return redirect()->to(is_string($url) && Login::area($url) === 'store' ? $url : route('account'))
            ->with('toast', __('store.login.done'));
    }

    private static function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }
}
