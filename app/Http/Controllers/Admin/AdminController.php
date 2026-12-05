<?php

namespace App\Http\Controllers\Admin;

use App\Auth\AdminPending;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Super admin pages around sign-in (docs/12-accounts.md, part 6). */
class AdminController extends Controller
{
    public function home(): View
    {
        return view('panel.admin.home');
    }

    public function setup(): View|RedirectResponse
    {
        $admin = AdminPending::get();
        if (! $admin || $admin->hasTwoFactor()) {
            return redirect()->route('admin.login');
        }

        return view('panel.admin.page', ['title' => 'panel.admin.setup_title', 'component' => 'admin.two-factor-setup']);
    }

    public function challenge(): View|RedirectResponse
    {
        $admin = AdminPending::get();
        if (! $admin) {
            return redirect()->route('admin.login');
        }
        if (! $admin->hasTwoFactor()) {
            return redirect()->route('admin.two-factor.setup');
        }

        return view('panel.admin.page', ['title' => 'panel.admin.challenge_title', 'component' => 'admin.two-factor-challenge']);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
