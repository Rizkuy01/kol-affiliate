<?php

use App\Domain\Setting\ErrorRecorder;
use App\Http\Middleware\EnsureTalentIsLinked;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RedirectToHttps;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [
            __DIR__.'/../routes/web.php',
            __DIR__.'/../routes/internal.php',
            __DIR__.'/../routes/portal.php',
        ],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Aplikasi berjalan di belakang reverse proxy (Nginx) di server; skema asli dari X-Forwarded-Proto.
        $middleware->trustProxies(at: '*');
        $middleware->append(RedirectToHttps::class);

        $middleware->web(append: [
            EnsureUserIsActive::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'talent.linked' => EnsureTalentIsLinked::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn ($request) => $request->user()->homeUrl());
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Error yang dilaporkan (bukan 403/404/validasi) dicatat untuk Pengaturan → Sistem.
        $exceptions->report(function (Throwable $e) {
            app(ErrorRecorder::class)->record($e);
        });

        // Halaman error bergaya aplikasi untuk kunjungan browser. Saat debug aktif, error 5xx
        // tetap memakai halaman debug Laravel agar developer melihat detailnya.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();

            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return $response;
            }

            if ($status === 419) {
                return back()->with('error', 'Sesi halaman sudah berakhir. Silakan ulangi tindakan Anda.');
            }

            if (! in_array($status, [403, 404, 429, 500, 503], true) || ($status >= 500 && config('app.debug'))) {
                return $response;
            }

            return Inertia::render('error', [
                'status' => $status,
                'reference' => $status >= 500 ? ErrorRecorder::reference($e) : null,
                'home' => $request->user()?->homeUrl() ?? route('login'),
            ])->toResponse($request)->setStatusCode($status);
        });
    })->create();
