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
        // Alias middleware yang dipakai di routes/web.php
        $middleware->alias([
            'admin.only' => \App\Middleware\AdminOnlyMiddleware::class,
            'role'       => \App\Http\Middleware\RoleMiddleware::class,
        ]);

        // Aplikasi berjalan di belakang Cloudflare Tunnel: percayai header proxy
        // agar alamat IP pengunjung dan https terbaca benar.
        $middleware->trustProxies(at: '*');

        // Header keamanan untuk semua halaman web.
        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();