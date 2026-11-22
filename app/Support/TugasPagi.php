<?php

namespace App\Support;

use App\Models\JadwalPiket;
use App\Models\KelompokBtq;
use App\Models\User;

/**
 * Aturan tunggal: siapa yang boleh mengisi absensi kegiatan pagi (piket / BTQ / tahfidz)
 * pada hari ini. Dipakai oleh controller supaya aturan di halaman dan di
 * penyimpanan data selalu sama.
 */
class TugasPagi
{
    public const TIPE = ['piket', 'btq', 'tahfidz'];

    /** Guru yang boleh mengelola program Tahfidz. */
    public static function guruTahfidz(User $user): bool
    {
        // Catatan: pengecekan nama "Miftahul" dipertahankan sementara agar akun yang
        // sudah berjalan tidak kehilangan akses. Akan diganti dengan penugasan di Paket B.
        return $user->role === 'guru_tahfidz'
            || KelompokBtq::where('pembina_id', $user->id)->exists()
            || str_contains((string) $user->nama, 'Miftahul');
    }

    /** Daftar tipe absensi pagi yang boleh diisi user pada hari tertentu. */
    public static function tipeBoleh(User $user, string $hari): array
    {
        $boleh = [];

        if (JadwalPiket::where('hari', $hari)->where('guru_id', $user->id)->exists()) {
            $boleh[] = 'piket';
        }

        if ($hari === 'Jumat' && KelompokBtq::where('pembina_id', $user->id)->exists()) {
            $boleh[] = 'btq';
        }

        if (in_array($hari, ['Rabu', 'Kamis', 'Jumat'], true) && self::guruTahfidz($user)) {
            $boleh[] = 'tahfidz';
        }

        return $boleh;
    }
}
