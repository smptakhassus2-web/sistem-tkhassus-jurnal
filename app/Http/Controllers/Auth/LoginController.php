<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use App\Models\Rombel;

class LoginController extends Controller
{
    public function showLoginForm() {
        return view('auth.login');
    }

    public function login(Request $request) {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // KEAMANAN: batasi percobaan login (5 kali per menit untuk kombinasi email + alamat IP).
        $kunci = Str::lower($credentials['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $detik = RateLimiter::availableIn($kunci);
            return back()
                ->withErrors(['email' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$detik} detik."])
                ->onlyInput('email');
        }

        if (Auth::attempt($credentials)) {
            RateLimiter::clear($kunci);
            $request->session()->regenerate();
            $user = Auth::user();

            // 1. HANYA Admin & Kepala Sekolah yang masuk ke Dashboard Monitoring
            if ($user->role === 'admin' || $user->role === 'kepsek') {
                return redirect()->route('dashboard');
            }

            // 2. 🔴 CEK: Apakah user ini adalah Wali Kelas? 🔴
            $isWaliKelas = Rombel::where('wali_kelas_id', $user->id)->exists();
            
            if ($isWaliKelas) {
                return redirect('/wali-kelas'); // Arahkan ke Dashboard Wali Kelas
            }

            // 3. Wali Murid masuk ke portal wali
            if ($user->role === 'wali_murid') {
                return redirect('/wali');
            }
            // 4. Waka masuk ke dashboard monitoring
            if ($user->role === 'waka') {
                return redirect('/waka');
            }
            // 4. Default untuk Guru Mapel biasa (yang bukan Wali Kelas)
            return redirect('/guru');
        }

        RateLimiter::hit($kunci, 60);

        return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
    }

    public function logout(Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}