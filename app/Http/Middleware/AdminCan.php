<?php

namespace App\Http\Middleware;

use App\Enums\AdminPermission;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * An admin panel page needs one permission (docs/08-admin.md, part 6.1, D-509): a value of
 * AdminPermission, or "primary" for the super admin only. Without it the page answers 403.
 */
class AdminCan
{
    public function handle(Request $request, Closure $next, string $what): Response
    {
        self::check($what);

        return $next($request);
    }

    /** Whether the signed-in account may open it now. Used by pages, buttons and links alike. */
    public static function may(string $what): bool
    {
        $admin = Auth::guard('admin')->user();
        if (! $admin || ! $admin->ready()) {
            return false;
        }

        return $what === 'primary' ? (bool) $admin->is_primary : $admin->allows(AdminPermission::from($what));
    }

    public static function check(string $what): void
    {
        abort_unless(self::may($what), 403);
    }
}
