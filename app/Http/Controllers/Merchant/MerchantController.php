<?php

namespace App\Http\Controllers\Merchant;

use App\Enums\MerchantStatus;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Merchant pages around sign-in (docs/12-accounts.md, parts 2, 4 and 5). */
class MerchantController extends Controller
{
    public function status(Request $request): View|RedirectResponse
    {
        $merchant = $request->user('merchant')->merchant;
        if ($merchant->status === MerchantStatus::Approved) {
            return redirect()->route('merchant.home');
        }

        return view('panel.merchant.status', ['merchant' => $merchant]);
    }

    public function edit(Request $request): View|RedirectResponse
    {
        if ($request->user('merchant')->merchant->status !== MerchantStatus::Rejected) {
            return redirect()->route('merchant.status');
        }

        return view('panel.merchant.page', ['title' => 'panel.merchant.resubmit_title', 'component' => 'merchant.register', 'params' => ['resubmit' => true]]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('merchant')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /** The new-password page from the emailed link (docs/14-egypt.md, part 3). */
    public function reset(string $token): View
    {
        return view('panel.merchant.page', [
            'title' => 'panel.merchant.reset.title',
            'component' => 'merchant.reset-password',
            'params' => ['token' => $token],
        ]);
    }
}
