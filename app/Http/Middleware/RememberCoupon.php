<?php

namespace App\Http\Middleware;

use App\Models\Coupon;
use App\Orders\Coupons;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A store link with ?coupon=WELCOME10 keeps the code in the session; checkout applies it in the review
 * step (docs/15-pre-launch.md, part 21.5). Only the code's shape is checked here, so a link says nothing
 * about whether a code exists.
 */
class RememberCoupon
{
    public function handle(Request $request, Closure $next): Response
    {
        $code = $request->query('coupon');
        if (is_string($code) && $request->hasSession()) {
            $code = Coupons::normalize($code);
            if (preg_match(Coupon::CODE, $code)) {
                $request->session()->put(Coupons::SESSION, $code);
            }
        }

        return $next($request);
    }
}
