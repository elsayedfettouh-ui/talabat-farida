<?php

namespace App\Http\Middleware;

use App\Enums\MerchantPermission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A merchant panel page needs one permission (docs/13-merchant.md, part 2, D-053):
 * "products" or "store", or "primary" for the merchant's own account only.
 * Without it the page answers 403.
 */
class MerchantCan
{
    public function handle(Request $request, Closure $next, string $what): Response
    {
        abort_unless(self::allows($request->user('merchant'), $what), 403);

        return $next($request);
    }

    public static function allows($user, string $what): bool
    {
        if (! $user) {
            return false;
        }

        return $what === 'primary' ? (bool) $user->is_primary : $user->allows(MerchantPermission::from($what));
    }
}
