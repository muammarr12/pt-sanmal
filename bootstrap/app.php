<?php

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
        // Daftar proxy dibaca dari config saat provider boot (lihat
        // AppServiceProvider::boot) karena container config belum siap di sini.

        // Batasi Host header ke host resmi aplikasi. Pola regex sudah di-escape
        // dan di-anchor di config/sanmal.php. Callback dievaluasi per request
        // sehingga config tetap tersedia.
        $middleware->trustHosts(
            at: fn (): array => [config('sanmal.trusted_host_pattern')],
            subdomains: false,
        );

        // Cookie tema ditulis plaintext oleh JS (pre-script di head.blade.php dan
        // window.sanmalTheme di app.js), jadi harus dikecualikan dari enkripsi
        // agar server bisa membacanya saat merender <html class="dark">.
        $middleware->encryptCookies(except: ['sanmal-appearance']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

    })->create();
