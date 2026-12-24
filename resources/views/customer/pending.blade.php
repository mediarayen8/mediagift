<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kado Sedang Disiapkan ✨</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> body { font-family: 'Poppins', sans-serif; } </style>
</head>
<body class="bg-gradient-to-br from-amber-50 via-rose-50 to-pink-100 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full bg-white/90 backdrop-blur-md rounded-3xl shadow-2xl border border-amber-100 p-8 text-center">
        
        <!-- Icon Jam / Pending -->
        <div class="mx-auto w-20 h-20 bg-amber-100 rounded-full flex items-center justify-center text-amber-500 text-4xl mb-4 shadow-inner animate-pulse">
            ⏳
        </div>

        <h1 class="text-xl font-bold text-gray-800">Kado Sedang Menunggu Verifikasi</h1>
        <p class="text-xs text-gray-500 mt-2 leading-relaxed">
            Tautan kado digital untuk <strong class="text-gray-700">/gift/{{ $generatedWebsite->slug }}</strong> saat ini belum dapat dibuka karena pembayaran sedang dalam pengecekan oleh Administrator kami.
        </p>

        <!-- Kotak Informasi -->
        <div class="mt-6 rounded-2xl bg-amber-50/80 p-4 border border-amber-200 text-amber-900 text-xs text-left shadow-sm">
            <div class="flex items-start gap-3">
                <span class="text-base">💡</span>
                <div>
                    <strong class="block font-bold mb-1">Informasi untuk Pembuat Kado:</strong>
                    <p class="text-amber-800 leading-relaxed">
                        Mohon tunggu maksimal 1x24 jam. Setelah admin menyetujui bukti pembayaran Anda di panel admin, kado ini akan aktif otomatis dan tautan ini bisa langsung diakses! 🎉
                    </p>
                </div>
            </div>
        </div>

        <!-- Tombol Kembali -->
        <div class="mt-6">
            <a href="{{ route('home') }}" 
               class="block w-full rounded-2xl bg-pink-500 hover:bg-pink-600 py-3 text-center text-xs font-bold text-white shadow-lg shadow-pink-200 transition">
                Kembali ke Beranda Utama 🏠
            </a>
        </div>

    </div>

</body>
</html>