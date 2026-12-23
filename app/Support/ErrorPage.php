<?php

namespace App\Support;

use App\Enums\MerchantStatus;
use App\Http\Middleware\AdminCan;
use App\Http\Middleware\MerchantCan;
use Illuminate\Http\Request;

/**
 * What an error page shows, by where it happened (docs/10-testing.md, BUG-006, D-172):
 * the store frame in the store, and the panel frame with its menu in /merchant and /admin.
 * Server errors (5xx) use the plain panel frame, which needs no database.
 */
final class ErrorPage
{
    /**
     * @return array{code: int, title: string, text: string, back: string, backLabel: string, store: bool, area: string, nav: bool|string, logout: ?string}
     */
    public static function for(int $code, Request $request): array
    {
        $where = $request->is('merchant', 'merchant/*') ? 'merchant' : ($request->is('admin', 'admin/*') ? 'admin' : 'store');
        $words = __('errors.codes')[$code] ?? __($code >= 500 ? 'errors.other_5xx' : 'errors.other_4xx');
        $page = [
            'code' => $code, 'title' => $words['title'], 'text' => $words['text'],
            'back' => route('home'), 'backLabel' => __('errors.home'),
            'store' => $where === 'store' && $code < 500, 'area' => '', 'nav' => false, 'logout' => null,
        ];
        if ($where === 'store') {
            return $page;
        }

        $page['area'] = __('panel.'.$where.'.area');
        $page['back'] = route($where.'.home');
        $page['backLabel'] = __('errors.panel_home');

        // The menu and sign-out need the session, which a 404 before routing does not have.
        $signedIn = $code < 500 && $request->hasSession() ? $request->user($where) : null;
        if ($where === 'merchant' && $signedIn?->merchant?->status === MerchantStatus::Approved) {
            $page['nav'] = 'merchant';
            $page['logout'] = route('merchant.logout');
            if ($code === 403 && ($need = self::need($request, MerchantCan::class))) {
                $page['text'] = $need === 'primary' ? __('errors.merchant_primary')
                    : __('errors.merchant_need', ['what' => __('admin.permissions.'.$need)]);
            }
        } elseif ($where === 'admin' && $signedIn) {
            // The menu only for an account the panel is open to (docs/08-admin.md, part 6.1, D-509).
            $page['nav'] = $signedIn->ready();
            $page['logout'] = route('admin.logout');
            if ($code === 403 && ($need = self::need($request, AdminCan::class))) {
                $page['text'] = $need === 'primary' ? __('errors.admin_primary')
                    : __('errors.admin_need', ['what' => __('admin.staff.areas.'.$need)]);
            }
        }

        return $page;
    }

    /** The permission the panel page asked for, from its MerchantCan or AdminCan middleware. */
    private static function need(Request $request, string $class): ?string
    {
        $prefix = $class.':';
        foreach ($request->route()?->gatherMiddleware() ?? [] as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, $prefix)) {
                return substr($middleware, strlen($prefix));
            }
        }

        return null;
    }
}
