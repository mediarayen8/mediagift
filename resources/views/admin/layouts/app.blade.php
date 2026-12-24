<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Dashboard') - GiftVibe</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8F9FA] text-slate-700 font-sans antialiased min-h-screen flex">

    <!-- SIDEBAR NAVIGATION -->
    <aside class="w-64 bg-white border-r border-slate-100 flex flex-col justify-between hidden md:flex fixed inset-y-0 left-0 z-50">
        <div>
            <!-- Brand Logo -->
            <div class="h-20 px-6 flex items-center border-b border-slate-100">
                <a href="{{ route('admin.templates.index') }}" class="text-lg font-bold text-slate-900 flex items-center gap-2">
                    <span class="w-8 h-8 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center text-sm shadow-xs">✨</span>
                    Gift<span class="text-rose-500">Vibe</span> <span class="text-[10px] px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 font-normal">Admin</span>
                </a>
            </div>

            <!-- Menu Navigation -->
            <nav class="p-4 space-y-6 text-sm font-medium">

                <!-- MENU UTAMA / DASHBOARD -->
                <div>
                    <div class="space-y-1">
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-2xl {{ request()->routeIs('admin.dashboard') ? 'bg-rose-50 text-rose-600 font-semibold' : 'text-slate-600 hover:bg-slate-50 transition' }}">
                            <span>📊</span> Dashboard Utama
                        </a>
                    </div>
                </div>

                <!-- OPERASIONAL HARIAN -->
                <div>
                    <p class="px-4 text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-2">Operasional</p>
                    <div class="space-y-1">
                        <a href="{{ route('admin.transactions.index') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-2xl {{ request()->routeIs('admin.transactions*') ? 'bg-rose-50 text-rose-600 font-semibold' : 'text-slate-600 hover:bg-slate-50 transition' }}">
                            <span>💳</span> Transaksi & Pesanan
                        </a>
                        <a href="{{ route('admin.generated-gifts.index') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-2xl {{ request()->routeIs('admin.generated-gifts*') ? 'bg-rose-50 text-rose-600 font-semibold' : 'text-slate-600 hover:bg-slate-50 transition' }}">
                            <span>🎁</span> Kado Pelanggan
                        </a>
                        <a href="{{ route('admin.customers.index') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-2xl {{ request()->routeIs('admin.customers*') ? 'bg-rose-50 text-rose-600 font-semibold' : 'text-slate-600 hover:bg-slate-50 transition' }}">
                            <span>👥</span> Data Pelanggan
                        </a>
                    </div>
                </div>

                <!-- MASTER DATA -->
                <div>
                    <p class="px-4 text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-2">Master Data</p>
                    <div class="space-y-1">
                        <a href="{{ route('admin.templates.index') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-2xl {{ request()->routeIs('admin.templates*') ? 'bg-rose-50 text-rose-600 font-semibold' : 'text-slate-600 hover:bg-slate-50 transition' }}">
                            <span>🎨</span> Master Template
                        </a>
                        <a href="{{ route('admin.categories.index') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-2xl {{ request()->routeIs('admin.categories*') ? 'bg-rose-50 text-rose-600 font-semibold' : 'text-slate-600 hover:bg-slate-50 transition' }}">
                            <span>🏷️</span> Master Kategori
                        </a>
                        <a href="{{ route('admin.packages.index') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-2xl {{ request()->routeIs('admin.packages*') ? 'bg-rose-50 text-rose-600 font-semibold' : 'text-slate-600 hover:bg-slate-50 transition' }}">
                            <span>💎</span> Master Paket Harga
                        </a>
                    </div>
                </div>

            </nav>
        </div>

        <!-- Sidebar Footer / Logout -->
        <div class="p-4 border-t border-slate-100">
            <a href="{{ route('home') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-xs text-slate-500 hover:bg-slate-50 transition mb-1">
                <span>🌐</span> Lihat Website Utama
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-4 py-2.5 rounded-xl text-xs text-rose-600 hover:bg-rose-50 font-semibold transition text-left">
                    <span>🚪</span> Keluar Sistem
                </button>
            </form>
        </div>
    </aside>

    <!-- MAIN CONTENT AREA -->
    <div class="flex-1 md:ml-64 flex flex-col min-h-screen">
        
        <!-- Topbar -->
        <header class="h-20 bg-white/80 backdrop-blur-md border-b border-slate-100 px-8 flex justify-between items-center sticky top-0 z-40">
            <div>
                <h2 class="text-sm font-semibold text-slate-800">Panel Kontrol Master & Operasional</h2>
            </div>
            <div class="flex items-center gap-3">
                <div class="text-right">
                    <p class="text-xs font-bold text-slate-900">{{ Auth::user()->name ?? 'Administrator' }}</p>
                    <p class="text-[10px] text-slate-400">Super Admin</p>
                </div>
                <div class="w-10 h-10 rounded-full bg-rose-100 text-rose-600 font-bold flex items-center justify-center text-sm">
                    {{ substr(Auth::user()->name ?? 'A', 0, 1) }}
                </div>
            </div>
        </header>

        <!-- Dynamic Content -->
        <main class="flex-grow p-8">
            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="bg-white border-t border-slate-100 py-6 px-8 text-center text-xs text-slate-400">
            <p>&copy; {{ date('Y') }} GiftVibe SaaS Platform. All rights reserved.</p>
        </footer>

    </div>

</body>
</html>