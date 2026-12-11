<?php

namespace App\Http\Middleware;

use App\Enums\MerchantStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps merchant accounts on the right page (docs/12-accounts.md, part 5):
 * staff with a first password go to change it (D-089), and every account of a
 * store that is not approved goes to the status page (D-086).
 */
class EnsureMerchantReady
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('merchant');

        if ($user->must_change_password && ! $request->routeIs('merchant.password')) {
            return redirect()->route('merchant.password');
        }

        if ($user->merchant->status !== MerchantStatus::Approved
            && ! $request->routeIs('merchant.status', 'merchant.status.edit', 'merchant.password', 'merchant.notifications', 'merchant.notifications.open')) {
            return redirect()->route('merchant.status');
        }

        return $next($request);
    }
}
