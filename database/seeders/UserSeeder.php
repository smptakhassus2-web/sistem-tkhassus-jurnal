<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            // 1. KEPALA SEKOLAH
            ['nama' => 'Abdul Bar, M.Pd.', 'email' => 'bar@smptaqdua.sch.id', 'role' => 'kepsek', 'no_hp' => '6281234567001'],
            
            // 2. ADMIN / TU
            ['nama' => 'Abdul Rohman Sholeh, S.Kom.', 'email' => 'admin@smptaqdua.sch.id', 'role' => 'admin', 'no_hp' => '6281234567009'],
            ['nama' => 'Malisa Setya Saputri, S.H.', 'email' => 'malisa@smptaqdua.sch.id', 'role' => 'admin', 'no_hp' => '6281234567011'], // Staff TU
            
            // 3. GURU MAPEL
            ['nama' => 'M. Asmaul Chusna, S. Ag.', 'email' => 'asmaul@smptaqdua.sch.id', 'role' => 'guru_mapel', 'no_hp' => '6281234567002'],
            ['nama' => 'Muh Taqiyudin, S.Pd.I., M.Pd.', 'email' => 'taqiyudin@smptaqdua.sch.id', 'role' => 'guru_mapel', 'no_hp' => '6281234567003'], // Koordinator Tahfidz
            ['nama' => 'Nur Rahmawati, S.S.', 'email' => 'nur@smptaqdua.sch.id', 'role' => 'guru_mapel', 'no_hp' => '6281234567004'],
            ['nama' => 'Ahmad Rosyem, S.Pd.', 'email' => 'rosyem@smptaqdua.sch.id', 'role' => 'guru_mapel', 'no_hp' => '6281234567005'],
            ['nama' => 'Rizki Laela Khanifah, S.Pd.', 'email' => 'rizki@smptaqdua.sch.id', 'role' => 'guru_mapel', 'no_hp' => '6281234567006'],
            ['nama' => 'Sokhibah, S.S.', 'email' => 'sokhibah@smptaqdua.sch.id', 'role' => 'guru_mapel', 'no_hp' => '6281234567007'],
            ['nama' => 'Muhamad Yasin, S.Pd.', 'email' => 'yasin@smptaqdua.sch.id', 'role' => 'guru_mapel', 'no_hp' => '6281234567008'],
            ['nama' => 'Akhmad Sholahudin, S.Pd.', 'email' => 'akhmad@smptaqdua.sch.id', 'role' => 'guru_mapel', 'no_hp' => '6281234567010'],
            ['nama' => 'Rudiantoro, S.Kom.', 'email' => 'rudiantoro@smptaqdua.sch.id', 'role' => 'guru_mapel', 'no_hp' => '6281234567012'],
            ['nama' => 'Ika Elisia, S.M.', 'email' => 'ika@smptaqdua.sch.id', 'role' => 'guru_mapel', 'no_hp' => '6281234567013'],
            ['nama' => 'Slamet Rianto, S.S.', 'email' => 'slamet@smptaqdua.sch.id', 'role' => 'guru_mapel', 'no_hp' => '6281234567014'],
            ['nama' => 'Adit Khaeruloh, S.Pd., M.Pd.', 'email' => 'adit@smptaqdua.sch.id', 'role' => 'guru_mapel', 'no_hp' => '6281234567015'],
            ['nama' => 'Tria Nurbaeti, S.Pd.', 'email' => 'tria@smptaqdua.sch.id', 'role' => 'guru_mapel', 'no_hp' => '6281234567016'],
            
            // 4. GURU TAHFIDZ (Pembina)
            ['nama' => 'Miftahul Hayat', 'email' => 'miftahul@smptaqdua.sch.id', 'role' => 'guru_tahfidz', 'no_hp' => '6281234567017'],
        ];

        // KEAMANAN: password dibuat acak untuk setiap akun BARU dan hanya ditampilkan sekali
        // di layar. Akun yang sudah ada TIDAK disentuh (password lama tetap aman).
        $huruf = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $baru = [];
        $dilewati = 0;

        foreach ($users as $user) {
            if (DB::table('users')->where('email', $user['email'])->exists()) {
                $dilewati++;
                continue;
            }

            $passwordAwal = '';
            for ($i = 0; $i < 10; $i++) {
                $passwordAwal .= $huruf[random_int(0, strlen($huruf) - 1)];
            }

            DB::table('users')->insert(array_merge($user, [
                'password' => Hash::make($passwordAwal),
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $baru[] = [$user['nama'], $user['email'], $passwordAwal];
        }

        $this->command->info('UserSeeder selesai. Akun baru: ' . count($baru) . ', sudah ada (dilewati): ' . $dilewati);

        if ($baru) {
            $this->command->warn('CATAT password awal di bawah ini. Password hanya tampil SEKALI dan tidak bisa dilihat lagi.');
            $this->command->table(['Nama', 'Email', 'Password awal'], $baru);
        }
    }
}