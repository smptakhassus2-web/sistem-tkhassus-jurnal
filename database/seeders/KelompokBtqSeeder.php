<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Siswa;
use App\Models\KelompokBtq;
use App\Models\AnggotaKelompokBtq;

class KelompokBtqSeeder extends Seeder
{
    public function run(): void
    {
        // Data Pembina dan Anggota Kelompok BTQ (108 Siswa)
        $berkas = database_path('data-pribadi/kelompok_btq.php');
        if (! file_exists($berkas)) {
            $this->command->warn('Berkas kelompok BTQ tidak ditemukan: database/data-pribadi/kelompok_btq.php. Seeder dilewati.');
            return;
        }
        $dataKelompok = require $berkas;

        $totalSiswa = 0;
        $gagal = 0;

        foreach ($dataKelompok as $namaPembina => $daftarSiswa) {
            // Cari user pembina
            $pembina = User::where('nama', 'LIKE', "%{$namaPembina}%")->first();
            
            if (!$pembina) {
                $this->command->warn("⚠️ Pembina tidak ditemukan: {$namaPembina}");
                continue;
            }

            // Buat atau update kelompok
            $kelompok = KelompokBtq::updateOrCreate(
                ['pembina_id' => $pembina->id],
                ['nama_kelompok' => "Kelompok {$namaPembina}"]
            );

            // Masukkan anggota
            foreach ($daftarSiswa as $namaSiswa) {
                $siswa = Siswa::where('nama', $namaSiswa)->first();
                
                if ($siswa) {
                    AnggotaKelompokBtq::updateOrCreate(
                        ['siswa_id' => $siswa->id],
                        ['kelompok_btq_id' => $kelompok->id]
                    );
                    $totalSiswa++;
                } else {
                    $this->command->warn("⚠️ Siswa tidak ditemukan: {$namaSiswa}");
                    $gagal++;
                }
            }
        }

        $this->command->info("✅ Berhasil mendaftarkan {$totalSiswa} siswa ke dalam 8 kelompok BTQ. Gagal: {$gagal}");
    }
}