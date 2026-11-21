<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Absensi7Kaih;
use App\Models\Tahfidz;
use App\Models\PenilaianBtq;
use App\Models\JurnalMengajar; // 🔴 BARU: Memanggil model Jurnal Mengajar
use Carbon\Carbon;

class WaliController extends Controller
{
    public function index()
    {
        // 1. Keamanan: Cek role langsung di method
        if (!auth()->check() || auth()->user()->role !== 'wali_murid') {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk Wali Murid.');
        }

        $user = auth()->user();

        // 2. Ambil data anak (Objek tunggal)
        $anak = $user->siswas()->with('rombels')->first();

        // Jika tidak ada anak terhubung, kembalikan data kosong agar view tidak error
        if (!$anak) {
            return view('wali.dashboard', [
                'anak' => null,
                'absensiBulanIni' => ['H' => 0, 'S' => 0, 'I' => 0, 'A' => 0],
                'tahfidzTerbaru' => collect(),
                'btqTerbaru' => collect(),
                'jurnalHariIni' => collect() // 🔴 BARU: Tambahkan agar view tidak error
            ]);
        }

        $bulanIni = Carbon::now()->month;
        $tahunIni = Carbon::now()->year;
        $hariIni = Carbon::now()->format('Y-m-d');

        // 3. Hitung Absensi 7 KAIH
        $absensiRaw = Absensi7Kaih::where('siswa_id', $anak->id)
            ->whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->get();

        $absensiBulanIni = [
            'H' => $absensiRaw->where('status', 'Hadir')->count(),
            'S' => $absensiRaw->where('status', 'Sakit')->count(),
            'I' => $absensiRaw->where('status', 'Izin')->count(),
            'A' => $absensiRaw->where('status', 'Alpha')->count(),
        ];

        // 4. Ambil Data Tahfidz Terbaru
        $tahfidzTerbaru = Tahfidz::where('siswa_id', $anak->id)
            ->with('guru')
            ->orderBy('tanggal', 'desc')
            ->limit(5)
            ->get();

        // 5. Ambil Data BTQ Terbaru
        $btqTerbaru = PenilaianBtq::where('siswa_id', $anak->id)
            ->with('pembina', 'kelompok')
            ->orderBy('tanggal', 'desc')
            ->limit(5)
            ->get();

        // 6. 🔴 BARU: Ambil Jurnal Mengajar Hari Ini (berdasarkan rombel anak)
        $rombelId = $anak->rombels->first()->id ?? null;
        
        $jurnalHariIni = collect();
        if ($rombelId) {
            $jurnalHariIni = JurnalMengajar::with([
                'ceklok.guru',
                'ceklok.jadwal.mapel'
            ])
            ->whereHas('ceklok', function($q) use ($hariIni, $rombelId) {
                $q->whereDate('tanggal', $hariIni)
                  ->whereHas('jadwal', function($q2) use ($rombelId) {
                      $q2->where('rombel_id', $rombelId);
                  });
            })
            ->orderBy('created_at', 'asc')
            ->get();
        }

        // 7. Kirim variabel ke view (ditambah 'jurnalHariIni')
        return view('wali.dashboard', compact(
            'anak', 
            'absensiBulanIni', 
            'tahfidzTerbaru', 
            'btqTerbaru',
            'jurnalHariIni' // 🔴 BARU
        ));
    }
}