@extends('layouts.staf')

@section('title', 'Dashboard Wali Kelas')

@section('content')
    {{-- HEADER --}}
    <div class="bg-paper rounded-sm shadow-md p-6 mb-6 border-l-4 border-gold-500 border border-line">
        <h2 class="text-2xl font-heading font-semibold text-ink-900">Selamat Pagi, {{ $user->nama }}!</h2>
        <p class="text-ink-500 text-sm mt-1">Wali Kelas: <strong>{{ $rombel->kode }}</strong> • Hari: {{ $hariIni }}, {{ \Carbon\Carbon::parse($tanggalHariIni)->isoFormat('D MMMM Y') }}</p>
    </div>

    {{-- TUGAS PRIBADI (ABSENSI PAGI) --}}
    @if(count($tasks) > 0)
    <div class="bg-paper rounded-sm shadow-md p-6 mb-6 border border-line">
        <h3 class="text-lg font-heading font-semibold text-ink-900 mb-4 border-b border-line pb-2">🌅 Tugas Pribadi Saya (Absensi Pagi)</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($tasks as $task)
            <a href="{{ $task['url'] }}" class="bg-green-050 hover:bg-green-100 border border-green-700 p-4 rounded-sm transition flex items-center gap-3">
                <span class="text-2xl">{{ $task['icon'] }}</span>
                <span class="font-bold text-green-900 text-sm">{{ $task['judul'] }}</span>
            </a>
            @endforeach
        </div>
    </div>
    @endif

    {{-- MONITORING ABSENSI KELAS --}}
    <div class="bg-paper rounded-sm shadow-md p-6 mb-6 border border-line">
        <h3 class="text-lg font-heading font-semibold text-ink-900 mb-4 border-b border-line pb-2">📊 Monitoring Absensi Kelas Hari Ini</h3>
        @if($rekapAbsensi->count() > 0)
            <div class="bg-red-50 border-l-4 border-red-600 p-4 rounded-sm mb-4">
                <p class="font-bold text-red-800">⚠️ Perhatian: {{ $rekapAbsensi->count() }} Siswa Kelas {{ $rombel->kode }} Tidak Hadir</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-paper-dim text-ink-700 border-b border-line">
                        <tr>
                            <th class="p-3">Nama Siswa</th>
                            <th class="p-3">Kegiatan</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($rekapAbsensi as $absen)
                        <tr>
                            <td class="p-3 font-bold text-ink-900">{{ $absen->siswa->nama }}</td>
                            <td class="p-3">{{ str_replace('_', ' ', $absen->jenis_kegiatan) }}</td>
                            <td class="p-3">
                                <span class="px-2 py-1 rounded-sm text-xs font-bold border {{ $absen->status == 'Sakit' ? 'bg-yellow-100 text-yellow-800 border-yellow-600' : ($absen->status == 'Izin' ? 'bg-blue-100 text-blue-800 border-blue-600' : 'bg-red-100 text-red-800 border-red-600') }}">
                                    {{ $absen->status }}
                                </span>
                            </td>
                            <td class="p-3 text-ink-500 italic">{{ $absen->keterangan ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="bg-green-050 border-l-4 border-green-700 p-4 rounded-sm">
                <p class="font-bold text-green-900">✅ Alhamdulillah, Semua Siswa Kelas {{ $rombel->kode }} Hadir Hari Ini!</p>
            </div>
        @endif
    </div>

    {{-- 🔴 BARU: FORM INPUT CATATAN WALI KELAS --}}
    <div class="bg-paper rounded-sm shadow-md p-6 mb-6 border border-line">
        <h3 class="text-lg font-heading font-semibold text-ink-900 mb-4 border-b border-line pb-2 flex items-center gap-2">
            ✍️ Tulis Catatan untuk Wali Murid
        </h3>
        
        @if (session('success'))
            <div class="bg-green-050 border-l-4 border-green-700 text-green-900 p-3 mb-4 rounded-sm text-sm font-bold flex items-center gap-2">
                <span>✅</span> {{ session('success') }}
            </div>
        @endif

        <form method="POST" action="{{ route('wali_kelas.catatan.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-ink-900 text-sm font-bold mb-2">Pilih Siswa</label>
                <select name="siswa_id" class="w-full px-4 py-2 border border-line bg-white rounded-sm focus:ring-2 focus:ring-green-700 focus:border-green-700 outline-none transition" required>
                    <option value="">-- Pilih Nama Siswa --</option>
                    @foreach($siswaList as $siswa)
                        <option value="{{ $siswa->siswa_id }}">{{ $siswa->siswa->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-ink-900 text-sm font-bold mb-2">Isi Catatan (Maksimal 1000 karakter)</label>
                <textarea name="isi_catatan" rows="4" maxlength="1000" 
                    class="w-full px-4 py-2 border border-line bg-white rounded-sm outline-none focus:ring-2 focus:ring-green-700 focus:border-green-700 transition resize-none" 
                    placeholder="Contoh: Ananda hari ini sangat aktif di kelas, pertahankan prestasinya. Atau: Mohon perhatian orang tua untuk mengingatkan tugas PR..." required></textarea>
                <p class="text-xs text-ink-500 mt-1">Catatan ini akan langsung muncul di Portal Wali Murid siswa yang dipilih.</p>
            </div>

            <button type="submit" class="bg-gold-500 hover:bg-gold-400 text-green-900 font-bold py-2.5 px-6 rounded-sm transition border border-gold-600 flex items-center gap-2">
                <span>💾</span> Kirim Catatan ke Wali Murid
            </button>
        </form>
    </div>

    {{-- 🔴 BARU: RIWAYAT CATATAN YANG SUDAH DIKIRIM --}}
    <div class="bg-paper rounded-sm shadow-md p-6 mb-6 border border-line">
        <h3 class="text-lg font-heading font-semibold text-ink-900 mb-4 border-b border-line pb-2 flex items-center gap-2">
            🕒 Riwayat Catatan yang Sudah Dikirim
        </h3>
        <div class="space-y-3 max-h-80 overflow-y-auto pr-2">
            @forelse($riwayatCatatan as $catatan)
            <div class="bg-paper-dim p-4 rounded-sm border border-line">
                <div class="flex justify-between items-start mb-2">
                    <p class="font-bold text-ink-900 text-sm">Untuk: {{ $catatan->siswa->nama }}</p>
                    <span class="text-xs text-ink-500 bg-white px-2 py-1 rounded-sm border border-line">📅 {{ \Carbon\Carbon::parse($catatan->tanggal)->isoFormat('D MMM Y') }}</span>
                </div>
                <p class="text-sm text-ink-700 whitespace-pre-line leading-relaxed">{{ $catatan->isi_catatan }}</p>
            </div>
            @empty
            <div class="text-center py-8 bg-paper-dim rounded-sm border border-line border-dashed">
                <p class="text-ink-500 italic text-sm">Belum ada catatan yang dikirim.</p>
            </div>
            @endforelse
        </div>
    </div>

    {{-- JADWAL MENGAJAR PRIBADI --}}
    <div class="bg-paper rounded-sm shadow-md p-6 mb-6 border border-line">
        <h3 class="text-lg font-heading font-semibold text-ink-900 mb-4 border-b border-line pb-2">📚 Jadwal Mengajar Saya Hari Ini</h3>
        @if($jadwalPribadi->count() > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-paper-dim text-ink-700 border-b border-line">
                    <tr>
                        <th class="p-3">Jam</th>
                        <th class="p-3">Kelas</th>
                        <th class="p-3">Mapel</th>
                        <th class="p-3">Status Ceklok</th>
                        <th class="p-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($jadwalPribadi as $jadwal)
                    <tr>
                        <td class="p-3 font-bold text-ink-900">{{ $jadwal->jam_ke }}</td>
                        <td class="p-3">{{ $jadwal->rombel->kode }}</td>
                        <td class="p-3">{{ $jadwal->mapel->nama }}</td>
                        <td class="p-3">
                            @if($jadwal->cekloks->count() > 0)
                                <span class="bg-green-100 text-green-800 px-2 py-1 rounded-sm text-xs font-bold border border-green-700">✅ Sudah Ceklok</span>
                            @else
                                <span class="bg-gray-100 text-gray-600 px-2 py-1 rounded-sm text-xs font-bold border border-gray-400">Belum</span>
                            @endif
                        </td>
                        <td class="p-3">
                            @if($jadwal->cekloks->count() > 0)
                                <a href="/guru/jurnal/{{ $jadwal->cekloks->first()->id }}" class="text-blue-600 hover:text-blue-800 text-xs font-bold underline">Lanjutkan Jurnal</a>
                            @else
                                <form method="POST" action="/guru/ceklok/{{ $jadwal->id }}" class="inline">
                                    @csrf
                                    <button type="submit" class="bg-green-700 hover:bg-green-800 text-white px-3 py-1 rounded-sm text-xs font-bold transition">Ceklok Sekarang</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <p class="text-ink-500 italic text-center py-4">Tidak ada jadwal mengajar hari ini.</p>
        @endif
    </div>

    {{-- MONITORING GURU DI KELAS --}}
    <div class="bg-paper rounded-sm shadow-md p-6 mb-6 border border-line">
        <h3 class="text-lg font-heading font-semibold text-ink-900 mb-4 border-b border-line pb-2">👀 Monitoring Guru di Kelas {{ $rombel->kode }}</h3>
        @if($jadwalKelas->count() > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-paper-dim text-ink-700 border-b border-line">
                    <tr>
                        <th class="p-3">Jam</th>
                        <th class="p-3">Mapel</th>
                        <th class="p-3">Guru</th>
                        <th class="p-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($jadwalKelas as $jadwal)
                    <tr>
                        <td class="p-3 font-bold text-ink-900">{{ $jadwal->jam_ke }}</td>
                        <td class="p-3">{{ $jadwal->mapel->nama }}</td>
                        <td class="p-3">{{ $jadwal->guru->nama }}</td>
                        <td class="p-3">
                            @if($jadwal->cekloks->count() > 0)
                                <span class="bg-green-100 text-green-800 px-2 py-1 rounded-sm text-xs font-bold border border-green-700">✅ Hadir</span>
                            @else
                                <span class="bg-red-50 text-red-700 px-2 py-1 rounded-sm text-xs font-bold border border-red-600">Belum Ceklok</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <p class="text-ink-500 italic text-center py-4">Tidak ada jadwal pelajaran hari ini.</p>
        @endif
    </div>

    {{-- DAFTAR SISWA --}}
    <div class="bg-paper rounded-sm shadow-md p-6 border border-line">
        <h3 class="text-lg font-heading font-semibold text-ink-900 mb-4 border-b border-line pb-2">👥 Daftar Siswa ({{ $siswaList->count() }})</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach($siswaList as $index => $siswa)
            <div class="bg-paper-dim p-3 rounded-sm border border-line flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-green-700 text-white flex items-center justify-center text-xs font-bold flex-shrink-0">
                    {{ $index + 1 }}
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-bold text-ink-900 truncate">{{ $siswa->siswa->nama }}</p>
                    <p class="text-xs text-ink-500 truncate">NISN: {{ $siswa->siswa->nisn ?? '-' }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
@endsection