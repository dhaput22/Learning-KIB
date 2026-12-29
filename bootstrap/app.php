<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Form Inertia yang ditolak karena terlalu sering atau halamannya kedaluwarsa: kembali ke form
        // dengan pesan. Kunjungan GET tidak dialihkan, karena bisa berputar terus ke halaman yang sama.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $message = match ($response->getStatusCode()) {
                419 => 'Halaman terlalu lama dibuka. Coba kirim sekali lagi.',
                429 => 'Terlalu banyak percobaan. Tunggu sebentar, lalu coba lagi.',
                default => null,
            };

            if ($message === null || $request->isMethod('GET') || ! $request->header('X-Inertia')) {
                return $response;
            }

            Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

            return back(303);
        });
    })->create();
