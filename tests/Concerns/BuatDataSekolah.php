<?php

namespace Tests\Concerns;

use App\Models\Jadwal;
use App\Models\JadwalPiket;
use App\Models\Mapel;
use App\Models\Rombel;
use App\Models\RombelSiswa;
use App\Models\Siswa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Pembuat data contoh untuk tes (tanpa memakai data siswa sungguhan).
 */
trait BuatDataSekolah
{
    protected int $urutNomor = 0;

    protected function sekarangSenin(): void
    {
        // Senin, 23 November 2026, 06.30 WIB
        Carbon::setTestNow(Carbon::parse('2026-11-23 06:30:00', 'Asia/Jakarta'));
    }

    protected function sekarangJumat(): void
    {
        // Jumat, 27 November 2026, 06.30 WIB
        Carbon::setTestNow(Carbon::parse('2026-11-27 06:30:00', 'Asia/Jakarta'));
    }

    protected function buatUser(string $role = 'guru_mapel', array $lain = []): User
    {
        $n = ++$this->urutNomor;

        return User::create(array_merge([
            'nama' => "Pengguna Uji {$n}",
            'email' => "uji{$n}@contoh.test",
            'password' => Hash::make('password-uji-123'),
            'role' => $role,
        ], $lain));
    }

    protected function buatRombel(string $kode = '7A'): Rombel
    {
        return Rombel::create([
            'kode' => $kode, 'nama' => "Kelas {$kode}", 'tingkat' => 7, 'jenis' => 'utama',
        ]);
    }

    protected function buatSiswa(?Rombel $rombel = null): Siswa
    {
        $n = ++$this->urutNomor;
        $siswa = Siswa::create([
            'nis' => "NIS-UJI-{$n}", 'nama' => "Siswa Uji {$n}", 'jenis_kelamin' => 'L',
        ]);

        if ($rombel) {
            RombelSiswa::create(['siswa_id' => $siswa->id, 'rombel_id' => $rombel->id, 'tahun_ajaran' => '2026/2027']);
        }

        return $siswa;
    }

    protected function buatJadwal(User $guru, Rombel $rombel, string $hari = 'Senin', string $mulai = '07:00:00'): Jadwal
    {
        $mapel = Mapel::firstOrCreate(['kode' => '[X]'], ['nama' => 'Mapel Uji', 'kategori' => 'wajib']);

        return Jadwal::create([
            'hari' => $hari, 'jam_ke' => 1, 'waktu_mulai' => $mulai, 'waktu_selesai' => '07:40:00',
            'rombel_id' => $rombel->id, 'mapel_id' => $mapel->id, 'guru_id' => $guru->id, 'jenis' => 'intrakurikuler',
        ]);
    }

    protected function jadikanPiket(User $guru, string $hari = 'Senin'): void
    {
        JadwalPiket::create(['hari' => $hari, 'guru_id' => $guru->id, 'urutan' => 1]);
    }

    protected function jadikanPembinaBtq(User $guru, array $anggota = []): int
    {
        $id = DB::table('kelompok_btq')->insertGetId([
            'nama_kelompok' => 'Kelompok Uji', 'pembina_id' => $guru->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach ($anggota as $siswa) {
            DB::table('anggota_kelompok_btq')->insert([
                'kelompok_btq_id' => $id, 'siswa_id' => $siswa->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return $id;
    }
}
