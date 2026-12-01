@extends('layouts.admin')

@section('title', 'Pengaturan Sistem')

@section('content')
    <div class="bg-paper rounded-sm shadow-md p-6 mb-6 border-l-4 border-gold-500 border border-line">
        <h2 class="text-2xl font-heading font-semibold text-ink-900">⚙️ Pengaturan Sistem</h2>
        <p class="text-ink-500 text-sm mt-1">Kelola password akun Anda dan buat akun baru untuk Wali Murid.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- KARTU 1: GANTI PASSWORD -->
        <div class="bg-paper rounded-sm shadow-md p-6 border border-line">
            <h3 class="text-lg font-heading font-semibold text-ink-900 mb-4 border-b border-line pb-2 flex items-center gap-2">
                🔒 Ganti Password Saya
            </h3>

            @if (session('success_password'))
                <div class="bg-green-050 border-l-4 border-green-700 text-green-900 p-3 mb-4 rounded-sm text-sm font-bold">
                    {{ session('success_password') }}
                </div>
            @endif

            <form method="POST" action="{{ route('settings.password') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-ink-900 text-sm font-bold mb-2">Password Saat Ini</label>
                    <input type="password" name="current_password" class="w-full px-4 py-2 border border-line bg-white rounded-sm outline-none focus:ring-2 focus:ring-green-700" required>
                    @error('current_password') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-ink-900 text-sm font-bold mb-2">Password Baru (Min. 8 Karakter)</label>
                    <input type="password" name="new_password" class="w-full px-4 py-2 border border-line bg-white rounded-sm outline-none focus:ring-2 focus:ring-green-700" required>
                </div>
                <div>
                    <label class="block text-ink-900 text-sm font-bold mb-2">Konfirmasi Password Baru</label>
                    <input type="password" name="new_password_confirmation" class="w-full px-4 py-2 border border-line bg-white rounded-sm outline-none focus:ring-2 focus:ring-green-700" required>
                    @error('new_password') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="w-full bg-green-700 hover:bg-green-800 text-white font-bold py-2.5 rounded-sm transition border border-green-600">
                    💾 Simpan Password Baru
                </button>
            </form>
        </div>

        <!-- KARTU 2: BUAT AKUN WALI MURID -->
        <div class="bg-paper rounded-sm shadow-md p-6 border border-line">
            <h3 class="text-lg font-heading font-semibold text-ink-900 mb-4 border-b border-line pb-2 flex items-center gap-2">
                👤 Buat Akun Wali Murid
            </h3>

            @if (session('success_wali'))
                <div class="bg-green-050 border-l-4 border-green-700 text-green-900 p-3 mb-4 rounded-sm text-sm font-bold">
                    {{ session('success_wali') }}
                </div>
            @endif

            <form method="POST" action="{{ route('settings.wali_murid') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-ink-900 text-sm font-bold mb-2">Nama Lengkap Wali</label>
                    <input type="text" name="nama" class="w-full px-4 py-2 border border-line bg-white rounded-sm outline-none focus:ring-2 focus:ring-green-700" placeholder="Contoh: Bapak Ahmad" required>
                </div>
                <div>
                    <label class="block text-ink-900 text-sm font-bold mb-2">Email (untuk Login)</label>
                    <input type="email" name="email" class="w-full px-4 py-2 border border-line bg-white rounded-sm outline-none focus:ring-2 focus:ring-green-700" placeholder="contoh@email.com" required>
                    @error('email') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-ink-900 text-sm font-bold mb-2">Password Awal</label>
                    <input type="password" name="password" class="w-full px-4 py-2 border border-line bg-white rounded-sm outline-none focus:ring-2 focus:ring-green-700" placeholder="Min. 8 karakter" required>
                </div>
                <div>
                    <label class="block text-ink-900 text-sm font-bold mb-2">Hubungkan dengan Siswa (Opsional)</label>
                    <select name="siswa_id" class="w-full px-4 py-2 border border-line bg-white rounded-sm outline-none focus:ring-2 focus:ring-green-700">
                        <option value="">-- Pilih Siswa (Bisa dikosongkan) --</option>
                        @foreach($siswaList as $siswa)
                            <option value="{{ $siswa->id }}">{{ $siswa->nama }} ({{ $siswa->nisn ?? 'No NISN' }})</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-ink-500 mt-1">Jika dipilih, wali murid ini akan langsung bisa melihat data siswa tersebut di portal.</p>
                </div>
                <button type="submit" class="w-full bg-gold-500 hover:bg-gold-400 text-green-900 font-bold py-2.5 rounded-sm transition border border-gold-600">
                    🚀 Buat Akun Wali Murid
                </button>
            </form>
        </div>

    </div>
@endsection