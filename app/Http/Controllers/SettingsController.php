<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Siswa;

class SettingsController extends Controller
{
    // Tampilkan halaman pengaturan
    public function index()
    {
        // Hanya admin dan kepsek yang boleh akses
        if (!in_array(Auth::user()->role, ['admin', 'kepsek'])) {
            abort(403, 'Akses ditolak.');
        }

        $siswaList = Siswa::orderBy('nama', 'asc')->get();
        return view('settings.index', compact('siswaList'));
    }

    // Proses ganti password
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:8|confirmed',
        ]);

        $user = Auth::user();

        // Cek password lama
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password lama yang Anda masukkan salah.']);
        }

        // Update password baru
        $user->password = Hash::make($request->new_password);
        $user->save();

        return back()->with('success_password', '✅ Password berhasil diubah! Silakan login ulang.');
    }

    // Proses buat akun wali murid
    public function createWaliMurid(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'siswa_id' => 'nullable|exists:siswas,id',
        ]);

        // 1. Buat User baru
        $user = User::create([
            'nama' => $request->nama,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'wali_murid',
        ]);

        // 2. (Opsional) Hubungkan dengan siswa jika dipilih
        if ($request->siswa_id) {
            $user->siswas()->attach($request->siswa_id, ['hubungan' => 'Orang Tua']);
        }

        return back()->with('success_wali', "✅ Akun Wali Murid '{$user->nama}' berhasil dibuat!");
    }
}