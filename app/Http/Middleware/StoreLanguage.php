<?php

namespace App\Http\Middleware;

use App\Support\Language;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * /en/products is the products page in English (docs/15-pre-launch.md, part 54, D-539). The language is taken off
 * the address before routing, so every route, name and check in the store stays one and the same for both languages.
 * It runs first, so a page that does not exist gets its "not found" in the right language too.
 */
class StoreLanguage
{
    /** What has no English copy: /en before it is not a page. */
    private const NOT = '~^/en/(?:admin|merchant|livewire[^/]*|en|up|sitemap\.xml|robots\.txt|auth/google/callback)(?:[/?]|$)~';

    public function handle(Request $request, Closure $next): Response
    {
        $address = $request->getRequestUri();
        if (! preg_match('~^/en(?=[/?]|$)~', $address) || preg_match(self::NOT, $address)) {
            return $next($request);
        }

        $rest = substr($address, 3);
        $request = $request->duplicate(server: ['REQUEST_URI' => str_starts_with($rest, '/') ? $rest : '/'.$rest] + $request->server->all());
        app()->instance('request', $request);

        // The page is written by the time it comes back, so what runs after it is Arabic again.
        return Language::in(Language::ENGLISH, fn () => $next($request));
    }
}
