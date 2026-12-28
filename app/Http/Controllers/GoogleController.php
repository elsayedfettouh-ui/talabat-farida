<?php

namespace App\Http\Controllers;

use App\Account\Customer;
use App\Account\MerchantGoogle;
use App\Livewire\Login;
use App\Support\Language;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * Sign-in with Google for buyers (docs/14-egypt.md, part 2, D-223), and for merchants and
 * their staff with ?as=merchant (docs/15-pre-launch.md, part 43). The keys are in .env only:
 * GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_REDIRECT_URI. Without them the button
 * is hidden and these routes send back to the sign-in page.
 */
class GoogleController extends Controller
{
    public function redirect(Request $request, Customer $customer): RedirectResponse|SymfonyRedirect
    {
        $merchant = $request->query('as') === 'merchant';
        if ($merchant ? Auth::guard('merchant')->check() : $customer->check()) {
            return redirect()->route($merchant ? 'merchant.home' : 'account');
        }
        if (! self::configured()) {
            return self::back(__('store.login.google_off'), $merchant);
        }
        $request->session()->put('google.remember', $request->boolean('remember'));
        $request->session()->put('google.as', $merchant ? 'merchant' : 'buyer');
        // Google answers to one address, so the page's language waits here (docs/15-pre-launch.md, part 54).
        $request->session()->put('google.language', app()->getLocale());

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, Customer $customer, MerchantGoogle $merchants): RedirectResponse
    {
        // Who pressed the button: the same Google email may be a buyer and a merchant.
        $merchant = $request->session()->pull('google.as') === 'merchant';
        app()->setLocale($request->session()->pull('google.language') === Language::ENGLISH ? Language::ENGLISH : Language::ARABIC);
        $remember = (bool) $request->session()->pull('google.remember', false);
        if (! self::configured()) {
            return self::back(__('store.login.google_off'), $merchant);
        }
        try {
            $user = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::warning('Google sign-in failed: '.$e->getMessage());

            return self::back(__('store.login.errors.google'), $merchant);
        }

        $email = (string) $user->getEmail();
        $verified = (bool) ($user->getRaw()['email_verified'] ?? $user->getRaw()['verified_email'] ?? false);
        if ($email === '' || ! $verified || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return self::back(__('store.login.errors.google_email'), $merchant);
        }
        if ($merchant) {
            return $this->merchant($request, $merchants, (string) $user->getId(), mb_strtolower($email), $user->getName(), $remember);
        }

        $customer->loginWithGoogle((string) $user->getId(), $email, $user->getName(), $remember);

        // Back to the store page asked for before signing in, else the account (D-198).
        $url = $request->session()->pull('url.intended');

        return redirect()->to(is_string($url) && Login::area($url) === 'store' ? Language::here($url) : route('account'))
            ->with('toast', __('store.login.done'));
    }

    /** Into the merchant panel, or to the sign-up form when no account has this email (D-501, D-502). */
    private function merchant(Request $request, MerchantGoogle $merchants, string $id, string $email, ?string $name, bool $remember): RedirectResponse
    {
        $user = $merchants->find($id, $email);
        if (! $user) {
            $merchants->startSignUp($id, $email, $name);

            return redirect()->route('merchant.register');
        }
        if (! $merchants->login($user, $id, $email, $remember)) {
            return self::back(__('store.login.errors.google_merchant'), true);
        }
        $url = $request->session()->pull('url.intended');

        return redirect()->to(is_string($url) && Login::area($url) === 'merchant' ? $url : route('merchant.home'));
    }

    /** Back to the sign-in page, on the tab the button was pressed in. */
    private static function back(string $error, bool $merchant): RedirectResponse
    {
        return redirect()->route('login')->with('google_error', $error)->with('login.tab', $merchant ? 'email' : 'buyer');
    }

    public static function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }
}
