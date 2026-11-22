<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Siswa;
use App\Models\Rombel;
use App\Models\RombelSiswa;

class SiswaSeeder extends Seeder
{
    public function run(): void
    {
        // Format: [Nama, NIPD, JK, NISN, Kelas, Tempat Lahir, Tanggal Lahir (Y-m-d), Alamat, RT, RW, Dusun, Kelurahan, Kecamatan, Kabupaten, Provinsi, Kode Pos]
        $berkas = database_path('data-pribadi/siswa.php');
        if (! file_exists($berkas)) {
            $this->command->warn('Berkas data siswa tidak ditemukan: database/data-pribadi/siswa.php. Seeder dilewati.');
            return;
        }
        $siswaData = require $berkas;

        $countSiswa = 0;
        $countRombel = 0;

                foreach ($siswaData as $data) {
            // 1. Simpan atau Update Data Siswa Lengkap
            $siswa = Siswa::updateOrCreate(
                ['nisn' => $data[3]], 
                [
                    'nipd' => $data[1],
                    'nama' => $data[0],
                    'jenis_kelamin' => $data[2],
                    'tempat_lahir' => $data[5],
                    'tanggal_lahir' => $data[6],
                    'alamat' => $data[7],
                    'rt' => $data[8],
                    'rw' => $data[9],
                    'dusun' => $data[10],
                    'kelurahan' => $data[11],
                    'kecamatan' => $data[12],
                    'kabupaten' => $data[13],
                    'provinsi' => $data[14],
                    'kode_pos' => $data[15],
                ]
            );
            $countSiswa++;

            // 2. PERBAIKAN: Mapping Kelas dari Excel (Romawi) ke Database (Angka)
            $mapKelas = [
                'VII A' => '7A', 'VII B' => '7B',
                'VIII A' => '8A', 'VIII B' => '8B',
                'IX A' => '9A', 'IX B' => '9B',
            ];
            $dbKelasCode = $mapKelas[$data[4]] ?? $data[4];
            
            $rombel = Rombel::where('kode', $dbKelasCode)->first();
            if ($rombel) {
                RombelSiswa::updateOrCreate(
                    ['siswa_id' => $siswa->id, 'rombel_id' => $rombel->id],
                    ['tahun_ajaran' => '2026/2027']
                );
                $countRombel++;
            }
        }
        $this->command->info("✅ Berhasil memasukkan {$countSiswa} data siswa lengkap dan {$countRombel} relasi ke rombel.");
    }
}