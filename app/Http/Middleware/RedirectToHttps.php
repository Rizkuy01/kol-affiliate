<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * NFR-SEC-01: bila APP_URL memakai https, permintaan HTTP dialihkan ke HTTPS.
 * Lokal (APP_URL http://...) tidak terpengaruh. Di belakang reverse proxy, skema
 * asli dibaca dari X-Forwarded-Proto (lihat trustProxies di bootstrap/app.php).
 */
class RedirectToHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isSecure() && Str::startsWith((string) config('app.url'), 'https://') && ! app()->environment('local', 'testing')) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
