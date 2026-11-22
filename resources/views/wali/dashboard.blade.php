<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Wali Murid - SMP Takhassus Al-Qur'an 2</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;1,9..144,400&family=Karla:wght@400;500;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'green-900': '#0a3a20', 'green-800': '#0d4a29', 'green-700': '#106b33',
                        'gold-500': '#c99a2c', 'gold-400': '#e3b944',
                        'paper': '#faf6ec', 'paper-dim': '#f2ecdc',
                        'ink-900': '#1c2117', 'ink-700': '#3c4536', 'ink-500': '#6b7362', 'line': '#dcd3ba',
                    },
                    fontFamily: { 'serif': ['Fraunces', 'serif'], 'sans': ['Karla', 'sans-serif'] }
                }
            }
        }
    </script>
    <style>body { font-family: 'Karla', sans-serif; background-color: #faf6ec; } .font-heading { font-family: 'Fraunces', serif; }</style>
</head>
<body>
    <!-- Navbar -->
    <nav class="bg-green-900 text-paper shadow-lg border-b-2 border-gold-500">
        <div class="container mx-auto px-6 py-4 flex justify-between items-center">
            <div class="flex items-center space-x-3">
                <img src="/images/logo.png" alt="Logo" class="w-10 h-10 object-contain bg-paper rounded-full p-1" onerror="this.style.display='none'">
                <div>
                    <h1 class="text-lg font-heading font-semibold">PORTAL WALI MURID</h1>
                    <p class="text-xs text-gold-400 font-heading italic">SMP Takhassus Al-Qur'an 2</p>
                </div>
            </div>
            <div class="flex items-center space-x-4">
                <p class="text-sm font-bold hidden md:block">Wali dari: {{ $anak->nama ?? 'Siswa' }}</p>
                <form method="POST" action="/logout">
                    @csrf
                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-sm text-sm font-bold transition">Keluar</button>
                </form>
            </div>
        </div>
    </nav>

    <!-- Konten Utama -->
    <div class="container mx-auto p-6 max-w-5xl">
        
        @if($anak)
        <!-- Profil Anak -->
        <div class="bg-paper rounded-sm shadow-md p-6 mb-6 border-l-4 border-gold-500 border border-line flex items-center space-x-6">
            <div class="bg-green-050 w-20 h-20 rounded-full flex items-center justify-center text-3xl border border-green-700 flex-shrink-0">👤</div>
            <div>
                <h2 class="text-2xl font-heading font-semibold text-ink-900">{{ $anak->nama }}</h2>
                <p class="text-ink-500 text-sm">NISN: {{ $anak->nisn ?? '-' }} • NIPD: {{ $anak->nipd ?? '-' }} • Kelas: {{ $anak->rombels->first()->kode ?? 'Belum ada kelas' }}</p>
                <p class="text-ink-500 text-xs mt-1">📍 {{ $anak->dusun ?? '-' }}, {{ $anak->kelurahan ?? '-' }}, {{ $anak->kecamatan ?? '-' }}, {{ $anak->kabupaten ?? '-' }}</p>
            </div>
        </div>

        <!-- 🔴 BARU: Catatan Wali Kelas (Full Width, Paling Atas) -->
        <div class="bg-paper rounded-sm shadow-md p-6 mb-6 border-l-4 border-blue-600 border border-line md:col-span-2">
            <h3 class="text-lg font-heading font-semibold text-ink-900 mb-3 flex items-center gap-2">
                📌 Catatan Khusus dari Wali Kelas
            </h3>
            @if($catatanTerbaru)
                <div class="bg-blue-050 p-4 rounded-sm border border-blue-200">
                    <p class="text-ink-900 text-sm leading-relaxed whitespace-pre-line">{{ $catatanTerbaru->isi_catatan }}</p>
                    <p class="text-xs text-ink-500 mt-3 text-right">
                        Ditulis oleh: {{ $catatanTerbaru->guru->nama ?? 'Wali Kelas' }} • {{ \Carbon\Carbon::parse($catatanTerbaru->tanggal)->isoFormat('D MMMM Y') }}
                    </p>
                </div>
            @else
                <div class="bg-paper-dim p-4 rounded-sm border border-line text-center">
                    <p class="text-ink-500 italic text-sm">Belum ada catatan khusus dari Wali Kelas untuk periode ini.</p>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <!-- Rekap Absensi -->
            <div class="bg-paper rounded-sm shadow-md p-6 border border-line">
                <h3 class="text-lg font-heading font-semibold text-ink-900 mb-4 border-b border-line pb-2">📊 Rekap Absensi Bulan Ini</h3>
                <div class="grid grid-cols-2 gap-4 text-center">
                    <div class="bg-green-050 p-4 rounded-sm border border-green-700">
                        <p class="text-3xl font-heading font-bold text-green-800">{{ $absensiBulanIni['H'] ?? 0 }}</p>
                        <p class="text-xs font-bold text-green-900">HADIR</p>
                    </div>
                    <div class="bg-paper-dim p-4 rounded-sm border border-gold-500">
                        <p class="text-3xl font-heading font-bold text-gold-600">{{ $absensiBulanIni['S'] ?? 0 }}</p>
                        <p class="text-xs font-bold text-ink-700">SAKIT</p>
                    </div>
                    <div class="bg-green-050 p-4 rounded-sm border border-green-600">
                        <p class="text-3xl font-heading font-bold text-green-700">{{ $absensiBulanIni['I'] ?? 0 }}</p>
                        <p class="text-xs font-bold text-green-900">IZIN</p>
                    </div>
                    <div class="bg-red-50 p-4 rounded-sm border border-red-600">
                        <p class="text-3xl font-heading font-bold text-red-600">{{ $absensiBulanIni['A'] ?? 0 }}</p>
                        <p class="text-xs font-bold text-red-800">ALPHA</p>
                    </div>
                </div>
            </div>

            <!-- Progres Tahfidz -->
            <div class="bg-paper rounded-sm shadow-md p-6 border border-line">
                <h3 class="text-lg font-heading font-semibold text-ink-900 mb-4 border-b border-line pb-2">📖 Progres Tahfidz Terbaru</h3>
                <div class="space-y-3 max-h-64 overflow-y-auto pr-2">
                    @forelse($tahfidzTerbaru as $item)
                    <div class="bg-paper-dim p-3 rounded-sm border border-line flex justify-between items-center">
                        <div>
                            <p class="font-bold text-ink-900 text-sm">Juz {{ $item->juz }} • {{ $item->surat }}</p>
                            <p class="text-xs text-ink-500">Ayat {{ $item->ayat_awal }} - {{ $item->ayat_akhir }} • Oleh: {{ $item->guru->nama ?? 'Guru' }}</p>
                        </div>
                        <span class="text-xs font-bold px-2 py-1 rounded-sm {{ $item->nilai == 'Lancar' ? 'bg-green-050 text-green-800 border border-green-700' : 'bg-gold-500 text-green-900 border border-gold-600' }}">
                            {{ $item->nilai }}
                        </span>
                    </div>
                    @empty
                    <p class="text-ink-500 italic text-center py-4">Belum ada data setoran hafalan.</p>
                    @endforelse
                </div>
            </div>

            <!-- Progres BTQ Terbaru (Full Width) -->
            <div class="bg-paper rounded-sm shadow-md p-6 border border-line md:col-span-2">
                <h3 class="text-lg font-heading font-semibold text-ink-900 mb-4 border-b border-line pb-2">📗 Progres BTQ Terbaru</h3>
                <div class="space-y-3 max-h-64 overflow-y-auto pr-2">
                    @forelse($btqTerbaru as $item)
                    <div class="bg-paper-dim p-3 rounded-sm border border-line">
                        <div class="flex justify-between items-start">
                            <div class="flex-1">
                                <p class="font-bold text-ink-900 text-sm">
                                    @if($item->jilid)
                                        📘 {{ $item->jilid }} <span class="text-ink-500 font-normal">(Hal. {{ $item->halaman }})</span>
                                    @elseif($item->juz)
                                        📗 Juz {{ $item->juz }}: {{ $item->surat }} <span class="text-ink-500 font-normal">(Ayat {{ $item->ayat_awal }} - {{ $item->ayat_akhir }})</span>
                                    @else
                                        Materi Tidak Spesifik
                                    @endif
                                </p>
                                <p class="text-xs text-ink-500 mt-1">📅 {{ \Carbon\Carbon::parse($item->tanggal)->isoFormat('D MMM Y') }} • 👨‍🏫 {{ $item->pembina->nama ?? 'Pembina' }} • Kelompok: {{ $item->kelompok->nama_kelompok ?? '-' }}</p>
                                @if($item->catatan)
                                    <p class="text-xs text-ink-700 mt-2 italic bg-white p-2 rounded-sm border border-line">📝 {{ $item->catatan }}</p>
                                @endif
                            </div>
                            <span class="text-xs font-bold px-2 py-1 rounded-sm ml-3 flex-shrink-0 {{ $item->nilai == 'Lancar' ? 'bg-green-050 text-green-800 border border-green-700' : ($item->nilai == 'Kurang' ? 'bg-red-50 text-red-700 border border-red-600' : 'bg-gold-500 text-green-900 border border-gold-600') }}">
                                {{ $item->nilai }}
                            </span>
                        </div>
                    </div>
                    @empty
                    <p class="text-ink-500 italic text-center py-4">Belum ada data penilaian BTQ.</p>
                    @endforelse
                </div>
            </div>

            <!-- Jurnal Mengajar Hari Ini (Full Width) -->
            <div class="bg-paper rounded-sm shadow-md p-6 border border-line md:col-span-2">
                <h3 class="text-lg font-heading font-semibold text-ink-900 mb-4 border-b border-line pb-2">📝 Jurnal Mengajar Hari Ini</h3>
                <div class="space-y-3 max-h-64 overflow-y-auto pr-2">
                    @forelse($jurnalHariIni as $jurnal)
                    <div class="bg-paper-dim p-3 rounded-sm border border-line">
                        <div class="flex justify-between items-start mb-2">
                            <div>
                                <p class="font-bold text-ink-900 text-sm">{{ $jurnal->ceklok->jadwal->mapel->nama ?? 'Mapel Umum' }}</p>
                                <p class="text-xs text-ink-500">👨‍🏫 {{ $jurnal->ceklok->guru->nama ?? 'Guru' }} • 🕒 {{ \Carbon\Carbon::parse($jurnal->ceklok->waktu_mulai)->format('H:i') }}</p>
                            </div>
                        </div>
                        <div class="text-sm text-ink-700 space-y-1">
                            <p><span class="font-bold text-xs text-ink-500 uppercase">Materi:</span> {{ $jurnal->materi ?? '-' }}</p>
                            <p><span class="font-bold text-xs text-ink-500 uppercase">Metode:</span> {{ $jurnal->metode ?? '-' }}</p>
                        </div>
                    </div>
                    @empty
                    <p class="text-ink-500 italic text-center py-4">Tidak ada kegiatan belajar mengajar tercatat untuk hari ini.</p>
                    @endforelse
                </div>
            </div>

        </div>
        @else
        <!-- Jika Tidak Ada Anak Terhubung -->
        <div class="bg-yellow-50 border-l-4 border-gold-500 p-6 rounded-sm text-ink-700">
            <p class="font-bold text-lg">Data Anak Tidak Ditemukan</p>
            <p class="text-sm mt-2">Silakan hubungi administrator sekolah untuk menghubungkan akun Anda dengan data siswa.</p>
        </div>
        @endif

        <!-- Footer -->
        <div class="mt-8 text-center pb-8 border-t border-line pt-6">
            <p class="text-xs text-ink-500">© 2026 SMP Takhassus Al-Qur'an 2 • Yayasan Al-Asy'ariyyah • Mojotengah, Wonosobo</p>
        </div>
    </div>
</body>
</html>