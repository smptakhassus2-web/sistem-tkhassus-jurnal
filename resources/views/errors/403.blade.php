<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Akses Ditolak</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;1,9..144,400&family=Karla:wght@400;500;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'green-900': '#0a3a20', 'gold-500': '#c99a2c',
                        'paper': '#faf6ec', 'ink-900': '#1c2117', 'ink-500': '#6b7362',
                    },
                    fontFamily: { 'serif': ['Fraunces', 'serif'], 'sans': ['Karla', 'sans-serif'] }
                }
            }
        }
    </script>
    <style>body { font-family: 'Karla', sans-serif; background-color: #faf6ec; } .font-heading { font-family: 'Fraunces', serif; }</style>
</head>
<body class="flex items-center justify-center min-h-screen">
    <div class="text-center p-8 bg-paper rounded-sm shadow-lg border border-gray-200 max-w-md">
        <div class="text-8xl font-heading font-bold text-red-600 mb-4">403</div>
        <h1 class="text-2xl font-heading font-semibold text-ink-900 mb-3">Akses Ditolak</h1>
        <p class="text-ink-500 mb-6">{{ $exception->getMessage() ?? 'Anda tidak memiliki izin untuk mengakses halaman ini.' }}</p>
        <div class="flex gap-3 justify-center">
            <button onclick="history.back()" class="bg-green-900 hover:bg-green-800 text-white px-5 py-2 rounded-sm text-sm font-bold transition">
                ← Kembali
            </button>
            <a href="{{ url()->previous() }}" class="bg-gold-500 hover:bg-gold-400 text-green-900 px-5 py-2 rounded-sm text-sm font-bold transition border border-gold-600">
                🏠 Ke Halaman Sebelumnya
            </a>
        </div>
    </div>
</body>
</html>