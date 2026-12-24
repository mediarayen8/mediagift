{{--
    Halaman kado tidak bisa dibuka (gaya sama dengan halaman pending).
    Variabel:
      $reason    : 'expired' | 'suspended'
      $expiredAt : (opsional) Carbon, tanggal masa aktif berakhir
--}}
@php
    $isExpired = ($reason ?? 'expired') === 'expired';
    $title     = $isExpired ? 'Kado Ini Sudah Berakhir' : 'Kado Ini Sedang Ditangguhkan';
    $icon      = $isExpired ? '⌛' : '🔒';
    $iconBox   = $isExpired ? 'bg-rose-100 text-rose-500' : 'bg-slate-100 text-slate-500';
    $message   = $isExpired
        ? 'Masa aktif kado digital ini sudah habis, jadi belum bisa dibuka lagi.'
        : 'Kado digital ini sedang dinonaktifkan sementara dan belum bisa dibuka.';
    $tip       = $isExpired
        ? 'Kalau kamu penerimanya, coba hubungi pengirim kado. Pengirim bisa memperpanjang masa aktif supaya kado ini bisa dibuka lagi.'
        : 'Silakan hubungi pengirim kado atau coba lagi nanti. Kado akan bisa dibuka lagi setelah diaktifkan kembali.';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }}</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> body { font-family: 'Poppins', sans-serif; } </style>
</head>
<body class="bg-gradient-to-br from-amber-50 via-rose-50 to-pink-100 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full bg-white/90 backdrop-blur-md rounded-3xl shadow-2xl border border-amber-100 p-8 text-center">

        <div class="mx-auto w-20 h-20 {{ $iconBox }} rounded-full flex items-center justify-center text-4xl mb-4 shadow-inner">
            {{ $icon }}
        </div>

        <h1 class="text-xl font-bold text-gray-800">{{ $title }}</h1>
        <p class="text-xs text-gray-500 mt-2 leading-relaxed">{{ $message }}</p>

        @if($isExpired && !empty($expiredAt))
            <p class="mt-2 text-[11px] text-gray-400">
                Berakhir pada {{ $expiredAt->copy()->locale('id')->translatedFormat('d F Y') }}
            </p>
        @endif

        <div class="mt-6 rounded-2xl bg-amber-50/80 p-4 border border-amber-200 text-amber-900 text-xs text-left shadow-sm">
            <div class="flex items-start gap-3">
                <span class="text-base">💡</span>
                <p class="text-amber-800 leading-relaxed">{{ $tip }}</p>
            </div>
        </div>

        <div class="mt-6">
            <a href="{{ route('home') }}"
               class="block w-full rounded-2xl bg-pink-500 hover:bg-pink-600 py-3 text-center text-xs font-bold text-white shadow-lg shadow-pink-200 transition">
                Buat Kado Digital Sendiri 🎁
            </a>
        </div>

    </div>

</body>
</html>