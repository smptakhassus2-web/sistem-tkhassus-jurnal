<?php

namespace Tests\Feature;

use App\Models\AbsensiSiswa;
use App\Models\Absensi7Kaih;
use App\Models\Ceklok;
use App\Models\JurnalMengajar;
use App\Models\Tahfidz;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Concerns\BuatDataSekolah;
use Tests\TestCase;

/**
 * Memastikan guru hanya bisa mengubah data miliknya sendiri,
 * dan hanya petugas yang bertugas yang bisa mengisi absensi pagi.
 */
class KepemilikanDataTest extends TestCase
{
    use RefreshDatabase, BuatDataSekolah;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ------------------------------------------------------------ CEKLOK

    public function test_guru_bisa_ceklok_jadwal_sendiri_tepat_waktu(): void
    {
        $this->sekarangSenin(); // 06.30, jadwal mulai 07.00
        $guru = $this->buatUser();
        $jadwal = $this->buatJadwal($guru, $this->buatRombel());

        $this->actingAs($guru)->post("/guru/ceklok/{$jadwal->id}")->assertRedirect();

        $this->assertDatabaseHas('cekloks', ['jadwal_id' => $jadwal->id, 'guru_id' => $guru->id, 'status' => 'hadir']);
    }

    public function test_ceklok_setelah_jam_mulai_tercatat_terlambat(): void
    {
        $this->sekarangSenin();
        $guru = $this->buatUser();
        $jadwal = $this->buatJadwal($guru, $this->buatRombel(), 'Senin', '06:00:00');

        $this->actingAs($guru)->post("/guru/ceklok/{$jadwal->id}");

        $this->assertDatabaseHas('cekloks', ['jadwal_id' => $jadwal->id, 'status' => 'terlambat']);
    }

    public function test_guru_tidak_bisa_ceklok_jadwal_milik_guru_lain(): void
    {
        $this->sekarangSenin();
        $pemilik = $this->buatUser();
        $penyusup = $this->buatUser();
        $jadwal = $this->buatJadwal($pemilik, $this->buatRombel());

        $this->actingAs($penyusup)->post("/guru/ceklok/{$jadwal->id}")->assertForbidden();

        $this->assertDatabaseCount('cekloks', 0);
    }

    public function test_guru_tidak_bisa_ceklok_jadwal_hari_lain(): void
    {
        $this->sekarangSenin();
        $guru = $this->buatUser();
        $jadwal = $this->buatJadwal($guru, $this->buatRombel(), 'Selasa');

        $this->actingAs($guru)->post("/guru/ceklok/{$jadwal->id}")->assertForbidden();

        $this->assertDatabaseCount('cekloks', 0);
    }

    public function test_ceklok_dua_kali_tidak_membuat_data_ganda(): void
    {
        $this->sekarangSenin();
        $guru = $this->buatUser();
        $jadwal = $this->buatJadwal($guru, $this->buatRombel());

        $this->actingAs($guru)->post("/guru/ceklok/{$jadwal->id}");
        $this->actingAs($guru)->post("/guru/ceklok/{$jadwal->id}");

        $this->assertDatabaseCount('cekloks', 1);
    }

    // ------------------------------------------------------------ JURNAL

    private function buatCeklok($guru, $jadwal): Ceklok
    {
        return Ceklok::create([
            'jadwal_id' => $jadwal->id, 'guru_id' => $guru->id, 'tanggal' => '2026-11-23',
            'waktu_mulai' => now(), 'status' => 'hadir', 'tipe' => 'kbm',
        ]);
    }

    public function test_guru_bisa_membuka_dan_menyimpan_jurnal_sendiri(): void
    {
        $this->sekarangSenin();
        $rombel = $this->buatRombel();
        $guru = $this->buatUser();
        $siswa = $this->buatSiswa($rombel);
        $ceklok = $this->buatCeklok($guru, $this->buatJadwal($guru, $rombel));

        $this->actingAs($guru)->get("/guru/jurnal/{$ceklok->id}")->assertOk();

        $this->actingAs($guru)->post("/guru/jurnal/{$ceklok->id}", [
            'materi' => 'Bab 1 uji',
            'lokasi_gps' => '-7.3680123,109.9014567',
            'absensi' => [$siswa->id => ['status' => 'S', 'keterangan' => 'Demam']],
        ])->assertRedirect('/guru');

        $this->assertDatabaseHas('jurnal_mengajars', ['ceklok_id' => $ceklok->id, 'materi' => 'Bab 1 uji']);
        $this->assertDatabaseHas('absensi_siswas', ['ceklok_id' => $ceklok->id, 'siswa_id' => $siswa->id, 'status' => 'S']);
    }

    public function test_guru_tidak_bisa_membuka_atau_mengubah_jurnal_guru_lain(): void
    {
        $this->sekarangSenin();
        $rombel = $this->buatRombel();
        $pemilik = $this->buatUser();
        $penyusup = $this->buatUser();
        $ceklok = $this->buatCeklok($pemilik, $this->buatJadwal($pemilik, $rombel));

        $this->actingAs($penyusup)->get("/guru/jurnal/{$ceklok->id}")->assertForbidden();
        $this->actingAs($penyusup)->post("/guru/jurnal/{$ceklok->id}", ['materi' => 'DIUBAH PENYUSUP'])->assertForbidden();

        $this->assertSame(0, JurnalMengajar::count());
    }

    public function test_admin_pun_tidak_bisa_mengubah_jurnal_orang_lain_lewat_form_guru(): void
    {
        $this->sekarangSenin();
        $pemilik = $this->buatUser();
        $ceklok = $this->buatCeklok($pemilik, $this->buatJadwal($pemilik, $this->buatRombel()));

        $this->actingAs($this->buatUser('admin'))
            ->post("/guru/jurnal/{$ceklok->id}", ['materi' => 'DIUBAH ADMIN'])->assertForbidden();
    }

    public function test_absensi_hanya_untuk_siswa_di_kelas_jadwal(): void
    {
        $this->sekarangSenin();
        $kelasSaya = $this->buatRombel('7A');
        $kelasLain = $this->buatRombel('7B');
        $guru = $this->buatUser();
        $siswaSaya = $this->buatSiswa($kelasSaya);
        $siswaLain = $this->buatSiswa($kelasLain);
        $ceklok = $this->buatCeklok($guru, $this->buatJadwal($guru, $kelasSaya));

        $this->actingAs($guru)->post("/guru/jurnal/{$ceklok->id}", [
            'materi' => 'Uji',
            'absensi' => [
                $siswaSaya->id => ['status' => 'H'],
                $siswaLain->id => ['status' => 'A'],
            ],
        ])->assertRedirect('/guru');

        $this->assertSame(1, AbsensiSiswa::count());
        $this->assertDatabaseMissing('absensi_siswas', ['siswa_id' => $siswaLain->id]);
    }

    public function test_status_absensi_tidak_valid_ditolak(): void
    {
        $this->sekarangSenin();
        $rombel = $this->buatRombel();
        $guru = $this->buatUser();
        $siswa = $this->buatSiswa($rombel);
        $ceklok = $this->buatCeklok($guru, $this->buatJadwal($guru, $rombel));

        $this->actingAs($guru)->post("/guru/jurnal/{$ceklok->id}", [
            'materi' => 'Uji',
            'absensi' => [$siswa->id => ['status' => 'X']],
        ])->assertSessionHasErrors('absensi.' . $siswa->id . '.status');

        $this->assertSame(0, AbsensiSiswa::count());
    }

    public function test_lokasi_gps_dengan_format_aneh_ditolak(): void
    {
        $this->sekarangSenin();
        $guru = $this->buatUser();
        $ceklok = $this->buatCeklok($guru, $this->buatJadwal($guru, $this->buatRombel()));

        $this->actingAs($guru)->post("/guru/jurnal/{$ceklok->id}", [
            'materi' => 'Uji', 'lokasi_gps' => '<script>alert(1)</script>',
        ])->assertSessionHasErrors('lokasi_gps');
    }

    // ------------------------------------------------------ ABSENSI PAGI

    public function test_guru_yang_tidak_bertugas_tidak_bisa_membuka_atau_menyimpan_absensi_pagi(): void
    {
        $this->sekarangSenin();
        $guru = $this->buatUser();
        $siswa = $this->buatSiswa($this->buatRombel());

        $this->actingAs($guru)->get('/absensi-pagi/form/piket')->assertForbidden();
        $this->actingAs($guru)->post('/absensi-pagi/simpan', [
            'tipe' => 'piket', 'absensi' => [$siswa->id => 'Hadir'],
        ])->assertForbidden();

        $this->assertSame(0, Absensi7Kaih::count());
    }

    public function test_guru_piket_bisa_menyimpan_dan_tanggal_selalu_hari_ini(): void
    {
        $this->sekarangSenin();
        $guru = $this->buatUser();
        $this->jadikanPiket($guru, 'Senin');
        $siswa = $this->buatSiswa($this->buatRombel());

        $this->actingAs($guru)->get('/absensi-pagi/form/piket')->assertOk();

        $this->actingAs($guru)->post('/absensi-pagi/simpan', [
            'tipe' => 'piket',
            'tanggal' => '2020-01-01', // upaya memalsukan tanggal
            'absensi' => [$siswa->id => 'Sakit'],
        ])->assertRedirect('/absensi-pagi');

        $baris = Absensi7Kaih::first();
        $this->assertNotNull($baris);
        $this->assertSame('2026-11-23', substr((string) $baris->tanggal, 0, 10));
        $this->assertSame('Upacara', $baris->jenis_kegiatan);
        $this->assertSame('Sakit', $baris->status);
    }

    public function test_piket_tidak_bisa_menyimpan_tipe_btq_atau_tahfidz(): void
    {
        $this->sekarangSenin();
        $guru = $this->buatUser();
        $this->jadikanPiket($guru, 'Senin');
        $siswa = $this->buatSiswa($this->buatRombel());

        foreach (['btq', 'tahfidz'] as $tipe) {
            $this->actingAs($guru)->post('/absensi-pagi/simpan', [
                'tipe' => $tipe, 'absensi' => [$siswa->id => 'Hadir'],
            ])->assertForbidden();
        }
        $this->assertSame(0, Absensi7Kaih::count());
    }

    public function test_status_absensi_pagi_tidak_valid_ditolak(): void
    {
        $this->sekarangSenin();
        $guru = $this->buatUser();
        $this->jadikanPiket($guru, 'Senin');
        $siswa = $this->buatSiswa($this->buatRombel());

        $this->actingAs($guru)->post('/absensi-pagi/simpan', [
            'tipe' => 'piket', 'absensi' => [$siswa->id => 'Bolos'],
        ])->assertSessionHasErrors('absensi.' . $siswa->id);

        $this->assertSame(0, Absensi7Kaih::count());
    }

    public function test_pembina_btq_hanya_bisa_mengabsen_anggota_kelompoknya(): void
    {
        $this->sekarangJumat();
        $rombel = $this->buatRombel();
        $pembina = $this->buatUser();
        $anggota = $this->buatSiswa($rombel);
        $bukanAnggota = $this->buatSiswa($rombel);
        $this->jadikanPembinaBtq($pembina, [$anggota]);

        $this->actingAs($pembina)->post('/absensi-pagi/simpan', [
            'tipe' => 'btq',
            'absensi' => [$anggota->id => 'Hadir', $bukanAnggota->id => 'Alpha'],
        ])->assertRedirect('/absensi-pagi');

        $this->assertSame(1, Absensi7Kaih::count());
        $this->assertDatabaseHas('absensi_7kaih', ['siswa_id' => $anggota->id, 'jenis_kegiatan' => 'BTQ']);
        $this->assertDatabaseMissing('absensi_7kaih', ['siswa_id' => $bukanAnggota->id]);
    }

    public function test_pembina_btq_tidak_bisa_mengabsen_di_luar_hari_jumat(): void
    {
        $this->sekarangSenin();
        $pembina = $this->buatUser();
        $anggota = $this->buatSiswa($this->buatRombel());
        $this->jadikanPembinaBtq($pembina, [$anggota]);

        $this->actingAs($pembina)->post('/absensi-pagi/simpan', [
            'tipe' => 'btq', 'absensi' => [$anggota->id => 'Hadir'],
        ])->assertForbidden();
    }

    // ----------------------------------------------------------- TAHFIDZ

    public function test_guru_mapel_biasa_tidak_bisa_mengakses_atau_menyetor_tahfidz(): void
    {
        $guru = $this->buatUser('guru_mapel');
        $siswa = $this->buatSiswa($this->buatRombel());

        $this->actingAs($guru)->get('/tahfidz')->assertForbidden();
        $this->actingAs($guru)->post('/tahfidz', [
            'siswa_id' => $siswa->id, 'juz' => 30, 'surat' => 'An-Naba', 'ayat_awal' => 1, 'ayat_akhir' => 5, 'nilai' => 'Lancar',
        ])->assertForbidden();

        $this->assertSame(0, Tahfidz::count());
    }

    public function test_guru_tahfidz_bisa_menyetor_dan_data_dicek(): void
    {
        $guru = $this->buatUser('guru_tahfidz');
        $siswa = $this->buatSiswa($this->buatRombel());

        $this->actingAs($guru)->get('/tahfidz')->assertOk();

        $this->actingAs($guru)->post('/tahfidz', [
            'siswa_id' => $siswa->id, 'juz' => 30, 'surat' => 'An-Naba', 'ayat_awal' => 1, 'ayat_akhir' => 5, 'nilai' => 'Lancar',
        ])->assertRedirect();
        $this->assertSame(1, Tahfidz::count());

        // Ayat akhir lebih kecil dari ayat awal -> ditolak.
        $this->actingAs($guru)->post('/tahfidz', [
            'siswa_id' => $siswa->id, 'juz' => 30, 'surat' => 'An-Naba', 'ayat_awal' => 10, 'ayat_akhir' => 5, 'nilai' => 'Lancar',
        ])->assertSessionHasErrors('ayat_akhir');

        // Siswa yang tidak ada -> ditolak.
        $this->actingAs($guru)->post('/tahfidz', [
            'siswa_id' => 999999, 'juz' => 30, 'surat' => 'An-Naba', 'ayat_awal' => 1, 'ayat_akhir' => 5, 'nilai' => 'Lancar',
        ])->assertSessionHasErrors('siswa_id');

        $this->assertSame(1, Tahfidz::count());
    }

    // ------------------------------------------------------------- LOGIN

    public function test_login_dibatasi_setelah_lima_kali_salah(): void
    {
        $guru = $this->buatUser();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $guru->email, 'password' => 'salah'])
                ->assertSessionHasErrors('email');
        }

        // Percobaan ke-6 diblokir walaupun passwordnya benar.
        $this->post('/login', ['email' => $guru->email, 'password' => 'password-uji-123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString(
            'Terlalu banyak percobaan',
            session('errors')->first('email')
        );

        // Setelah masa tunggu selesai, login normal lagi.
        RateLimiter::clear(strtolower($guru->email) . '|127.0.0.1');
        $this->post('/login', ['email' => $guru->email, 'password' => 'password-uji-123'])
            ->assertRedirect('/guru');
        $this->assertAuthenticatedAs($guru);
    }

    public function test_pembatasan_login_hanya_berlaku_untuk_akun_yang_diserang(): void
    {
        $korban = $this->buatUser();
        $lain = $this->buatUser();

        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => $korban->email, 'password' => 'salah']);
        }

        $this->post('/login', ['email' => $lain->email, 'password' => 'password-uji-123'])
            ->assertRedirect('/guru');
    }

    public function test_login_mengarahkan_sesuai_peran(): void
    {
        $tujuan = [
            'admin' => '/dashboard',
            'kepsek' => '/dashboard',
            'waka' => '/waka',
            'wali_murid' => '/wali',
            'guru_mapel' => '/guru',
        ];

        foreach ($tujuan as $role => $url) {
            $user = $this->buatUser($role);
            $this->post('/login', ['email' => $user->email, 'password' => 'password-uji-123'])->assertRedirect($url);
            $this->post('/logout');
        }
    }
}
