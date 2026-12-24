<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'GiftVibe - Buat Kado Digital Interaktif')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased">

    <!-- Navbar Pelanggan -->
    <header class="bg-white border-b border-slate-100 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between">
            <a href="{{ route('home') }}" class="text-xl font-black text-rose-600 tracking-tight">
                GiftVibe✨
            </a>
            <div class="flex items-center gap-4">
                @auth
                    @if(auth()->user()->role === 'admin')
                        <a href="{{ route('admin.dashboard') }}" class="text-sm font-semibold text-slate-600 hover:text-rose-600 transition">Dashboard Admin</a>
                    @endif
                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="text-sm font-semibold text-rose-600 hover:underline">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-semibold text-slate-600 hover:text-rose-600 transition">Masuk</a>
                    <a href="{{ route('register') }}" class="bg-rose-500 hover:bg-rose-600 text-white text-sm font-semibold px-5 py-2.5 rounded-2xl shadow-sm shadow-rose-500/20 transition">Daftar Gratis</a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Konten Utama -->
    <main>
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-100 py-12 mt-20 text-center text-xs text-slate-400">
        <p>&copy; 2026 GiftVibe SaaS. Platform Kado Digital Interaktif Terbaik.</p>
    </footer>

</body>
</html>