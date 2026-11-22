<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menambahkan header keamanan dasar pada setiap respons.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // GPS dipakai pada form jurnal; kamera dan mikrofon tidak dipakai.
        $response->headers->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=()');

        // Halaman setelah login tidak boleh disimpan di cache browser,
        // supaya tombol "Kembali" setelah keluar tidak menampilkan data lagi.
        if ($request->user()) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
