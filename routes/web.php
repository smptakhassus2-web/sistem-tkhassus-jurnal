<?php

use App\Http\Controllers\AbsensiPagiController;
use App\Http\Controllers\AdminAbsensi7KaihController;
use App\Http\Controllers\AdminBtqController;
use App\Http\Controllers\AdminDetailController;
use App\Http\Controllers\AdminGuruController;
use App\Http\Controllers\AdminJadwalController;
use App\Http\Controllers\AdminJadwalPiketController;
use App\Http\Controllers\AdminJurnalMengajarController;
use App\Http\Controllers\AdminMapelController;
use App\Http\Controllers\AdminRombelController;
use App\Http\Controllers\AdminSiswaController;
use App\Http\Controllers\AdminTahfidzController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BtqController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\TahfidzController;
use App\Http\Controllers\WakaController;
use App\Http\Controllers\WaliController;
use App\Http\Controllers\WaliKelasController;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------- Umum
Route::get('/', fn () => redirect('/login'));

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// ------------------------------------------------- Wajib login (semua peran)
Route::middleware('auth')->group(function () {

    // ---- Dashboard admin / kepala sekolah
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('role:admin,kepsek')
        ->name('dashboard');

    // ---- Monitoring Waka
    Route::get('/waka', [WakaController::class, 'index'])
        ->middleware('role:pemantau')
        ->name('waka.dashboard');

    // ---- Rekap & laporan (hanya pemantau: admin, kepsek, waka, waka_kesiswaan)
    Route::middleware('role:pemantau')->group(function () {
        Route::get('/admin/detail/{ceklokId}', [AdminDetailController::class, 'show']);
        Route::post('/admin/catatan/{ceklokId}', [AdminDetailController::class, 'updateCatatan']);

        Route::get('/admin/absensi-7kaih', [AdminAbsensi7KaihController::class, 'index'])->name('admin.absensi_7kaih.index');
        Route::get('/admin/absensi-7kaih/cetak', [AdminAbsensi7KaihController::class, 'cetak'])->name('admin.absensi_7kaih.cetak');

        Route::get('/admin/jurnal-mengajar', [AdminJurnalMengajarController::class, 'index'])->name('admin.jurnal_mengajar.index');
        Route::get('/admin/jurnal-mengajar/cetak', [AdminJurnalMengajarController::class, 'cetak'])->name('admin.jurnal_mengajar.cetak');

        Route::get('/admin/tahfidz', [AdminTahfidzController::class, 'index'])->name('admin.tahfidz.index');
        Route::get('/admin/tahfidz/cetak', [AdminTahfidzController::class, 'cetak'])->name('admin.tahfidz.cetak');

        Route::get('/admin/btq', [AdminBtqController::class, 'index'])->name('admin.btq.index');
        Route::get('/admin/btq/cetak', [AdminBtqController::class, 'cetak'])->name('admin.btq.cetak');
    });

    // ---- Fitur untuk pegawai sekolah (Guru Mapel, Wali Kelas, Pembina BTQ)
    Route::middleware('role:guru_mapel,pembina_btq,wali_kelas')->group(function () {
        // Guru: ceklok & jurnal
        Route::get('/guru', [GuruController::class, 'index'])->name('guru.dashboard');
        Route::post('/guru/ceklok/{jadwalId}', [GuruController::class, 'ceklok']);
        Route::get('/guru/jurnal/{ceklokId}', [GuruController::class, 'jurnalForm']);
        Route::post('/guru/jurnal/{ceklokId}', [GuruController::class, 'storeJurnal']);

        // Wali kelas
        Route::get('/wali-kelas', [WaliKelasController::class, 'index'])->name('wali_kelas.dashboard');
        Route::post('/wali-kelas/catatan', [WaliKelasController::class, 'storeCatatan'])->name('wali_kelas.catatan.store');

        // Absensi kegiatan pagi (piket / BTQ / tahfidz)
        Route::get('/absensi-pagi', [AbsensiPagiController::class, 'index'])->name('absensi.pagi');
        Route::get('/absensi-pagi/form/{tipe}', [AbsensiPagiController::class, 'form'])->name('absensi.pagi.form');
        Route::post('/absensi-pagi/simpan', [AbsensiPagiController::class, 'store'])->name('absensi.pagi.store');

        // Penilaian BTQ (pembina dicek di controller)
        Route::get('/btq', [BtqController::class, 'index'])->name('btq.index');
        Route::post('/btq', [BtqController::class, 'store']);
        Route::get('/btq/cetak', [BtqController::class, 'cetak'])->name('btq.cetak');
    });

    // ---- KHUSUS GURU TAHFIDZ SAJA (Dipisah agar tidak bisa diakses guru mapel)
    Route::middleware('role:guru_tahfidz')->group(function () {
        Route::get('/tahfidz', [TahfidzController::class, 'index'])->name('tahfidz.index');
        Route::post('/tahfidz', [TahfidzController::class, 'store']);
    });

    // ---- Portal wali murid
    Route::get('/wali', [WaliController::class, 'index'])
        ->middleware('role:wali_murid')
        ->name('wali.dashboard');

    // ---- Kelola data master (hanya admin & kepsek)
    Route::middleware('admin.only')->prefix('admin')->group(function () {
        $crud = fn (string $uri, string $controller, string $nama) => Route::resource($uri, $controller)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
            ->parameters([$uri => 'id'])
            ->names($nama);

        $crud('guru', AdminGuruController::class, 'admin.guru');
        $crud('siswa', AdminSiswaController::class, 'admin.siswa');
        $crud('rombel', AdminRombelController::class, 'admin.rombel');
        $crud('mapel', AdminMapelController::class, 'admin.mapel');
        $crud('jadwal', AdminJadwalController::class, 'admin.jadwal');
        $crud('jadwal-piket', AdminJadwalPiketController::class, 'admin.jadwal_piket');
    });
        // ---- Pengaturan Sistem (Khusus Admin & Kepsek)
    Route::middleware('role:admin,kepsek')->prefix('pengaturan')->group(function () {
        Route::get('/', [\App\Http\Controllers\SettingsController::class, 'index'])->name('settings.index');
        Route::post('/password', [\App\Http\Controllers\SettingsController::class, 'updatePassword'])->name('settings.password');
        Route::post('/wali-murid', [\App\Http\Controllers\SettingsController::class, 'createWaliMurid'])->name('settings.wali_murid');
    });
});