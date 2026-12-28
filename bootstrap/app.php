<?php

use App\Http\Middleware\RememberCoupon;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\StoreLanguage;
use App\Support\Tracking;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // /en/... is the store in English (docs/15-pre-launch.md, part 54).
        $middleware->prepend(StoreLanguage::class);
        // nosniff, frame, referrer and HSTS headers everywhere (docs/09-security.md, part 4.1).
        $middleware->append(SecurityHeaders::class);
        // A ?coupon= link keeps its code for checkout (docs/15-pre-launch.md, part 21.5).
        $middleware->web(append: [RememberCoupon::class]);
        // The consent choice is written and read by JavaScript (docs/15-pre-launch.md, part 22.3).
        $middleware->encryptCookies(except: [Tracking::COOKIE]);
        // Everyone signs in from /login (docs/12-accounts.md, parts 9 and 9.1, D-202).
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => match (true) {
            $request->is('admin', 'admin/*') => route('admin.home'),
            $request->is('merchant', 'merchant/*') => route('merchant.home'),
            default => route('account'),
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
