<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Siswa;
use App\Models\PesertaTahfidz;

class PesertaTahfidzSeeder extends Seeder
{
    public function run(): void
    {
        // Daftar 20 Peserta Program Tahfidz sesuai data Bapak
        $berkas = database_path('data-pribadi/peserta_tahfidz.php');
        if (! file_exists($berkas)) {
            $this->command->warn('Berkas peserta tahfidz tidak ditemukan: database/data-pribadi/peserta_tahfidz.php. Seeder dilewati.');
            return;
        }
        $daftarPeserta = require $berkas;

        $berhasil = 0;
        $gagal = 0;

        foreach ($daftarPeserta as $nama) {
            // Cari siswa berdasarkan nama
            $siswa = Siswa::where('nama', $nama)->first();
            
            if ($siswa) {
                PesertaTahfidz::updateOrCreate(
                    ['siswa_id' => $siswa->id],
                    ['siswa_id' => $siswa->id]
                );
                $berhasil++;
            } else {
                $this->command->warn("⚠️ Siswa tidak ditemukan: {$nama}");
                $gagal++;
            }
        }

        $this->command->info("✅ Berhasil mendaftarkan {$berhasil} peserta Tahfidz. Gagal: {$gagal}");
    }
}