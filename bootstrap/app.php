<?php

use App\Http\Middleware\SecurityHeaders;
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
        // Moyasar posts here without a CSRF token; its secret token is checked instead (docs/07-payments-shipping.md, part 4).
        $middleware->validateCsrfTokens(except: ['webhooks/*']);
        // nosniff, frame, referrer and HSTS headers everywhere (docs/09-security.md, part 4.1).
        $middleware->append(SecurityHeaders::class);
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
