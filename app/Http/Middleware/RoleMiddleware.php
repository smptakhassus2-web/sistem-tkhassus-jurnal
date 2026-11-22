<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pembatas akses berdasarkan peran.
 *
 * Contoh pemakaian di routes/web.php:
 *   ->middleware('role:admin,kepsek,waka')
 *
 * Kata kunci khusus:
 *   "pemantau" = admin, kepsek, waka, waka_kesiswaan (melihat rekap & monitoring)
 *   "staf"     = semua pegawai sekolah (semua peran kecuali wali_murid)
 */
class RoleMiddleware
{
    public const PEMANTAU = ['admin', 'kepsek', 'waka', 'waka_kesiswaan'];

    public const STAF = ['admin', 'kepsek', 'waka', 'waka_kesiswaan', 'guru_mapel', 'guru_tahfidz', 'wali_kelas'];

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Belum login -> arahkan ke halaman login.
        if (! $user) {
            return redirect()->guest(route('login'));
        }

        $diizinkan = [];
        foreach ($roles as $role) {
            $diizinkan = array_merge($diizinkan, match ($role) {
                'pemantau' => self::PEMANTAU,
                'staf'     => self::STAF,
                default    => [$role],
            });
        }

        if (! in_array($user->role, $diizinkan, true)) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk membuka halaman ini.');
        }

        return $next($request);
    }
}
