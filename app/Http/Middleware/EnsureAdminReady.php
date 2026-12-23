<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps staff accounts of the admin panel on the right page (docs/08-admin.md, part 6.1, D-509):
 * a suspended one is signed out, and one with a first password goes to change it.
 */
class EnsureAdminReady
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user('admin');

        if ($admin->suspended_at) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('toast', __('panel.admin.suspended'));
        }

        if ($admin->must_change_password && ! $request->routeIs('admin.password', 'admin.logout')) {
            return redirect()->route('admin.password');
        }

        return $next($request);
    }
}
