<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Signs the super admin out after two hours without activity (D-090). */
class AdminIdleTimeout
{
    public const SECONDS = 2 * 60 * 60;

    public function handle(Request $request, Closure $next): Response
    {
        $seen = (int) $request->session()->get('admin.seen', 0);
        if (now()->getTimestamp() - $seen > self::SECONDS) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->guest(route('admin.login'))->with('toast', __('panel.admin.expired'));
        }

        $request->session()->put('admin.seen', now()->getTimestamp());

        return $next($request);
    }
}
