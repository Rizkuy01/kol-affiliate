<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Portal hanya untuk akun talent yang tertaut ke data talent yang masih ada
 * (FR-PTL-11). Semua query portal memakai talent dari sini.
 */
class EnsureTalentIsLinked
{
    public function handle(Request $request, Closure $next): Response
    {
        $talent = $request->user()?->talent;

        abort_unless($talent !== null, 403, 'Akun Anda belum tertaut ke data talent. Hubungi admin.');

        $request->attributes->set('talent', $talent);

        return $next($request);
    }
}
