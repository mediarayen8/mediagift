<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel') - MediaGiftDigital</title>

    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E%F0%9F%8E%81%3C/text%3E%3C/svg%3E">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Tailwind CDN: cukup untuk development. Untuk produksi sebaiknya pakai Vite + build Tailwind. --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                        display: ['Fraunces', 'Georgia', 'serif'],
                    },
                    colors: {
                        ink: '#2D2640', muted: '#6F6884', canvas: '#FBF9FE',
                        blush: { 50: '#FFF1F4', 100: '#FFE2E9', 200: '#FFC9D6', 500: '#E4678A', 600: '#D14D74', 700: '#B5385D' },
                        lilac: { 50: '#F5F1FF', 100: '#EAE2FF', 200: '#D6C8FA' },
                        peach: { 50: '#FFF4EC', 100: '#FFE4D2' },
                        mint: { 50: '#EEFAF5', 100: '#D8F3E7' },
                    },
                    boxShadow: {
                        soft: '0 10px 30px -12px rgba(120, 90, 170, 0.22)',
                        lift: '0 18px 40px -14px rgba(120, 90, 170, 0.32)',
                    },
                },
            },
        }
    </script>
    <style>
        :root { --tab-h: 4.25rem; }
        html, body { max-width: 100%; overflow-x: hidden; }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; -webkit-tap-highlight-color: transparent; }
        .safe-top { padding-top: env(safe-area-inset-top, 0px); }
        .safe-bottom { padding-bottom: env(safe-area-inset-bottom, 0px); }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f8fafc; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* Toast */
        @keyframes toast-in  { from { opacity: 0; transform: translateY(-10px) scale(.97); } to { opacity: 1; transform: none; } }
        @keyframes toast-out { to   { opacity: 0; transform: translateY(-8px) scale(.97); } }
        @keyframes toast-bar { from { transform: scaleX(1); } to { transform: scaleX(0); } }
        .toast { animation: toast-in .28s cubic-bezier(.2,.9,.3,1) both; }
        .toast.leaving { animation: toast-out .2s ease-in both; }
        .toast-bar { transform-origin: left; animation: toast-bar linear forwards; }
        @keyframes ring { 0%,100% { transform: rotate(0); } 15% { transform: rotate(14deg); } 30% { transform: rotate(-12deg); } 45% { transform: rotate(8deg); } 60% { transform: rotate(-6deg); } }
        .bell-ring { display: inline-block; transform-origin: 50% 0; animation: ring 1s ease .15s 1; }
        @keyframes pop-in { from { opacity: 0; transform: translateY(-6px) scale(.98); } to { opacity: 1; transform: none; } }
        .notif-pop { animation: pop-in .18s ease-out both; transform-origin: top right; }
        .notif-pop[hidden] { display: none; }
        @media (prefers-reduced-motion: reduce) {
            .toast, .toast.leaving, .toast-bar, .bell-ring, .notif-pop { animation: none !important; }
        }
    </style>
    @stack('styles')
</head>

@php
    /*
    |--------------------------------------------------------------------------
    | Definisi menu (satu sumber untuk sidebar desktop & drawer mobile)
    |--------------------------------------------------------------------------
    */
    $isOrdersPageSeparate = Route::has('admin.orders.index');

    $navGroups = [
        [
            'title'  => 'Operasional',
            'accent' => 'pink',
            'items'  => [
                ['route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'icon' => '📊',
                    'label' => $isOrdersPageSeparate ? 'Dashboard' : 'Dashboard & Pesanan', 'short' => 'Beranda'],
                ['route' => 'admin.orders.index', 'match' => 'admin.orders.*', 'icon' => '🧾',
                    'label' => 'Pesanan', 'short' => 'Pesanan', 'badge' => 'pending_orders'],
                ['route' => 'admin.payments.index', 'match' => 'admin.payments.*', 'icon' => '✅',
                    'label' => 'Verifikasi Pembayaran', 'short' => 'Bayar', 'badge' => 'pending_payments'],
                ['route' => 'admin.generated-websites.index', 'match' => 'admin.generated-websites.*', 'icon' => '🌐',
                    'label' => 'Kado Digital Aktif', 'short' => 'Kado'],
                ['route' => 'admin.users.index', 'match' => 'admin.users.*', 'icon' => '👥',
                    'label' => 'Daftar Pelanggan', 'short' => 'User'],
            ],
        ],
        [
            'title'  => 'Master Data',
            'accent' => 'indigo',
            'items'  => [
                ['route' => 'admin.templates.index', 'match' => 'admin.templates.*', 'icon' => '📦',
                    'label' => 'Templat Kado', 'short' => 'Templat'],
                ['route' => 'admin.template-packages.index', 'match' => 'admin.template-packages.*', 'icon' => '💰',
                    'label' => 'Paket & Harga', 'short' => 'Paket'],
                ['route' => 'admin.categories.index', 'match' => 'admin.categories.*', 'icon' => '🏷️',
                    'label' => 'Kategori Kado', 'short' => 'Kategori'],
                ['route' => 'admin.payment-settings.index', 'match' => 'admin.payment-settings.*', 'icon' => '💳',
                    'label' => 'Metode Pembayaran', 'short' => 'Metode'],
            ],
        ],
    ];

    foreach ($navGroups as $gi => $group) {
        foreach ($group['items'] as $ii => $item) {
            $navGroups[$gi]['items'][$ii]['available'] = Route::has($item['route']);
        }
    }

    $accentActive = [
        'pink'   => 'bg-blush-600 text-white font-semibold shadow-md shadow-blush-200',
        'indigo' => 'bg-indigo-500 text-white font-semibold shadow-md shadow-indigo-200',
    ];
    $accentText = [
        'pink'   => 'text-blush-600',
        'indigo' => 'text-indigo-600',
    ];

    $mobileBarRoutes = ['admin.dashboard', 'admin.orders.index', 'admin.payments.index', 'admin.templates.index'];

    $badges = $adminBadges ?? [];
    $totalPendingBadge = ($badges['pending_orders'] ?? 0) + ($badges['pending_payments'] ?? 0);
    $adminName = Auth::user()->name ?? 'Administrator';
    $adminInitial = mb_strtoupper(mb_substr($adminName, 0, 1));

    $pendingUrl = Route::has('admin.notifications.pending') ? route('admin.notifications.pending') : '';
@endphp

<body class="bg-[#f8fafc] text-slate-700 min-h-screen w-full flex flex-col md:flex-row antialiased pb-24 md:pb-0">

    {{-- Wadah toast: pojok kanan atas di PC, lebar penuh di HP --}}
    <div id="toastRoot" aria-live="polite" aria-atomic="false"
         class="pointer-events-none fixed inset-x-0 top-16 z-[70] flex flex-col items-stretch gap-2.5 px-3 md:inset-x-auto md:right-6 md:top-20 md:w-[24rem] md:px-0"></div>

    {{-- Panel pusat notifikasi (dibuka dari lonceng) --}}
    @if($pendingUrl)
        <div id="notifPanel" hidden role="dialog" aria-label="Pemberitahuan verifikasi pembayaran"
             class="notif-pop fixed inset-x-3 top-16 z-[65] overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-lift md:inset-x-auto md:right-6 md:top-20 md:w-[24rem]">
            <div class="flex items-center justify-between gap-3 bg-gradient-to-r from-blush-50 to-lilac-50 px-4 py-3.5">
                <div class="min-w-0">
                    <h4 class="font-display text-base font-bold text-ink">Menunggu verifikasi</h4>
                    <p class="text-[11px] text-muted">Bukti bayar dari customer</p>
                </div>
                <span id="notifCount" class="shrink-0 rounded-full bg-white px-2.5 py-1 text-[11px] font-bold text-blush-700 ring-1 ring-blush-100">...</span>
            </div>

            <ul id="notifList" class="max-h-[55vh] divide-y divide-slate-100 overflow-y-auto">
                <li class="px-4 py-8 text-center text-xs text-muted">Memuat...</li>
            </ul>

            <div class="space-y-3 border-t border-slate-100 bg-slate-50/60 px-4 py-3">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-xs font-semibold text-slate-600">Bunyi saat ada pembayaran baru</span>
                    <button type="button" id="soundToggle" role="switch" aria-checked="false" aria-label="Bunyi pemberitahuan"
                            class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition-colors">
                        <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform"></span>
                    </button>
                </div>
                @if(Route::has('admin.payments.index'))
                    <a href="{{ route('admin.payments.index') }}"
                       class="flex min-h-[40px] items-center justify-center rounded-full bg-ink text-xs font-bold text-white transition hover:bg-ink/90">Buka halaman verifikasi</a>
                @endif
            </div>
        </div>
    @endif

    {{-- ========================================== --}}
    {{-- 1. SIDEBAR DESKTOP (muncul mulai md: 768px) --}}
    {{-- ========================================== --}}
    <aside class="w-64 bg-white border-r border-slate-100 flex-col hidden md:flex fixed inset-y-0 left-0 z-50 shadow-sm">
        <a href="{{ route('admin.dashboard') }}" class="group p-5 border-b border-slate-100 flex items-center gap-3 shrink-0 transition">
            <div class="relative grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-2xl bg-gradient-to-tr from-blush-500 via-blush-600 to-lilac-200 text-white shadow-soft transition group-hover:scale-105" aria-hidden="true">
                <svg class="h-5 w-5 fill-current drop-shadow-sm" viewBox="0 0 24 24">
                    <path d="M20 7h-4V5c0-1.1-.9-2-2-2h-4c-1.1 0-2 .9-2 2v2H4c-1.1 0-2 .9-2 2v11c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V9c0-1.1-.9-2-2-2zM10 5h4v2h-4V5zm10 15H4V9h16v11z"/>
                    <path d="M12 11c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3zm0 4c-.55 0-1-.45-1-1s.45-1 1-1 1 .45 1 1-.45 1-1 1z" opacity=".3"/>
                </svg>
                <div class="absolute -right-2 -top-2 h-4 w-4 rounded-full bg-peach-100/80 blur-[2px]"></div>
            </div>
            <div class="flex min-w-0 flex-col">
                <span class="truncate font-display text-lg font-bold tracking-tight text-ink">
                    Media<span class="text-blush-600">Gift</span>Digital
                </span>
                <span class="text-[10px] font-semibold uppercase tracking-widest text-muted">Admin Panel</span>
            </div>
        </a>

        {{-- Navigasi Desktop --}}
        <nav class="flex-1 overflow-y-auto p-4 space-y-6 text-xs font-medium" aria-label="Navigasi admin">
            @foreach($navGroups as $group)
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider px-4 mb-2 block {{ $accentText[$group['accent']] ?? 'text-slate-400' }}">
                        {{ $group['title'] }}
                    </span>
                    <div class="space-y-1">
                        @foreach($group['items'] as $item)
                            @php
                                $active = request()->routeIs($item['match']);
                                $count  = isset($item['badge']) ? ($badges[$item['badge']] ?? 0) : 0;
                            @endphp
                            <a href="{{ $item['available'] ? route($item['route']) : '#' }}"
                               @if($active) aria-current="page" @endif
                               @if(!$item['available']) onclick="return false" title="Halaman ini belum dibuat" @endif
                               class="flex items-center gap-3 px-4 py-3 rounded-2xl transition {{ $active ? $accentActive[$group['accent']] : 'text-slate-600 hover:bg-slate-50' }} {{ $item['available'] ? '' : 'opacity-50 cursor-not-allowed' }}">
                                <span class="text-sm shrink-0">{{ $item['icon'] }}</span>
                                <span class="flex-1 truncate">{{ $item['label'] }}</span>
                                @if(!$item['available'])
                                    <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded-full bg-slate-100 text-slate-400">Segera</span>
                                @endif
                                @if(isset($item['badge']))
                                    <span data-badge="{{ $item['badge'] }}" @if($count <= 0) style="display:none" @endif
                                          class="text-[10px] font-bold min-w-[1.25rem] text-center px-1.5 py-0.5 rounded-full {{ $active ? 'bg-white/90 text-blush-600' : 'bg-rose-500 text-white' }}">{{ $count > 99 ? '99+' : $count }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        {{-- Profil & Keluar Desktop --}}
        <div class="p-4 border-t border-slate-100 bg-slate-50/50 shrink-0">
            <div class="flex items-center gap-3 p-2 mb-3">
                <div class="w-8 h-8 rounded-full bg-blush-100 text-blush-700 font-bold flex items-center justify-center text-xs shrink-0">{{ $adminInitial }}</div>
                <div class="min-w-0 flex-1">
                    <strong class="text-xs text-slate-800 block truncate font-bold">{{ $adminName }}</strong>
                    <span class="text-[10px] text-slate-400 block truncate">{{ Auth::user()->email ?? '-' }}</span>
                </div>
            </div>
            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full bg-white hover:bg-red-50 text-red-600 border border-slate-200 hover:border-red-100 text-xs font-bold py-2.5 rounded-xl transition flex items-center justify-center gap-2 shadow-sm">
                    <span>🚪</span> Keluar Sistem
                </button>
            </form>
        </div>
    </aside>

    {{-- ========================================== --}}
    {{-- 2. KONTEN UTAMA & HEADER                    --}}
    {{-- ========================================== --}}
    <div class="flex-1 md:ml-64 flex flex-col min-h-screen min-w-0 w-full">

        <header class="safe-top bg-white/90 backdrop-blur-md border-b border-slate-100 px-4 sm:px-6 md:px-8 py-3 md:py-4 flex justify-between items-center gap-2 sm:gap-3 sticky top-0 z-40 shadow-sm">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                {{-- Logo ikon sama dengan customer pada tampilan mobile --}}
                <a href="{{ route('admin.dashboard') }}" class="relative grid h-9 w-9 shrink-0 place-items-center overflow-hidden rounded-2xl bg-gradient-to-tr from-blush-500 via-blush-600 to-lilac-200 text-white shadow-soft md:hidden" aria-label="MediaGiftDigital Admin">
                    <svg class="h-4 w-4 fill-current drop-shadow-sm" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M20 7h-4V5c0-1.1-.9-2-2-2h-4c-1.1 0-2 .9-2 2v2H4c-1.1 0-2 .9-2 2v11c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V9c0-1.1-.9-2-2-2zM10 5h4v2h-4V5zm10 15H4V9h16v11z"/>
                        <path d="M12 11c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3zm0 4c-.55 0-1-.45-1-1s.45-1 1-1 1 .45 1 1-.45 1-1 1z" opacity=".3"/>
                    </svg>
                    <div class="absolute -right-2 -top-2 h-4 w-4 rounded-full bg-peach-100/80 blur-[2px]"></div>
                </a>
                <div class="min-w-0">
                    <h2 class="truncate font-display text-xs font-bold tracking-tight text-ink md:font-sans md:text-xs md:uppercase md:tracking-wider md:text-slate-400">
                        <span class="md:hidden">Media<span class="text-blush-600">Gift</span>Digital</span>
                        <span class="hidden md:inline">Control Panel</span>
                    </h2>
                    <h3 class="text-xs sm:text-sm font-extrabold text-slate-800 truncate">@yield('header_title', 'Dashboard Utama')</h3>
                </div>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                @yield('header_actions')

                {{-- Lonceng: pusat pemberitahuan verifikasi pembayaran --}}
                @if($pendingUrl)
                    <button type="button" id="bellBtn" aria-haspopup="true" aria-expanded="false" aria-controls="notifPanel"
                            class="relative grid h-9 w-9 place-items-center rounded-xl bg-slate-100 text-base text-slate-600 transition hover:bg-slate-200">
                        <span id="bellIcon" aria-hidden="true">🔔</span>
                        <span class="sr-only">Pemberitahuan verifikasi pembayaran</span>
                        <span data-bell-badge @if(($badges['pending_payments'] ?? 0) <= 0) style="display:none" @endif
                              class="absolute -right-1 -top-1 min-w-[1.1rem] rounded-full bg-rose-500 px-1 text-center text-[10px] font-bold leading-[1.1rem] text-white ring-2 ring-white">{{ ($badges['pending_payments'] ?? 0) > 99 ? '99+' : ($badges['pending_payments'] ?? 0) }}</span>
                    </button>
                @endif

                <a href="{{ route('home') }}" target="_blank" rel="noopener"
                   title="Lihat Website"
                   class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-2.5 sm:px-3.5 md:px-4 py-2 rounded-xl transition flex items-center gap-1.5">
                    <span>🌐</span>
                    <span class="hidden sm:inline">Lihat Website</span>
                </a>
            </div>
        </header>

        <main class="flex-1 w-full min-w-0 p-4 sm:p-6 md:p-8 max-w-7xl mx-auto">

            {{-- Pesan sukses/gagal tampil sebagai toast (lihat skrip di bawah).
                 Cadangan tanpa JavaScript supaya pesan tidak hilang. --}}
            <noscript>
                @if(session('success'))
                    <div class="mb-5 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-semibold">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="mb-5 p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs font-semibold">{{ session('error') }}</div>
                @endif
            </noscript>

            {{-- Error validasi form tetap inline, karena butuh dibaca berdampingan dengan form --}}
            @if($errors->any())
                <div class="mb-5 p-3.5 sm:p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs shadow-sm" role="alert">
                    <p class="font-bold mb-1">⚠️ Periksa kembali isian Anda:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    {{-- ========================================== --}}
    {{-- 3. NAVIGASI HP: bottom bar (< 768px)       --}}
    {{-- ========================================== --}}
    <nav class="md:hidden safe-bottom fixed bottom-0 inset-x-0 bg-white/95 backdrop-blur-lg border-t border-slate-200 z-50 shadow-[0_-4px_20px_-6px_rgba(15,23,42,0.08)]" aria-label="Navigasi bawah admin">
        <div class="mx-auto flex h-[var(--tab-h)] max-w-lg items-stretch px-1">
            @foreach($navGroups as $group)
                @foreach($group['items'] as $item)
                    @if(in_array($item['route'], $mobileBarRoutes) && $item['available'])
                        @php
                            $active = request()->routeIs($item['match']);
                            $count  = isset($item['badge']) ? ($badges[$item['badge']] ?? 0) : 0;
                        @endphp
                        <a href="{{ route($item['route']) }}"
                           @if($active) aria-current="page" @endif
                           class="relative flex flex-1 flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-xl transition {{ $active ? 'text-blush-600 font-bold' : 'text-slate-400 hover:text-slate-600' }}">
                            <span class="relative text-lg leading-none">
                                {{ $item['icon'] }}
                                @if(isset($item['badge']))
                                    <span data-badge="{{ $item['badge'] }}" @if($count <= 0) style="display:none" @endif
                                          class="absolute -right-2.5 -top-1.5 min-w-[1.05rem] rounded-full bg-rose-500 px-1 text-center text-[9px] font-bold leading-4 text-white">{{ $count > 99 ? '99+' : $count }}</span>
                                @endif
                            </span>
                            <span class="text-[10px] truncate max-w-full">{{ $item['short'] ?? \Illuminate\Support\Str::words($item['label'], 1, '') }}</span>
                        </a>
                    @endif
                @endforeach
            @endforeach

            <button type="button" id="mobileMenuOpen" aria-controls="mobileDrawer" aria-expanded="false"
                    class="relative flex flex-1 flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-xl text-slate-400 hover:text-slate-600 transition">
                <span class="relative text-lg leading-none">
                    ☰
                    <span data-badge-dot @if($totalPendingBadge <= 0) style="display:none" @endif
                          class="absolute -right-2 -top-1 h-2 w-2 rounded-full bg-rose-500"></span>
                </span>
                <span class="text-[10px]">Menu</span>
            </button>
        </div>
    </nav>

    {{-- ========================================== --}}
    {{-- 4. DRAWER MENU HP (< 768px)                --}}
    {{-- ========================================== --}}
    <div id="mobileDrawer" class="md:hidden fixed inset-0 z-[60] hidden" role="dialog" aria-modal="true" aria-label="Menu admin">
        <div id="mobileBackdrop" class="absolute inset-0 bg-slate-900/40 backdrop-blur-[1px]"></div>
        <div class="absolute bottom-0 inset-x-0 bg-white rounded-t-3xl p-5 max-h-[85vh] overflow-y-auto shadow-2xl"
             style="padding-bottom: calc(var(--tab-h) + env(safe-area-inset-bottom, 0px) + 1rem)">
            <div class="mx-auto mb-3 h-1.5 w-10 rounded-full bg-slate-200" aria-hidden="true"></div>

            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="relative grid h-8 w-8 shrink-0 place-items-center overflow-hidden rounded-xl bg-gradient-to-tr from-blush-500 via-blush-600 to-lilac-200 text-white shadow-soft" aria-hidden="true">
                        <svg class="h-4 w-4 fill-current" viewBox="0 0 24 24">
                            <path d="M20 7h-4V5c0-1.1-.9-2-2-2h-4c-1.1 0-2 .9-2 2v2H4c-1.1 0-2 .9-2 2v11c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V9c0-1.1-.9-2-2-2zM10 5h4v2h-4V5zm10 15H4V9h16v11z"/>
                            <path d="M12 11c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3zm0 4c-.55 0-1-.45-1-1s.45-1 1-1 1 .45 1 1-.45 1-1 1z" opacity=".3"/>
                        </svg>
                    </div>
                    <h4 class="truncate font-display text-base font-bold text-ink">
                        Media<span class="text-blush-600">Gift</span>Digital
                    </h4>
                </div>
                <button type="button" id="mobileMenuClose" class="grid h-8 w-8 place-items-center rounded-full bg-slate-100 text-slate-500 hover:text-slate-700 text-base shrink-0" aria-label="Tutup menu">✕</button>
            </div>

            @foreach($navGroups as $group)
                <span class="text-[10px] font-bold uppercase tracking-wider mb-2 mt-4 block {{ $accentText[$group['accent']] ?? 'text-slate-400' }}">{{ $group['title'] }}</span>
                <div class="grid grid-cols-1 min-[360px]:grid-cols-2 gap-2">
                    @foreach($group['items'] as $item)
                        @php
                            $active = request()->routeIs($item['match']);
                            $count  = isset($item['badge']) ? ($badges[$item['badge']] ?? 0) : 0;
                        @endphp
                        <a href="{{ $item['available'] ? route($item['route']) : '#' }}"
                           @if(!$item['available']) onclick="return false" @endif
                           class="flex items-center gap-2 px-3 py-3 rounded-2xl text-xs transition {{ $active ? $accentActive[$group['accent']] : 'bg-slate-50 text-slate-600 hover:bg-slate-100' }} {{ $item['available'] ? '' : 'opacity-50 cursor-not-allowed' }}">
                            <span class="text-sm shrink-0">{{ $item['icon'] }}</span>
                            <span class="flex-1 leading-tight truncate">{{ $item['label'] }}</span>
                            @if(!$item['available'])
                                <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded-full bg-slate-200 text-slate-400 shrink-0">Segera</span>
                            @endif
                            @if(isset($item['badge']))
                                <span data-badge="{{ $item['badge'] }}" @if($count <= 0) style="display:none" @endif
                                      class="text-[10px] font-bold px-1.5 py-0.5 rounded-full shrink-0 {{ $active ? 'bg-white/90 text-blush-600' : 'bg-rose-500 text-white' }}">{{ $count > 99 ? '99+' : $count }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach

            <div class="mt-5 pt-4 border-t border-slate-100 flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-blush-100 text-blush-700 font-bold flex items-center justify-center text-xs shrink-0">{{ $adminInitial }}</div>
                <div class="min-w-0 flex-1">
                    <strong class="text-xs text-slate-800 block truncate">{{ $adminName }}</strong>
                    <span class="text-[10px] text-slate-400 block truncate">{{ Auth::user()->email ?? '-' }}</span>
                </div>
                <form action="{{ route('admin.logout') }}" method="POST" class="shrink-0">
                    @csrf
                    <button type="submit" class="text-xs font-bold text-red-600 bg-red-50 hover:bg-red-100 px-3 py-2 rounded-xl transition">🚪 Keluar</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Menu HP: buka/tutup drawer --}}
    <script>
        (function () {
            var drawer = document.getElementById('mobileDrawer');
            var openBtn = document.getElementById('mobileMenuOpen');
            var closeBtn = document.getElementById('mobileMenuClose');
            var backdrop = document.getElementById('mobileBackdrop');
            if (!drawer || !openBtn) return;

            function setOpen(state) {
                drawer.classList.toggle('hidden', !state);
                openBtn.setAttribute('aria-expanded', state ? 'true' : 'false');
                document.body.style.overflow = state ? 'hidden' : '';
            }
            openBtn.addEventListener('click', function () { setOpen(true); });
            closeBtn.addEventListener('click', function () { setOpen(false); });
            backdrop.addEventListener('click', function () { setOpen(false); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });

            var mq = window.matchMedia('(min-width: 768px)');
            var onResize = function (ev) { if (ev.matches) setOpen(false); };
            if (mq.addEventListener) mq.addEventListener('change', onResize); else mq.addListener(onResize);
        })();
    </script>

    {{-- Toast + pusat notifikasi verifikasi pembayaran --}}
    <script>
        (function () {
            var CFG = {
                url: @json($pendingUrl),
                pendingPayments: {{ (int) ($badges['pending_payments'] ?? 0) }},
                pendingOrders: {{ (int) ($badges['pending_orders'] ?? 0) }},
                paymentsHref: @json(Route::has('admin.payments.index') ? route('admin.payments.index') : ''),
                interval: 30000
            };
            var FLASH = @json(['success' => session('success'), 'error' => session('error')]);

            var root = document.getElementById('toastRoot');
            var baseTitle = document.title;
            var onPaymentsPage = /\/admin\/payments/.test(location.pathname);

            /* ---------- Pembantu ---------- */
            function el(tag, cls, text) {
                var e = document.createElement(tag);
                if (cls) e.className = cls;
                if (text !== undefined && text !== null) e.textContent = text;
                return e;
            }
            function fmt(n) { return n > 99 ? '99+' : String(n); }
            function rupiah(n) { return 'Rp ' + (parseInt(n, 10) || 0).toLocaleString('id-ID'); }
            function initial(name) { var c = (name || '').trim().charAt(0); return c ? c.toUpperCase() : '?'; }
            function ago(ts) {
                var s = Math.max(0, Math.floor(Date.now() / 1000) - (parseInt(ts, 10) || 0));
                if (s < 60) return 'baru saja';
                var m = Math.floor(s / 60); if (m < 60) return m + ' menit lalu';
                var h = Math.floor(m / 60); if (h < 24) return h + ' jam lalu';
                return Math.floor(h / 24) + ' hari lalu';
            }
            function avatar(name, size) {
                return el('span', 'grid shrink-0 place-items-center rounded-full bg-gradient-to-tr from-blush-500 to-lilac-200 font-extrabold text-white ' + size, initial(name));
            }

            /* ---------- Mesin toast ---------- */
            function mount(card, duration, barClass) {
                var timer = null, bar = null;

                function dismiss() {
                    clearTimeout(timer);
                    if (!card.parentNode) return;
                    card.classList.add('leaving');
                    setTimeout(function () { if (card.parentNode) card.parentNode.removeChild(card); }, 220);
                }

                var close = el('button', 'absolute right-2 top-2 grid h-8 w-8 place-items-center rounded-full text-sm text-slate-400 transition hover:bg-slate-100 hover:text-slate-600', '✕');
                close.type = 'button';
                close.setAttribute('aria-label', 'Tutup pemberitahuan');
                close.addEventListener('click', dismiss);
                card.appendChild(close);

                if (duration > 0) {
                    bar = el('div', 'toast-bar absolute inset-x-0 bottom-0 h-1 ' + barClass);
                    bar.style.animationDuration = duration + 'ms';
                    card.appendChild(bar);
                    timer = setTimeout(dismiss, duration);
                    card.addEventListener('mouseenter', function () { clearTimeout(timer); bar.style.animationPlayState = 'paused'; });
                    card.addEventListener('mouseleave', function () { bar.style.animationPlayState = 'running'; timer = setTimeout(dismiss, 2500); });
                }

                while (root.children.length >= 4) root.removeChild(root.firstElementChild);
                root.appendChild(card);
                return { dismiss: dismiss };
            }

            /* Toast biasa: sukses, gagal, info */
            var KINDS = {
                success: { icon: '✨', bubble: 'bg-mint-100',  stripe: 'bg-emerald-400', bar: 'bg-emerald-300', role: 'status' },
                error:   { icon: '⚠️', bubble: 'bg-rose-100',  stripe: 'bg-rose-400',    bar: 'bg-rose-300',    role: 'alert' },
                info:    { icon: 'ℹ️', bubble: 'bg-lilac-100', stripe: 'bg-lilac-200',   bar: 'bg-lilac-200',   role: 'status' }
            };

            function toast(o) {
                if (!root) return;
                var k = KINDS[o.type] || KINDS.info;
                var card = el('div', 'toast pointer-events-auto relative overflow-hidden rounded-2xl bg-white p-3.5 pl-5 pr-11 shadow-lift ring-1 ring-slate-100');
                card.setAttribute('role', k.role);
                card.appendChild(el('span', 'absolute inset-y-0 left-0 w-1.5 ' + k.stripe));

                var row = el('div', 'flex items-start gap-3');
                var ic = el('span', 'grid h-9 w-9 shrink-0 place-items-center rounded-xl text-base ' + k.bubble, k.icon);
                ic.setAttribute('aria-hidden', 'true');
                var body = el('div', 'min-w-0 flex-1 pt-0.5');
                if (o.title) body.appendChild(el('p', 'text-[13px] font-extrabold text-ink', o.title));
                if (o.message) body.appendChild(el('p', 'text-xs leading-relaxed text-muted' + (o.title ? ' mt-0.5' : ''), o.message));
                row.appendChild(ic); row.appendChild(body);
                card.appendChild(row);

                return mount(card, o.duration === undefined ? 6000 : o.duration, k.bar);
            }
            window.adminToast = toast;

            /* Toast khusus: pembayaran baru menunggu verifikasi */
            function verifyToast(item, count, opts) {
                if (!root) return;
                opts = opts || {};
                var card = el('div', 'toast pointer-events-auto relative overflow-hidden rounded-3xl bg-white shadow-lift ring-1 ring-blush-100');
                card.setAttribute('role', 'alert');
                card.appendChild(el('div', 'h-1 bg-gradient-to-r from-blush-500 via-blush-600 to-lilac-200'));

                var wrap = el('div', 'p-4 pr-11');

                var head = el('div', 'flex items-center gap-3');
                var bubble = el('span', 'bell-ring grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-blush-50 text-lg ring-1 ring-blush-100', '🔔');
                bubble.setAttribute('aria-hidden', 'true');
                var ht = el('div', 'min-w-0');
                ht.appendChild(el('p', 'text-sm font-extrabold leading-tight text-ink', opts.title || 'Pembayaran baru masuk'));
                ht.appendChild(el('p', 'mt-0.5 text-[11px] text-muted', opts.subtitle || ('Menunggu verifikasi · ' + ago(item && item.ts))));
                head.appendChild(bubble); head.appendChild(ht);
                wrap.appendChild(head);

                if (item) {
                    var box = el('div', 'mt-3 flex items-center gap-3 rounded-2xl bg-slate-50 p-3');
                    box.appendChild(avatar(item.customer, 'h-10 w-10 text-sm'));
                    var mid = el('div', 'min-w-0 flex-1');
                    mid.appendChild(el('p', 'truncate text-[13px] font-bold text-ink', item.customer || 'Pelanggan'));
                    mid.appendChild(el('p', 'truncate text-[11px] text-muted', item.template || 'Kado digital'));
                    var right = el('div', 'shrink-0 text-right');
                    right.appendChild(el('p', 'text-[13px] font-extrabold text-blush-700', rupiah(item.amount)));
                    right.appendChild(el('p', 'font-mono text-[10px] text-slate-400', item.order_number || ''));
                    box.appendChild(mid); box.appendChild(right);
                    wrap.appendChild(box);
                }

                if (count > 1) {
                    wrap.appendChild(el('p', 'mt-2 text-[11px] font-semibold text-muted', '+ ' + (count - 1) + ' pembayaran lain juga menunggu'));
                }

                var actions = el('div', 'mt-3 flex items-center gap-2');
                var go = el(onPaymentsPage ? 'button' : 'a', 'inline-flex min-h-[40px] flex-1 items-center justify-center rounded-full bg-ink px-4 text-xs font-bold text-white transition hover:bg-ink/90',
                    onPaymentsPage ? 'Muat ulang daftar' : 'Verifikasi sekarang');
                if (onPaymentsPage) { go.type = 'button'; go.addEventListener('click', function () { location.reload(); }); }
                else go.href = CFG.paymentsHref;
                var later = el('button', 'inline-flex min-h-[40px] items-center justify-center rounded-full px-4 text-xs font-bold text-muted ring-1 ring-slate-200 transition hover:bg-slate-50', 'Nanti');
                later.type = 'button';
                actions.appendChild(go); actions.appendChild(later);
                wrap.appendChild(actions);

                card.appendChild(wrap);
                var handle = mount(card, 0, '');
                later.addEventListener('click', handle.dismiss);
            }

            // Pesan flash dari server (hasil setujui/tolak, simpan, hapus, dan sebagainya)
            if (FLASH.success) toast({ type: 'success', title: 'Berhasil', message: FLASH.success });
            if (FLASH.error)   toast({ type: 'error',   title: 'Gagal',    message: FLASH.error, duration: 9000 });

            /* ---------- Lencana, judul tab, ikon lonceng ---------- */
            function setBadge(n) {
                document.querySelectorAll('[data-badge="pending_payments"], [data-bell-badge]').forEach(function (b) {
                    b.textContent = fmt(n);
                    b.style.display = n > 0 ? '' : 'none';
                });
                var dotOn = n > 0 || CFG.pendingOrders > 0;
                document.querySelectorAll('[data-badge-dot]').forEach(function (d) { d.style.display = dotOn ? '' : 'none'; });
                document.title = (n > 0 ? '(' + fmt(n) + ') ' : '') + baseTitle;
            }
            setBadge(CFG.pendingPayments);

            /* ---------- Bunyi (opsional, mati secara bawaan) ---------- */
            var soundBtn = document.getElementById('soundToggle');
            var audioCtx = null;

            function soundOn() { try { return localStorage.getItem('admin:sound') === '1'; } catch (e) { return false; } }
            function paintSound() {
                if (!soundBtn) return;
                var on = soundOn();
                soundBtn.setAttribute('aria-checked', on ? 'true' : 'false');
                soundBtn.classList.toggle('bg-blush-500', on);
                soundBtn.classList.toggle('bg-slate-300', !on);
                var knob = soundBtn.firstElementChild;
                if (knob) knob.style.transform = on ? 'translateX(1.1rem)' : 'translateX(0)';
            }
            function ctx() {
                if (!audioCtx) { var AC = window.AudioContext || window.webkitAudioContext; if (AC) audioCtx = new AC(); }
                return audioCtx;
            }
            function beep() {
                if (!soundOn()) return;
                var c = ctx(); if (!c) return;
                if (c.state === 'suspended' && c.resume) c.resume();
                [880, 1175].forEach(function (freq, i) {
                    var o = c.createOscillator(), g = c.createGain(), t0 = c.currentTime + i * 0.16;
                    o.type = 'sine'; o.frequency.value = freq;
                    g.gain.setValueAtTime(0.0001, t0);
                    g.gain.exponentialRampToValueAtTime(0.18, t0 + 0.02);
                    g.gain.exponentialRampToValueAtTime(0.0001, t0 + 0.28);
                    o.connect(g); g.connect(c.destination); o.start(t0); o.stop(t0 + 0.3);
                });
            }
            if (soundBtn) {
                paintSound();
                soundBtn.addEventListener('click', function () {
                    var next = !soundOn();
                    try { localStorage.setItem('admin:sound', next ? '1' : '0'); } catch (e) {}
                    paintSound();
                    if (next) { ctx(); beep(); }
                });
            }

            /* ---------- Pusat notifikasi (lonceng di header) ---------- */
            var bellBtn = document.getElementById('bellBtn');
            var panel = document.getElementById('notifPanel');
            var listEl = document.getElementById('notifList');
            var countEl = document.getElementById('notifCount');

            function renderList(items, n) {
                if (!listEl) return;
                listEl.innerHTML = '';
                if (countEl) { countEl.textContent = n > 0 ? n + ' menunggu' : 'Kosong'; }

                if (!items.length) {
                    var empty = el('li', 'px-6 py-10 text-center');
                    empty.appendChild(el('p', 'text-3xl', '🎉'));
                    empty.appendChild(el('p', 'mt-2 text-sm font-extrabold text-ink', 'Semua sudah beres'));
                    empty.appendChild(el('p', 'mt-0.5 text-xs text-muted', 'Tidak ada pembayaran yang menunggu verifikasi.'));
                    listEl.appendChild(empty);
                    return;
                }
                items.forEach(function (it) {
                    var li = el('li');
                    var a = el('a', 'flex items-center gap-3 px-4 py-3.5 transition hover:bg-slate-50');
                    a.href = CFG.paymentsHref || '#';
                    a.appendChild(avatar(it.customer, 'h-10 w-10 text-sm'));
                    var mid = el('div', 'min-w-0 flex-1');
                    mid.appendChild(el('p', 'truncate text-[13px] font-bold text-ink', it.customer || 'Pelanggan'));
                    mid.appendChild(el('p', 'truncate text-[11px] text-muted', it.template || 'Kado digital'));
                    mid.appendChild(el('p', 'font-mono text-[10px] text-slate-400', it.order_number || ''));
                    var right = el('div', 'shrink-0 text-right');
                    right.appendChild(el('p', 'text-[13px] font-extrabold text-blush-700', rupiah(it.amount)));
                    right.appendChild(el('p', 'mt-0.5 text-[10px] text-slate-400', ago(it.ts)));
                    a.appendChild(mid); a.appendChild(right);
                    li.appendChild(a);
                    listEl.appendChild(li);
                });
                if (n > items.length) {
                    listEl.appendChild(el('li', 'px-4 py-3 text-center text-[11px] font-semibold text-muted', '+ ' + (n - items.length) + ' pembayaran lainnya'));
                }
            }

            function setPanel(open) {
                if (!panel || !bellBtn) return;
                panel.hidden = !open;
                bellBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
            if (bellBtn && panel) {
                bellBtn.addEventListener('click', function (e) { e.stopPropagation(); setPanel(panel.hidden); });
                document.addEventListener('click', function (e) {
                    if (!panel.hidden && !panel.contains(e.target) && !bellBtn.contains(e.target)) setPanel(false);
                });
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && !panel.hidden) { setPanel(false); bellBtn.focus(); }
                });
            }

            function ringBell() {
                var ic = document.getElementById('bellIcon');
                if (!ic) return;
                ic.classList.remove('bell-ring'); void ic.offsetWidth; ic.classList.add('bell-ring');
            }

            /* ---------- Cek pembayaran baru ke server ---------- */
            if (!CFG.url) return;

            var K_TS = 'admin:pending:ts', K_WELCOME = 'admin:pending:welcome';
            function store(k, v) { try { sessionStorage.setItem(k, v); } catch (e) {} }
            function load(k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } }

            function handle(d) {
                var n = parseInt(d.pending_payments, 10) || 0;
                var items = Array.isArray(d.items) ? d.items : [];
                var newest = items.length ? items[0] : null;
                var ts = newest ? parseInt(newest.ts, 10) || 0 : 0;

                setBadge(n);
                renderList(items, n);

                var prev = load(K_TS);
                if (prev === null) {
                    // Pertama kali dalam sesi ini: ingatkan sekali kalau ada antrean
                    if (n > 0 && !load(K_WELCOME) && !onPaymentsPage) {
                        verifyToast(newest, n, {
                            title: n + ' pembayaran menunggu verifikasi',
                            subtitle: 'Customer sudah mengirim bukti bayar'
                        });
                    }
                    store(K_WELCOME, '1');
                } else if (ts > parseInt(prev, 10) && n > 0) {
                    verifyToast(newest, n);
                    ringBell();
                    beep();
                }
                store(K_TS, String(ts));
            }

            var busy = false;
            function check() {
                if (busy || document.hidden) return;
                busy = true;
                fetch(CFG.url, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin', cache: 'no-store'
                })
                .then(function (r) {
                    if (r.status === 401 || r.status === 419) { window.location.reload(); throw new Error('session'); }
                    if (!r.ok) throw new Error(r.status);
                    return r.json();
                })
                .then(handle)
                .catch(function () { /* diam: coba lagi pada putaran berikutnya */ })
                .then(function () { busy = false; });
            }

            check();
            setInterval(check, CFG.interval);
            document.addEventListener('visibilitychange', function () { if (!document.hidden) check(); });
        })();
    </script>
    @stack('scripts')
</body>
</html>