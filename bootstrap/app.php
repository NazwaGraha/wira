<?php

use App\Http\Middleware\CheckBackofficeRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->append(SecurityHeaders::class);
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('juri*') || $request->routeIs('jury.*')) {
                return route('jury.login');
            }

            return route('admin.login');
        });
        $middleware->validateCsrfTokens(except: [
            'api/*',
        ]);
        $middleware->alias([
            'backoffice.role' => CheckBackofficeRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Ramah HP jadul & browser lama (UC Browser / Opera Mini / bfcache):
        // Jika POST login terkena 419 (CSRF basi dari cache browser), otomatis muat ulang halaman login dengan token baru.
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi halaman telah kedaluwarsa (419). Silakan muat ulang halaman.',
                ], 419);
            }

            if ($request->is('juri/login') || $request->is('juri/*')) {
                return redirect()->route('jury.login')
                    ->with('info', 'Sesi halaman login sudah diperbarui otomatis. Silakan tekan Masuk sekali lagi.');
            }

            if ($request->is('parkir/login') || $request->is('parkir/*')) {
                return redirect()->route('parking.login')
                    ->with('warning', 'Sesi halaman login sudah diperbarui otomatis. Silakan tekan Masuk sekali lagi.');
            }

            if ($request->is('admin/login') || $request->is('admin/*')) {
                return redirect()->route('admin.login')
                    ->with('error', 'Sesi halaman login sudah diperbarui otomatis. Silakan tekan Masuk sekali lagi.');
            }

            return null;
        });
    })->create();
