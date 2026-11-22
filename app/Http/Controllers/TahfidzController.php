<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Siswa;
use App\Models\Tahfidz;
use App\Support\TugasPagi;
use Carbon\Carbon;

class TahfidzController extends Controller
{
    // Menampilkan halaman input dan riwayat Tahfidz
    public function index() {
        $this->pastikanGuruTahfidz();
        $siswaList = Siswa::orderBy('nama')->get();
        $riwayat = Tahfidz::with(['siswa', 'guru'])
            ->where('guru_id', auth()->id())
            ->latest()
            ->take(10)
            ->get();
        return view('tahfidz.index', compact('siswaList', 'riwayat'));
    }

    // Menyimpan data setoran hafalan baru
    public function store(Request $request) {
        $this->pastikanGuruTahfidz();

        $request->validate([
            'siswa_id' => 'required|exists:siswas,id',
            'juz' => 'required|integer|min:1|max:30',
            'surat' => 'required|string|max:100',
            'ayat_awal' => 'required|integer|min:1',
            'ayat_akhir' => 'required|integer|min:1|gte:ayat_awal',
            'nilai' => 'required|in:Lancar,Baik,Cukup,Kurang',
            'catatan' => 'nullable|string|max:500',  // 🔴 BARU
        ]);

        Tahfidz::create([
            'siswa_id' => $request->siswa_id,
            'guru_id' => auth()->id(),
            'juz' => $request->juz,
            'surat' => $request->surat,
            'ayat_awal' => $request->ayat_awal,
            'ayat_akhir' => $request->ayat_akhir,
            'nilai' => $request->nilai,
            'tanggal' => Carbon::today(),
            'catatan' => $request->catatan,  // 🔴 BARU
        ]);

        return back()->with('success', 'Alhamdulillah, data setoran hafalan berhasil disimpan!');
    }

    // KEAMANAN: hanya guru Tahfidz (atau pembina yang bertugas) yang boleh mengakses.
    private function pastikanGuruTahfidz(): void {
        abort_unless(TugasPagi::guruTahfidz(auth()->user()), 403, 'Halaman ini khusus untuk guru Tahfidz.');
    }
}
