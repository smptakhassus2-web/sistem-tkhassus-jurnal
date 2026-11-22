<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataSekolah;
use Tests\TestCase;

/**
 * Memastikan setiap halaman hanya bisa dibuka oleh peran yang berhak.
 */
class AksesPerPeranTest extends TestCase
{
    use RefreshDatabase, BuatDataSekolah;

    /** Halaman rekap & monitoring (hanya pemantau). */
    private const REKAP = [
        '/admin/absensi-7kaih', '/admin/absensi-7kaih/cetak',
        '/admin/jurnal-mengajar', '/admin/jurnal-mengajar/cetak',
        '/admin/tahfidz', '/admin/tahfidz/cetak',
        '/admin/btq', '/admin/btq/cetak',
    ];

    /** Halaman kelola data master (hanya admin & kepsek). */
    private const KELOLA = [
        '/admin/guru', '/admin/siswa', '/admin/rombel',
        '/admin/mapel', '/admin/jadwal', '/admin/jadwal-piket',
    ];

    /** Halaman kerja pegawai sekolah. */
    private const STAF = ['/guru', '/wali-kelas', '/absensi-pagi', '/tahfidz', '/btq'];

    public function test_tamu_dialihkan_ke_login_di_semua_halaman_terlindungi(): void
    {
        $semua = array_merge(
            self::REKAP, self::KELOLA, self::STAF,
            ['/dashboard', '/waka', '/wali', '/admin/detail/1']
        );

        foreach ($semua as $url) {
            $this->get($url)->assertRedirect(route('login'), "Tamu seharusnya diarahkan ke login saat membuka {$url}");
        }
    }

    public function test_tamu_tidak_bisa_mengirim_data_ke_rute_penyimpanan(): void
    {
        foreach (['/admin/catatan/1', '/guru/ceklok/1', '/guru/jurnal/1', '/tahfidz', '/btq', '/absensi-pagi/simpan'] as $url) {
            $this->post($url, [])->assertRedirect(route('login'), "Tamu seharusnya ditolak saat mengirim ke {$url}");
        }
    }

    public function test_guru_mapel_tidak_boleh_membuka_rekap_atau_kelola_data(): void
    {
        $this->actingAs($this->buatUser('guru_mapel'));

        foreach (array_merge(self::REKAP, self::KELOLA, ['/dashboard', '/waka', '/admin/detail/1']) as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_guru_mapel_tidak_boleh_menulis_catatan_teguran(): void
    {
        $this->actingAs($this->buatUser('guru_mapel'));

        $this->post('/admin/catatan/1', ['catatan' => 'uji'])->assertForbidden();
    }

    public function test_wali_murid_hanya_boleh_membuka_portal_wali(): void
    {
        $this->actingAs($this->buatUser('wali_murid'));

        $terlarang = array_merge(
            self::REKAP, self::KELOLA, self::STAF,
            ['/dashboard', '/waka', '/admin/detail/1']
        );
        foreach ($terlarang as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->get('/wali')->assertOk();
    }

    public function test_wali_murid_tidak_bisa_mengirim_data_staf(): void
    {
        $this->actingAs($this->buatUser('wali_murid'));

        foreach (['/guru/ceklok/1', '/guru/jurnal/1', '/tahfidz', '/btq', '/absensi-pagi/simpan', '/admin/catatan/1'] as $url) {
            $this->post($url, [])->assertForbidden();
        }
    }

    public function test_pegawai_sekolah_tidak_boleh_membuka_portal_wali_murid(): void
    {
        $this->actingAs($this->buatUser('guru_mapel'));

        $this->get('/wali')->assertForbidden();
    }

    public function test_pemantau_boleh_membuka_rekap_tetapi_tidak_boleh_kelola_data(): void
    {
        foreach (['admin', 'kepsek', 'waka', 'waka_kesiswaan'] as $role) {
            $this->actingAs($this->buatUser($role));

            foreach (self::REKAP as $url) {
                $this->get($url)->assertOk();
            }
        }

        // Waka tidak boleh mengelola data master dan dashboard admin.
        $this->actingAs($this->buatUser('waka'));
        foreach (array_merge(self::KELOLA, ['/dashboard']) as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->get('/waka')->assertOk();
    }

    public function test_admin_dan_kepsek_boleh_membuka_dashboard_dan_kelola_data(): void
    {
        foreach (['admin', 'kepsek'] as $role) {
            $this->actingAs($this->buatUser($role));

            foreach (array_merge(self::KELOLA, ['/dashboard']) as $url) {
                $this->get($url)->assertOk();
            }
        }
    }

    public function test_pemantau_boleh_menulis_catatan_teguran(): void
    {
        $this->sekarangSenin();
        $guru = $this->buatUser('guru_mapel');
        $jadwal = $this->buatJadwal($guru, $this->buatRombel());
        $ceklok = \App\Models\Ceklok::create([
            'jadwal_id' => $jadwal->id, 'guru_id' => $guru->id, 'tanggal' => '2026-11-23',
            'waktu_mulai' => now(), 'status' => 'hadir', 'tipe' => 'kbm',
        ]);

        $this->actingAs($this->buatUser('waka'));
        $this->post("/admin/catatan/{$ceklok->id}", ['catatan' => 'Mohon isi jurnal tepat waktu.'])->assertRedirect();

        $this->assertSame('Mohon isi jurnal tepat waktu.', $ceklok->fresh()->catatan_admin);
    }

    public function test_header_keamanan_terpasang(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($this->buatUser('guru_mapel'));
        $respons = $this->get('/guru');
        $this->assertStringContainsString('no-store', $respons->headers->get('Cache-Control'));
    }
}
