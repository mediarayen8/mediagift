@php
/*
|--------------------------------------------------------------------------
| Variabel layout
|--------------------------------------------------------------------------
*/
$hideChrome = trim($__env->yieldContent('hide_chrome')) !== '';
$user = auth()->user();

$isAdmin = $user
    && (method_exists($user, 'isAdmin') ? $user->isAdmin() : (($user->role ?? null) === 'admin'))
    && Route::has('admin.dashboard');

$hasDashboard = Route::has('customer.dashboard');
$hasCatalogRoute = Route::has('catalog.index');

$onHome    = request()->routeIs('home');
$onCatalog = $hasCatalogRoute ? request()->routeIs('catalog.*') : false;
$onGift    = request()->routeIs('gift.*');
$onMine    = request()->routeIs('customer.*');
$onAuth    = request()->routeIs('login', 'register');
$catalogUrl = $hasCatalogRoute ? route('catalog.index') : route('home') . '#katalog';

$navCategories = collect($navCategories ?? []);
if ($navCategories->isEmpty() && ! $hideChrome && class_exists(\App\Models\Category::class)) {
    try {
        $navCategories = collect(\Illuminate\Support\Facades\Cache::remember('nav.categories.active', 300, function () {
            return \App\Models\Category::query()->where('is_active', true)->orderBy('name')->pluck('name')->filter()->values()->all();
        }));
    } catch (\Throwable $e) {
        $navCategories = collect();
    }
}
$navCategories = $navCategories
    ->map(fn ($c) => is_object($c) ? ($c->name ?? '') : (string) $c)
    ->filter()->unique()->values()
    ->map(fn ($name) => [
        'name' => $name,
        'slug' => \Illuminate\Support\Str::slug($name),
    ]);
$categoryUrl = fn (string $slug) => $hasCatalogRoute
    ? route('catalog.index', ['kategori' => $slug])
    : route('home', ['kategori' => $slug]) . '#katalog';
$activeCategory = (string) request()->query('kategori', '');
$showCategoryNav = $navCategories->isNotEmpty() && ($onHome || $onCatalog);
$showCategoryStrip = $showCategoryNav && trim($__env->yieldContent('hide_category_strip')) === '';

$userOrders = collect();
$pendingCount = 0;

if ($user && ! $hideChrome) {
    if (method_exists($user, 'orders')) {
        $userOrders = $user->orders()
            ->with(['generatedWebsite.template'])
            ->latest()
            ->take(15)
            ->get();
    } else {
        $userOrders = \App\Models\Order::where('user_id', $user->id)
            ->with(['generatedWebsite.template'])
            ->latest()
            ->take(15)
            ->get();
    }

    $pendingCount = isset($pendingOrders)
        ? (int) $pendingOrders
        : $userOrders->whereIn('status', ['pending', 'waiting_approval', 'unpaid'])->count();
}

$paidStatuses   = ['paid', 'approved', 'completed', 'active'];
$closedStatuses = ['cancelled', 'canceled', 'expired', 'rejected', 'failed'];

/*
| Kelompok pesanan untuk drawer:
|   closed   = pesanan ditutup (batal/ditolak/gagal/kedaluwarsa) ATAU sudah dibayar
|              tetapi kadonya kedaluwarsa/ditangguhkan
|   approved = sudah dibayar dan kadonya masih aktif
|   pending  = sisanya (belum bayar, menunggu verifikasi)
*/
$groupOf = function ($o) use ($paidStatuses, $closedStatuses) {
    $site     = $o->generatedWebsite;
    $paid     = in_array($o->status, $paidStatuses, true);
    $inactive = $site && (
        in_array((string) $site->status, ['expired', 'suspended'], true)
        || ($site->expired_at && $site->expired_at->isPast())
    );

    if (in_array($o->status, $closedStatuses, true) || ($paid && $inactive)) return 'closed';
    if ($paid) return 'approved';
    return 'pending';
};

$userOrders = $userOrders->sortBy(function ($o) use ($groupOf) {
    $g = $groupOf($o);
    if ($g === 'closed') return 3;
    if ($g === 'approved') return 2;
    return $o->status === 'waiting_approval' ? 1 : 0;
})->values();

$groupCounts = $userOrders->countBy($groupOf);

$thumbFor = function ($template) {
    if (! $template) return null;
    if (! empty($template->preview_url)) return $template->preview_url;
    $path = $template->preview_image ?? null;
    if (! $path) return null;
    if (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://'])) return $path;
    
    // Bersihkan path dan arahkan langsung ke folder uploads/
    $cleanPath = ltrim(str_replace(['storage/', 'uploads/'], '', $path), '/');
    
    return asset('uploads/' . $cleanPath);
};

$shareRoute = collect(['gift.view', 'gift.show', 'gift.public', 'gift.open', 'gift.page'])->first(fn ($r) => Route::has($r));

$showVerifyBanner = $user
    && ($user->role ?? null) === 'customer'
    && is_null($user->email_verified_at)
    && Route::has('verification.notice')
    && trim($__env->yieldContent('hide_verify')) === '';

$hasStickyCta = ! $hideChrome && trim($__env->yieldContent('sticky_cta')) !== '';

$flashes = array_filter(['success' => session('success'), 'error' => session('error'), 'info' => session('status')]);
$flashStyle = [
    'success' => 'bg-mint-50 text-emerald-800 ring-mint-100',
    'error'   => 'bg-blush-50 text-blush-600 ring-blush-100',
    'info'    => 'bg-lilac-50 text-ink ring-lilac-100',
];

$tab = 'relative flex flex-1 flex-col items-center justify-center gap-1 py-2 text-[11px] font-semibold transition';

$whatsapp = '6281395122015';

$pageTitle = trim($__env->yieldContent('title')) !== '' ? trim($__env->yieldContent('title')) : 'MediaGiftDigital | Kado Digital Interaktif';
$pageDesc  = trim($__env->yieldContent('meta_description')) !== '' ? trim($__env->yieldContent('meta_description')) : 'Pilih template kado digital, isi dengan cerita kamu, lalu bagikan tautannya ke orang tersayang.';
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    {{-- WAJIB: Agar mode inspeksi HP & perangkat mobile mengenali lebar layar asli --}}
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDesc }}">

    {{-- Pratinjau saat tautan dibagikan (WhatsApp, dsb.) --}}
    <meta property="og:site_name" content="MediaGiftDigital">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="@yield('og_title', $pageTitle)">
    <meta property="og:description" content="@yield('og_description', $pageDesc)">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('og_image', asset('images/og-default.png'))">
    <meta name="twitter:card" content="summary_large_image">

    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E%F0%9F%8E%81%3C/text%3E%3C/svg%3E">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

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
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; -webkit-tap-highlight-color: transparent; }
        :focus-visible { outline: 2px solid #D14D74; outline-offset: 3px; border-radius: 12px; }
        details > summary { list-style: none; }
        details > summary::-webkit-details-marker { display: none; }
        .safe-top { padding-top: env(safe-area-inset-top, 0px); }
        .safe-bottom { padding-bottom: env(safe-area-inset-bottom, 0px); }
        .cta-bar { bottom: calc(var(--tab-h) + env(safe-area-inset-bottom, 0px)); }
        /* Sembunyikan scrollbar horizontal pada strip kategori */
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; animation: none !important; scroll-behavior: auto !important; }
        }
    </style>

    @yield('head')
    @stack('styles')
</head>
<body class="flex min-h-dvh flex-col bg-canvas text-ink antialiased overflow-x-hidden {{ ! $hideChrome ? ($hasStickyCta ? 'pb-36 md:pb-0' : 'pb-20 md:pb-0') : '' }}">

<a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[80] focus:rounded-full focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:text-white">
    Lompat ke konten
</a>

{{-- Notifikasi --}}
@if(count($flashes))
    <div class="safe-top pointer-events-none fixed inset-x-4 top-3 z-[70] space-y-2 md:left-auto md:right-6 md:top-5 md:w-96">
        @foreach($flashes as $type => $message)
            <div data-flash="{{ $type }}"
                 class="pointer-events-auto flex items-start gap-3 rounded-2xl px-4 py-3 text-sm font-medium shadow-lift ring-1 {{ $flashStyle[$type] }}"
                 role="{{ $type === 'error' ? 'alert' : 'status' }}">
                <span class="flex-1">{{ $message }}</span>
                <button type="button" data-flash-close class="text-lg leading-none opacity-60 transition hover:opacity-100" aria-label="Tutup notifikasi">&times;</button>
            </div>
        @endforeach
    </div>
@endif

@unless($hideChrome)
    {{-- ============ BAR ATAS (ponsel ringkas, PC lengkap) ============ --}}
    <header class="safe-top sticky top-0 z-50 border-b border-lilac-100/80 bg-canvas/90 backdrop-blur-md">
        <nav class="mx-auto flex max-w-6xl items-center justify-between gap-2 px-4 py-3 sm:px-6 md:py-3.5" aria-label="Navigasi utama">
            {{-- Logo & Nama Toko --}}
            <a href="{{ route('home') }}" class="group flex min-w-0 items-center gap-2.5 sm:gap-3 transition">
                <div class="relative grid h-9 w-9 sm:h-10 sm:w-10 shrink-0 place-items-center overflow-hidden rounded-2xl bg-gradient-to-tr from-blush-500 via-blush-600 to-lilac-200 text-white shadow-soft transition group-hover:scale-105" aria-hidden="true">
                    <svg class="h-5 w-5 fill-current drop-shadow-sm" viewBox="0 0 24 24">
                        <path d="M20 7h-4V5c0-1.1-.9-2-2-2h-4c-1.1 0-2 .9-2 2v2H4c-1.1 0-2 .9-2 2v11c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V9c0-1.1-.9-2-2-2zM10 5h4v2h-4V5zm10 15H4V9h16v11z"/>
                        <path d="M12 11c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3zm0 4c-.55 0-1-.45-1-1s.45-1 1-1 1 .45 1 1-.45 1-1 1z" opacity=".3"/>
                    </svg>
                    <div class="absolute -right-2 -top-2 h-4 w-4 rounded-full bg-peach-100/80 blur-[2px]"></div>
                </div>
                <div class="flex min-w-0 flex-col">
                    <span class="truncate font-display text-base font-bold tracking-tight text-ink sm:text-xl">
                        Media<span class="text-blush-600">Gift</span>Digital
                    </span>
                    <span class="hidden text-[10px] font-semibold uppercase tracking-widest text-muted sm:block">Interactive Memories</span>
                </div>
            </a>

            {{-- Menu PC --}}
            <div class="hidden items-center gap-1 text-sm font-medium md:flex">
                <a href="{{ route('home') }}" @if($onHome) aria-current="page" @endif
                   class="rounded-full px-3.5 py-2 transition lg:px-4 {{ $onHome ? 'bg-lilac-50 text-ink' : 'text-muted hover:bg-lilac-50 hover:text-ink' }}">Beranda</a>
                <a href="{{ $catalogUrl }}" @if($onCatalog || $onGift) aria-current="page" @endif
                   class="rounded-full px-3.5 py-2 transition lg:px-4 {{ ($onCatalog || $onGift) ? 'bg-lilac-50 text-ink' : 'text-muted hover:bg-lilac-50 hover:text-ink' }}">Katalog template</a>

                {{-- Filter kategori (PC) --}}
                @if($navCategories->isNotEmpty())
                    <details class="relative" id="menu-kategori">
                        <summary class="flex cursor-pointer items-center gap-1.5 rounded-full px-3.5 py-2 transition lg:px-4 {{ $activeCategory !== '' && $showCategoryNav ? 'bg-lilac-50 text-ink' : 'text-muted hover:bg-lilac-50 hover:text-ink' }}">
                            Kategori
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </summary>
                        <div class="absolute left-0 mt-2 max-h-80 w-60 overflow-y-auto rounded-2xl bg-white p-2 shadow-lift ring-1 ring-lilac-100">
                            @foreach($navCategories as $cat)
                                <a href="{{ $categoryUrl($cat['slug']) }}"
                                   @if($showCategoryNav && $activeCategory === $cat['slug']) aria-current="true" @endif
                                   class="block rounded-xl px-3 py-2.5 transition {{ $showCategoryNav && $activeCategory === $cat['slug'] ? 'bg-lilac-50 font-semibold text-ink' : 'text-muted hover:bg-lilac-50 hover:text-ink' }}">{{ $cat['name'] }}</a>
                            @endforeach
                        </div>
                    </details>
                @endif

                @auth
                    @if($hasDashboard)
                        <a href="{{ route('customer.dashboard') }}" @if($onMine) aria-current="page" @endif
                           class="rounded-full px-3.5 py-2 transition lg:px-4 {{ $onMine ? 'bg-lilac-50 text-ink' : 'text-muted hover:bg-lilac-50 hover:text-ink' }}">
                            Kado saya
                        </a>
                    @endif

                    {{-- Tombol Keranjang Order (PC) --}}
                    <button type="button" data-open-orders aria-label="Lihat keranjang pesanan"
                            class="relative ml-1 flex items-center gap-2 rounded-full bg-white px-3.5 py-2 text-xs font-semibold text-ink shadow-soft ring-1 ring-lilac-100 transition hover:bg-lilac-50">
                        <svg class="h-4 w-4 text-blush-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                        <span>Pesanan</span>
                        @if($pendingCount > 0)
                            <span class="inline-grid min-w-[1.2rem] place-items-center rounded-full bg-blush-500 px-1.5 text-[10px] font-bold leading-4 text-white">
                                {{ $pendingCount > 9 ? '9+' : $pendingCount }}
                            </span>
                        @endif
                    </button>

                    <details class="relative ml-2" id="menu-pc">
                        <summary class="flex cursor-pointer items-center gap-2 rounded-full bg-white py-1.5 pl-1.5 pr-4 shadow-soft ring-1 ring-lilac-100 transition hover:ring-lilac-200">
                            <span class="grid h-8 w-8 place-items-center rounded-full bg-blush-100 text-xs font-bold text-blush-600" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}</span>
                            <span class="max-w-[110px] truncate">{{ $user->name }}</span>
                        </summary>
                        <div class="absolute right-0 mt-2 w-56 rounded-2xl bg-white p-2 shadow-lift ring-1 ring-lilac-100">
                            @if($hasDashboard)
                                <a href="{{ route('customer.dashboard') }}" class="block rounded-xl px-3 py-2.5 text-muted transition hover:bg-lilac-50 hover:text-ink">Dashboard saya</a>
                            @endif
                            @if($isAdmin)
                                <a href="{{ route('admin.dashboard') }}" class="block rounded-xl px-3 py-2.5 text-muted transition hover:bg-lilac-50 hover:text-ink">Panel admin</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}" class="@if($hasDashboard || $isAdmin) mt-1 border-t border-lilac-100 pt-1 @endif">
                                @csrf
                                <button type="submit" class="w-full rounded-xl px-3 py-2.5 text-left text-blush-600 transition hover:bg-blush-50">Keluar</button>
                            </form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}" class="ml-2 rounded-full px-4 py-2 text-muted transition hover:bg-lilac-50 hover:text-ink">Masuk</a>
                    <a href="{{ route('register') }}" class="rounded-full bg-blush-500 px-5 py-2.5 text-white shadow-soft transition hover:bg-blush-600">Daftar gratis</a>
                @endauth
            </div>

            {{-- Ponsel: Tombol kanan atas --}}
            <div class="flex shrink-0 items-center gap-2 md:hidden">
                @auth
                    <button type="button" data-open-orders aria-label="Lihat keranjang pesanan"
                            class="relative flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-ink shadow-soft ring-1 ring-lilac-100">
                        <svg class="h-4 w-4 text-blush-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                        <span>Order</span>
                        @if($pendingCount > 0)
                            <span class="grid min-w-[1.1rem] place-items-center rounded-full bg-blush-500 px-1 text-[10px] font-bold leading-4 text-white">
                                {{ $pendingCount > 9 ? '9+' : $pendingCount }}
                            </span>
                        @endif
                    </button>
                @else
                    <a href="{{ route('register') }}" class="rounded-full bg-blush-500 px-3.5 py-2 text-xs font-semibold text-white shadow-soft">Daftar gratis</a>
                @endauth
            </div>
        </nav>

        {{-- Strip kategori (ponsel) --}}
        @if($showCategoryStrip)
            <div class="border-t border-lilac-100/70 md:hidden">
                <div class="no-scrollbar flex gap-2 overflow-x-auto px-4 py-2" role="navigation" aria-label="Filter kategori">
                    @foreach($navCategories as $cat)
                        <a href="{{ $categoryUrl($cat['slug']) }}"
                           @if($activeCategory === $cat['slug']) aria-current="true" @endif
                           class="shrink-0 whitespace-nowrap rounded-full px-3.5 py-1.5 text-xs font-semibold transition {{ $activeCategory === $cat['slug'] ? 'bg-ink text-white' : 'bg-white text-muted ring-1 ring-lilac-100' }}">{{ $cat['name'] }}</a>
                    @endforeach
                </div>
            </div>
        @endif
    </header>

    {{-- Banner verifikasi email --}}
    @if($showVerifyBanner)
        <div id="verify-banner" class="border-b border-peach-100 bg-peach-50 px-4 py-2.5 text-xs text-ink sm:text-sm" hidden>
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 sm:px-2">
                <p class="min-w-0">
                    Verifikasi emailmu supaya tautan kado dan pesananmu tidak hilang.
                    <a href="{{ route('verification.notice') }}" class="font-semibold text-blush-600 underline underline-offset-2">Verifikasi sekarang</a>
                </p>
                <button type="button" id="verify-close" class="shrink-0 text-lg leading-none opacity-60 transition hover:opacity-100" aria-label="Tutup banner">&times;</button>
            </div>
        </div>
    @endif

    {{-- ============ CTA LENGKET (ponsel) ============ --}}
    @if($hasStickyCta)
        <div class="cta-bar fixed inset-x-0 z-40 border-t border-lilac-100 bg-white/95 px-4 py-3 backdrop-blur-md md:hidden">
            <div class="mx-auto max-w-md">
                @yield('sticky_cta')
            </div>
        </div>
    @endif

    {{-- ============ TAB BAWAH (khusus ponsel) ============ --}}
    <nav class="safe-bottom fixed inset-x-0 bottom-0 z-50 border-t border-lilac-100 bg-white/95 shadow-[0_-4px_20px_-6px_rgba(45,38,64,0.08)] backdrop-blur-md md:hidden" aria-label="Navigasi bawah">
        <div class="mx-auto flex h-[var(--tab-h)] max-w-md items-stretch">
            <a href="{{ route('home') }}" @if($onHome) aria-current="page" @endif
               class="{{ $tab }} {{ $onHome ? 'text-blush-600' : 'text-muted' }}">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"/></svg>
                <span>Beranda</span>
            </a>

            @if($navCategories->isNotEmpty())
                <button type="button" id="kategori-btn" aria-haspopup="dialog" aria-expanded="false" aria-controls="kategori-sheet"
                        class="{{ $tab }} {{ ($onCatalog || $onGift) ? 'text-blush-600' : 'text-muted' }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6zm10 0h6v6h-6v-6z"/></svg>
                    <span>Kategori</span>
                </button>
            @else
                <a href="{{ $catalogUrl }}" @if($onCatalog || $onGift) aria-current="page" @endif
                   class="{{ $tab }} {{ ($onCatalog || $onGift) ? 'text-blush-600' : 'text-muted' }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6zm10 0h6v6h-6v-6z"/></svg>
                    <span>Katalog</span>
                </a>
            @endif

            @auth
                <button type="button" data-open-orders
                        class="{{ $tab }} text-muted hover:text-blush-600">
                    <span class="relative">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                        @if($pendingCount > 0)
                            <span class="absolute -right-2 -top-1.5 grid min-w-[1.1rem] place-items-center rounded-full bg-blush-500 px-1 text-[10px] font-bold leading-4 text-white">
                                {{ $pendingCount > 9 ? '9+' : $pendingCount }}
                            </span>
                        @endif
                    </span>
                    <span>Pesanan</span>
                </button>

                <button type="button" id="akun-btn" aria-haspopup="dialog" aria-expanded="false" aria-controls="akun-sheet"
                        class="{{ $tab }} {{ $onMine ? 'text-blush-600' : 'text-muted' }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 7.5a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.1a7.5 7.5 0 0115 0"/></svg>
                    <span>Akun</span>
                </button>
            @else
                <a href="{{ route('login') }}" @if($onAuth) aria-current="page" @endif
                   class="{{ $tab }} {{ $onAuth ? 'text-blush-600' : 'text-muted' }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 7.5a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.1a7.5 7.5 0 0115 0"/></svg>
                    <span>Masuk</span>
                </a>
            @endauth
        </div>
    </nav>

    {{-- Lembar kategori (ponsel) --}}
    @if($navCategories->isNotEmpty())
        <div id="kategori-sheet" class="fixed inset-0 z-[60] hidden md:hidden" role="dialog" aria-modal="true" aria-label="Pilih kategori">
            <div data-ksheet-close class="absolute inset-0 bg-ink/40"></div>
            <div class="absolute inset-x-0 bottom-0 max-h-[75vh] overflow-y-auto rounded-t-[28px] bg-white p-5 shadow-lift" style="padding-bottom:calc(var(--tab-h) + env(safe-area-inset-bottom, 0px) + 1rem)">
                <div class="mx-auto mb-4 h-1.5 w-10 rounded-full bg-lilac-200" aria-hidden="true"></div>
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="font-display text-lg font-semibold">Pilih kategori</h2>
                    <button type="button" data-ksheet-close class="grid h-9 w-9 place-items-center rounded-full text-xl text-muted transition hover:bg-lilac-50" aria-label="Tutup">&times;</button>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    @foreach($navCategories as $cat)
                        <a href="{{ $categoryUrl($cat['slug']) }}"
                           @if($showCategoryNav && $activeCategory === $cat['slug']) aria-current="true" @endif
                           class="flex min-h-[52px] items-center rounded-2xl px-4 py-3 text-sm font-semibold transition {{ $showCategoryNav && $activeCategory === $cat['slug'] ? 'bg-ink text-white' : 'bg-lilac-50 text-ink' }}">{{ $cat['name'] }}</a>
                    @endforeach
                </div>
                <a href="{{ $catalogUrl }}" class="mt-3 flex min-h-[48px] items-center justify-center rounded-full bg-white text-sm font-semibold text-blush-700 ring-1 ring-lilac-200 transition hover:bg-lilac-50">Lihat semua kategori</a>
            </div>
        </div>
    @endif

    @auth
        {{-- ============ DRAWER KERANJANG ORDER (SLIDE-OVER) ============ --}}
        <div id="orders-drawer" class="fixed inset-0 z-[70] hidden" role="dialog" aria-modal="true" aria-label="Keranjang Pesanan Saya">
            <div data-orders-close class="absolute inset-0 bg-ink/40 backdrop-blur-sm transition-opacity"></div>

            <div class="safe-bottom absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-canvas shadow-lift">
                {{-- Header Drawer --}}
                <div class="flex items-center justify-between border-b border-lilac-100 bg-white px-5 py-4">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-ink">Keranjang Pesanan</h2>
                        <p class="text-xs text-muted">Pantau pesanan pending & kado aktifmu</p>
                    </div>
                    <button type="button" data-orders-close class="grid h-9 w-9 place-items-center rounded-full bg-lilac-50 text-xl text-ink transition hover:bg-lilac-100" aria-label="Tutup keranjang pesanan">&times;</button>
                </div>

                {{-- Filter Tab Status --}}
                <div class="no-scrollbar flex gap-2 overflow-x-auto border-b border-lilac-100 bg-white px-5 py-2.5 text-xs font-semibold">
                    <button type="button" data-order-filter="all" class="order-filter-btn shrink-0 rounded-full bg-ink px-3.5 py-1.5 text-white transition">
                        Semua ({{ $userOrders->count() }})
                    </button>
                    <button type="button" data-order-filter="pending" class="order-filter-btn shrink-0 rounded-full bg-lilac-50 px-3.5 py-1.5 text-muted transition hover:text-ink">
                        Pending ({{ $groupCounts['pending'] ?? 0 }})
                    </button>
                    <button type="button" data-order-filter="approved" class="order-filter-btn shrink-0 rounded-full bg-lilac-50 px-3.5 py-1.5 text-muted transition hover:text-ink">
                        Disetujui ({{ $groupCounts['approved'] ?? 0 }})
                    </button>
                    <button type="button" data-order-filter="closed" class="order-filter-btn shrink-0 rounded-full bg-lilac-50 px-3.5 py-1.5 text-muted transition hover:text-ink">
                        Tidak aktif ({{ $groupCounts['closed'] ?? 0 }})
                    </button>
                </div>

                {{-- Daftar Order --}}
                <div class="flex-1 space-y-3 overflow-y-auto p-5">
                    @forelse($userOrders as $ord)
                        @php
                            $website    = $ord->generatedWebsite;
                            $groupType  = $groupOf($ord);
                            $orderPaid  = in_array($ord->status, $paidStatuses, true);
                            $isClosed   = $groupType === 'closed';
                            $isApproved = $groupType === 'approved';
                            $isWaiting  = $groupType === 'pending' && $ord->status === 'waiting_approval';
                            $isUnpaid   = $groupType === 'pending' && ! $isWaiting;
                            $thumb      = $thumbFor($website?->template);
                            $step       = $isApproved ? 3 : ($isWaiting ? 2 : 1);
                            $shareUrl   = null;
                            if ($isApproved && $website) {
                                $shareUrl = $shareRoute ? route($shareRoute, $website->slug) : route('gift.success', $website->slug);
                            }

                            // Diskon: total_amount = harga akhir yang ditagih.
                            // Harga normal dari original_amount, atau dari harga paket bila tidak ada.
                            $totalAmt   = (float) ($ord->total_amount ?? 0);
                            $normalAmt  = (float) (data_get($ord, 'original_amount') ?? data_get($ord, 'package.price') ?? 0);
                            $hasDisc    = $normalAmt > $totalAmt && $totalAmt >= 0;
                            $discAmt    = $hasDisc ? $normalAmt - $totalAmt : 0;
                            $discLabel  = data_get($website, 'template.discount_label');

                            // Rincian untuk pesanan tidak aktif
                            $closed = null;
                            if ($isClosed) {
                                $suspended   = $orderPaid && $website && (string) $website->status === 'suspended';
                                $expiredSite = $orderPaid && ! $suspended;
                                $expDate     = ($expiredSite && $website?->expired_at)
                                    ? $website->expired_at->copy()->locale('id')->translatedFormat('d M Y')
                                    : null;

                                $closed = match (true) {
                                    $suspended => [
                                        'label' => 'Ditangguhkan', 'chip' => 'bg-slate-100 text-slate-600', 'admin' => true,
                                        'note'  => 'Kado ini sedang ditangguhkan sementara dan belum bisa dibuka penerima. Hubungi admin untuk informasinya.',
                                    ],
                                    $expiredSite => [
                                        'label' => 'Kedaluwarsa', 'chip' => 'bg-rose-100 text-rose-700', 'admin' => true,
                                        'note'  => 'Masa aktif kado sudah berakhir' . ($expDate ? ' pada ' . $expDate : '') . '. Hubungi admin untuk memperpanjang.',
                                    ],
                                    $ord->status === 'rejected' => [
                                        'label' => 'Ditolak', 'chip' => 'bg-rose-100 text-rose-700', 'admin' => true,
                                        'note'  => 'Pembayaran ditolak admin. Hubungi admin dengan menyebut nomor pesananmu.',
                                    ],
                                    $ord->status === 'failed' => [
                                        'label' => 'Gagal', 'chip' => 'bg-rose-100 text-rose-700', 'admin' => true,
                                        'note'  => 'Pembayaran gagal diproses. Kalau kamu sudah mentransfer, hubungi admin.',
                                    ],
                                    in_array($ord->status, ['cancelled', 'canceled'], true) => [
                                        'label' => 'Dibatalkan', 'chip' => 'bg-slate-100 text-slate-600', 'admin' => false,
                                        'note'  => 'Pesanan ini dibatalkan.',
                                    ],
                                    default => [
                                        'label' => 'Kedaluwarsa', 'chip' => 'bg-rose-100 text-rose-700', 'admin' => false,
                                        'note'  => 'Batas waktu pembayaran sudah lewat, jadi pesanan ini ditutup.',
                                    ],
                                };
                            }
                        @endphp

                        <div data-order-group="{{ $groupType }}"
                             class="space-y-3 rounded-3xl p-3.5 shadow-sm ring-1 {{ $isUnpaid ? 'bg-blush-50 ring-blush-200' : 'bg-white ring-lilac-100' }} {{ $isClosed ? 'opacity-90' : '' }}">
                            <div class="flex items-start gap-3">
                                <div class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-2xl bg-gradient-to-br from-blush-100 to-lilac-100 text-2xl" aria-hidden="true">
                                    @if($thumb)
                                        <img src="{{ $thumb }}" alt="" width="56" height="56" loading="lazy" decoding="async" class="h-full w-full object-cover {{ $isClosed ? 'grayscale' : '' }}">
                                    @else
                                        🎁
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <h3 class="truncate text-sm font-semibold {{ $isClosed ? 'text-muted' : 'text-ink' }}">{{ $website->template->title ?? 'Kado Digital' }}</h3>

                                        @if($isApproved)
                                            <span class="shrink-0 rounded-full bg-mint-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-900">✓ Aktif</span>
                                        @elseif($isWaiting)
                                            <span class="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">⏳ Verifikasi</span>
                                        @elseif($isClosed)
                                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $closed['chip'] }}">{{ $closed['label'] }}</span>
                                        @else
                                            <span class="shrink-0 rounded-full bg-blush-100 px-2 py-0.5 text-[10px] font-semibold text-blush-700">Belum bayar</span>
                                        @endif
                                    </div>
                                    @if(filled($website->recipient_name ?? null))
                                        <p class="truncate text-xs text-muted">Untuk: <strong class="text-ink">{{ $website->recipient_name }}</strong></p>
                                    @endif
                                    <span class="font-mono text-[10px] text-muted">{{ $ord->order_number }}</span>
                                </div>
                            </div>

                            @if($isClosed)
                                <p class="rounded-2xl bg-lilac-50 px-3 py-2 text-[11px] leading-relaxed text-muted">{{ $closed['note'] }}</p>
                            @else
                                <ol class="grid grid-cols-3 gap-1.5" aria-label="Progres pesanan">
                                    @foreach(['Dibuat', 'Dibayar', 'Aktif'] as $i => $label)
                                        @php
                                            $n = $i + 1;
                                            $bar = $n < $step ? 'bg-emerald-500' : ($n === $step ? ($isWaiting ? 'bg-amber-400' : 'bg-emerald-500') : 'bg-lilac-100');
                                            $txt = $n <= $step ? 'text-ink' : 'text-muted/70';
                                        @endphp
                                        <li @if($n === $step) aria-current="step" @endif>
                                            <span class="block h-1.5 rounded-full {{ $bar }}"></span>
                                            <span class="mt-1 block text-[10px] font-medium {{ $txt }}">{{ $label }}@if($isWaiting && $n === 2) <span class="text-amber-700">(dicek)</span>@endif</span>
                                        </li>
                                    @endforeach
                                </ol>
                            @endif

                            {{-- Harga: rincian diskon (jika ada) lalu total tagihan --}}
                            <div class="space-y-1 border-t {{ $isUnpaid ? 'border-blush-100' : 'border-lilac-100' }} pt-2.5">
                                @if($hasDisc)
                                    <div class="flex items-center justify-between text-[11px] text-muted">
                                        <span>Harga normal</span>
                                        <del>Rp {{ number_format($normalAmt, 0, ',', '.') }}</del>
                                    </div>
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="flex items-center gap-1.5 text-muted">
                                            Diskon
                                            @if(filled($discLabel))
                                                <span class="rounded-full bg-blush-600 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $discLabel }}</span>
                                            @endif
                                        </span>
                                        <span class="font-semibold text-emerald-700">&minus; Rp {{ number_format($discAmt, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                <div class="flex items-center justify-between">
                                    <span class="text-xs text-muted">Total</span>
                                    <span class="font-display text-sm font-semibold {{ $isClosed ? 'text-muted' : 'text-ink' }}">Rp {{ number_format($totalAmt, 0, ',', '.') }}</span>
                                </div>
                            </div>

                            @if($isClosed)
                                @if($closed['admin'] && $whatsapp !== '')
                                    <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode('Halo Admin MediaGiftDigital, saya ingin menanyakan pesanan ' . $ord->order_number . ' (' . $closed['label'] . ').') }}"
                                       target="_blank" rel="noopener noreferrer"
                                       class="flex min-h-[44px] w-full items-center justify-center rounded-full bg-emerald-600 text-xs font-semibold text-white transition hover:bg-emerald-700">
                                        Hubungi admin via WhatsApp
                                    </a>
                                @else
                                    <a href="{{ $catalogUrl }}"
                                       class="flex min-h-[44px] w-full items-center justify-center rounded-full bg-ink text-xs font-semibold text-white transition hover:bg-ink/90">
                                        Buat kado baru
                                    </a>
                                @endif
                            @elseif($isUnpaid && $website)
                                <a href="{{ route('gift.checkout', $website->slug) }}"
                                   class="flex min-h-[48px] w-full items-center justify-center rounded-full bg-blush-600 text-sm font-semibold text-white shadow-soft transition hover:bg-blush-700">
                                    Bayar sekarang
                                </a>
                            @elseif($isWaiting && $website)
                                <a href="{{ route('gift.success', $website->slug) }}"
                                   class="flex min-h-[44px] w-full items-center justify-center rounded-full bg-lilac-50 text-xs font-semibold text-ink ring-1 ring-lilac-200 transition hover:bg-lilac-100">
                                    Lihat status verifikasi
                                </a>
                            @elseif($isApproved && $website)
                                <div class="space-y-2">
                                    <a href="{{ route('gift.success', $website->slug) }}"
                                       class="flex min-h-[44px] w-full items-center justify-center rounded-full bg-ink text-xs font-semibold text-white transition hover:bg-ink/90">
                                        Buka kado 🚀
                                    </a>
                                    <div class="grid grid-cols-2 gap-2">
                                        <button type="button" data-copy="{{ $shareUrl }}"
                                                class="min-h-[44px] rounded-full bg-white text-xs font-semibold text-ink ring-1 ring-lilac-200 transition hover:bg-lilac-50">
                                            Salin tautan
                                        </button>
                                        <button type="button" data-qr="{{ $shareUrl }}" data-qr-title="{{ $website->template->title ?? 'Kado Digital' }}"
                                                class="min-h-[44px] rounded-full bg-mint-100 text-xs font-semibold text-emerald-900 transition hover:bg-mint-100/70">
                                            Tampilkan QR
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-3xl bg-white p-8 text-center ring-1 ring-lilac-100">
                            <span class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-lilac-50 text-2xl">🛍️</span>
                            <p class="text-sm font-semibold text-ink">Belum ada pesanan</p>
                            <p class="mt-1 text-xs text-muted">Yuk pilih template kado digital dan buat momen spesialmu!</p>
                            <a href="{{ $catalogUrl }}" class="mt-4 inline-block rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white">
                                Lihat Katalog
                            </a>
                        </div>
                    @endforelse

                    @if($userOrders->isNotEmpty())
                        <div id="orders-filter-empty" class="hidden rounded-3xl bg-white p-6 text-center text-xs text-muted ring-1 ring-lilac-100">
                            Tidak ada pesanan di kategori ini.
                        </div>
                    @endif
                </div>

                @if($hasDashboard)
                    <div class="border-t border-lilac-100 bg-white p-4">
                        <a href="{{ route('customer.dashboard') }}" class="flex min-h-[44px] w-full items-center justify-center rounded-full bg-lilac-50 text-xs font-semibold text-ink ring-1 ring-lilac-200 transition hover:bg-lilac-100">
                            Lihat Semua di Dashboard Saya →
                        </a>
                    </div>
                @endif
            </div>
        </div>

        {{-- Modal QR code tautan kado (QR berbentuk hati) --}}
        <div id="qr-modal" class="fixed inset-0 z-[75] hidden" role="dialog" aria-modal="true" aria-labelledby="qr-title">
            <div data-qr-close class="absolute inset-0 bg-ink/50"></div>
            <div class="absolute left-1/2 top-1/2 w-[calc(100%-2rem)] max-w-xs -translate-x-1/2 -translate-y-1/2 rounded-3xl bg-white p-5 text-center shadow-lift">
                <h2 id="qr-title" class="truncate font-display text-lg font-semibold text-ink">QR kado</h2>
                <p class="mt-0.5 text-xs text-muted">Minta penerima memindai dengan kamera HP 💗</p>
                <div id="qr-box" class="mx-auto mt-4 grid min-h-[14rem] w-64 place-items-center rounded-2xl bg-white p-2 shadow-soft ring-2 ring-blush-200">
                    <span id="qr-loading" class="text-xs text-muted">Membuat QR…</span>
                </div>
                <p id="qr-link" class="mt-3 break-all text-[11px] text-muted"></p>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button type="button" id="qr-download" class="min-h-[44px] rounded-full bg-blush-600 text-xs font-semibold text-white transition hover:bg-blush-700">Unduh QR</button>
                    <button type="button" data-qr-close class="min-h-[44px] rounded-full bg-lilac-50 text-xs font-semibold text-ink ring-1 ring-lilac-200 transition hover:bg-lilac-100">Tutup</button>
                </div>
            </div>
        </div>

        {{-- Lembar akun (muncul dari bawah di ponsel) --}}
        <div id="akun-sheet" class="fixed inset-0 z-[60] hidden md:hidden" role="dialog" aria-modal="true" aria-label="Menu akun">
            <div data-sheet-close class="absolute inset-0 bg-ink/40"></div>
            <div class="absolute inset-x-0 bottom-0 rounded-t-[28px] bg-white p-5 shadow-lift" style="padding-bottom:calc(var(--tab-h) + env(safe-area-inset-bottom, 0px) + 1rem)">
                <div class="mx-auto mb-4 h-1.5 w-10 rounded-full bg-lilac-200" aria-hidden="true"></div>
                <div class="mb-4 flex items-center gap-3">
                    <span class="grid h-11 w-11 place-items-center rounded-full bg-blush-100 font-bold text-blush-600" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold">{{ $user->name }}</p>
                        <p class="truncate text-xs text-muted">{{ $user->email }}</p>
                    </div>
                    <button type="button" data-sheet-close class="grid h-9 w-9 place-items-center rounded-full text-xl text-muted transition hover:bg-lilac-50" aria-label="Tutup menu akun">&times;</button>
                </div>
                <div class="space-y-1 text-sm font-medium">
                    @if($hasDashboard)
                        <a href="{{ route('customer.dashboard') }}" class="block rounded-2xl px-4 py-3.5 text-muted transition hover:bg-lilac-50 hover:text-ink">Dashboard saya</a>
                    @endif
                    @if($isAdmin)
                        <a href="{{ route('admin.dashboard') }}" class="block rounded-2xl px-4 py-3.5 text-muted transition hover:bg-lilac-50 hover:text-ink">Panel admin</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full rounded-2xl bg-blush-50 px-4 py-3.5 text-left text-blush-600 transition hover:bg-blush-100">Keluar</button>
                    </form>
                </div>
            </div>
        </div>
    @endauth
@endunless

<main id="konten" class="flex flex-1 flex-col">
    @yield('content')
</main>

@unless($hideChrome)
    <footer class="border-t border-lilac-100/80 px-4 py-8 text-xs text-muted">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-center gap-4 text-center">
            <p>&copy; {{ date('Y') }} MediaGiftDigital. Semua hak dilindungi.</p>
            <ul class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 font-medium">
                @if(Route::has('how-to-pay'))
                    <li><a href="{{ route('how-to-pay') }}" class="transition hover:text-ink">Cara pembayaran</a></li>
                @endif
                @if(Route::has('terms'))
                    <li><a href="{{ route('terms') }}" class="transition hover:text-ink">Syarat &amp; Ketentuan</a></li>
                @endif
                @if(Route::has('privacy'))
                    <li><a href="{{ route('privacy') }}" class="transition hover:text-ink">Kebijakan Privasi</a></li>
                @endif
                @if($whatsapp !== '')
                    <li>
                        <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" class="transition hover:text-ink">Hubungi kami via WhatsApp</a>
                    </li>
                @endif
            </ul>
        </div>
    </footer>
@endunless

<script>
    (function () {
        var hdr = document.querySelector('header.sticky');
        if (hdr) {
            var setH = function () { document.documentElement.style.setProperty('--header-h', hdr.offsetHeight + 'px'); };
            setH();
            window.addEventListener('resize', setH);
            if (window.ResizeObserver) new ResizeObserver(setH).observe(hdr);
        }

        document.querySelectorAll('[data-flash]').forEach(function (el) {
            var ms = el.getAttribute('data-flash') === 'error' ? 9000 : 5000;
            var timer = null;
            var close = function () { clearTimeout(timer); el.remove(); };
            var start = function () { clearTimeout(timer); timer = setTimeout(close, ms); };
            var stop = function () { clearTimeout(timer); };
            el.querySelector('[data-flash-close]').addEventListener('click', close);
            ['mouseenter', 'focusin', 'touchstart'].forEach(function (ev) { el.addEventListener(ev, stop, { passive: true }); });
            ['mouseleave', 'focusout', 'touchend'].forEach(function (ev) { el.addEventListener(ev, start, { passive: true }); });
            start();
        });

        var ordersDrawer = document.getElementById('orders-drawer');
        if (ordersDrawer) {
            var lastOpener = null;
            var openOrders = function (e) {
                lastOpener = e && e.currentTarget ? e.currentTarget : null;
                ordersDrawer.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                var closeBtn = ordersDrawer.querySelector('button[data-orders-close]');
                if (closeBtn) closeBtn.focus();
            };
            var closeOrders = function () {
                ordersDrawer.classList.add('hidden');
                document.body.style.overflow = '';
                if (lastOpener) lastOpener.focus();
            };
            document.querySelectorAll('[data-open-orders]').forEach(function (btn) {
                btn.addEventListener('click', openOrders);
            });
            ordersDrawer.querySelectorAll('[data-orders-close]').forEach(function (el) {
                el.addEventListener('click', closeOrders);
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !ordersDrawer.classList.contains('hidden')) closeOrders();
            });

            var filterBtns = ordersDrawer.querySelectorAll('.order-filter-btn');
            var orderCards = ordersDrawer.querySelectorAll('[data-order-group]');
            var filterEmpty = document.getElementById('orders-filter-empty');
            filterBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var target = btn.getAttribute('data-order-filter');
                    filterBtns.forEach(function (b) {
                        b.classList.remove('bg-ink', 'text-white');
                        b.classList.add('bg-lilac-50', 'text-muted');
                    });
                    btn.classList.remove('bg-lilac-50', 'text-muted');
                    btn.classList.add('bg-ink', 'text-white');

                    var shown = 0;
                    orderCards.forEach(function (card) {
                        if (target === 'all' || card.getAttribute('data-order-group') === target) {
                            card.classList.remove('hidden');
                            shown++;
                        } else {
                            card.classList.add('hidden');
                        }
                    });
                    if (filterEmpty) filterEmpty.classList.toggle('hidden', shown > 0);
                });
            });
        }

        var qrModal = document.getElementById('qr-modal');
        if (qrModal) {
            var qrBox = document.getElementById('qr-box');
            var qrTitle = document.getElementById('qr-title');
            var qrLink = document.getElementById('qr-link');
            var qrDl = document.getElementById('qr-download');
            var qrOpener = null;
            var qrLibPromise = null;
            var loadQrLib = function () {
                if (window.qrcode) return Promise.resolve();
                if (!qrLibPromise) qrLibPromise = new Promise(function (res, rej) {
                    var sc = document.createElement('script');
                    sc.src = 'https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js';
                    sc.onload = res; sc.onerror = function () { qrLibPromise = null; rej(); };
                    document.head.appendChild(sc);
                });
                return qrLibPromise;
            };

            // ===== QR berbentuk hati =====
            // QR asli = kotak yang diputar 45° (bagian bawah hati). Dua cuping atas = hiasan pola acak.
            var QR_COLOR = '#C2325E'; // warna inline agar tidak berubah menjadi hitam saat di-canvas-kan

            // Pengacak deterministik (hasil sama untuk tautan yang sama)
            var prng = function (str) {
                var h = 1779033703 ^ str.length, i;
                for (i = 0; i < str.length; i++) { h = Math.imul(h ^ str.charCodeAt(i), 3432918353); h = (h << 13) | (h >>> 19); }
                var a = h >>> 0;
                return function () {
                    a |= 0; a = (a + 0x6D2B79F5) | 0;
                    var t = Math.imul(a ^ (a >>> 15), 1 | a);
                    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
                    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
                };
            };

            var heartQr = function (q, seed) {
                var n = q.getModuleCount();
                var h = n / Math.SQRT2;          // setengah diagonal kotak QR
                var r = n / 2;                   // jari-jari cuping
                var pad = 2;
                var minX = -1.2071 * h - pad, minY = -1.2071 * h - pad;
                var w = -2 * minX, ht = (h + pad) - minY;
                var rand = prng(seed), i, j, d = '', dec = '';

                // Modul QR (satu path agar tidak ada garis tipis antar modul)
                for (i = 0; i < n; i++) {
                    for (j = 0; j < n; j++) {
                        if (q.isDark(i, j)) d += 'M' + j + ' ' + i + 'h1v1h-1z';
                    }
                }

                // Hiasan cuping: pola acak di luar kotak QR, dengan jarak kosong agar QR tetap terbaca
                var ax = -h / 2, bx = h / 2, cy0 = -h / 2;
                var x0 = Math.floor(minX), x1 = Math.ceil(-minX), y0 = Math.floor(minY), gx, gy, cx, cy;
                for (gy = y0; gy < 0; gy++) {
                    for (gx = x0; gx < x1; gx++) {
                        cx = gx + 0.5; cy = gy + 0.5;
                        var inA = Math.hypot(cx - ax, cy - cy0) <= r + 0.7;
                        var inB = Math.hypot(cx - bx, cy - cy0) <= r + 0.7;
                        if (!inA && !inB) continue;
                        if (Math.abs(cx) + Math.abs(cy) <= h + 1.5) continue;
                        if (rand() < 0.5) dec += 'M' + gx + ' ' + gy + 'h1v1h-1z';
                    }
                }

                return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="' + minX + ' ' + minY + ' ' + w + ' ' + ht + '" shape-rendering="geometricPrecision" style="display:block;width:100%;height:auto">' +
                    '<defs><clipPath id="qrHeartClipModal"><circle cx="' + ax + '" cy="' + cy0 + '" r="' + r + '"/><circle cx="' + bx + '" cy="' + cy0 + '" r="' + r + '"/></clipPath></defs>' +
                    '<rect x="' + minX + '" y="' + minY + '" width="' + w + '" height="' + ht + '" fill="#ffffff"/>' +
                    '<g clip-path="url(#qrHeartClipModal)"><path d="' + dec + '" fill="' + QR_COLOR + '"/></g>' +
                    // putar 225° supaya sudut tanpa kotak finder berada di atas (tengah cekungan hati)
                    '<g transform="rotate(225) translate(' + (-n / 2) + ' ' + (-n / 2) + ')"><path d="' + d + '" fill="' + QR_COLOR + '"/></g>' +
                    '</svg>';
            };

            var qrClose = function () {
                qrModal.classList.add('hidden');
                if (!ordersDrawer || ordersDrawer.classList.contains('hidden')) document.body.style.overflow = '';
                if (qrOpener) qrOpener.focus();
            };
            qrModal.querySelectorAll('[data-qr-close]').forEach(function (el) { el.addEventListener('click', qrClose); });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !qrModal.classList.contains('hidden')) { e.stopPropagation(); qrClose(); }
            }, true);
            document.addEventListener('click', function (e) {
                var b = e.target.closest ? e.target.closest('[data-qr]') : null;
                if (!b) return;
                qrOpener = b;
                var url = b.getAttribute('data-qr');
                qrTitle.textContent = b.getAttribute('data-qr-title') || 'QR kado';
                qrLink.textContent = url;
                qrBox.innerHTML = '<span class="text-xs text-muted">Membuat QR…</span>';
                qrModal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                qrDl.focus();
                loadQrLib().then(function () {
                    var q = window.qrcode(0, 'M');
                    q.addData(url); q.make();
                    qrBox.innerHTML = heartQr(q, url);
                    var svg = qrBox.querySelector('svg');
                    if (svg) { svg.setAttribute('role', 'img'); svg.setAttribute('aria-label', 'QR code berbentuk hati untuk tautan kado'); }
                }).catch(function () {
                    qrBox.innerHTML = '<span class="px-2 text-xs text-blush-600">QR gagal dibuat. Periksa koneksi lalu coba lagi.</span>';
                });
            });
            qrDl.addEventListener('click', function () {
                var svg = qrBox.querySelector('svg');
                if (!svg) return;
                var vb = svg.viewBox.baseVal;
                var W = 1000, H = Math.round(W * vb.height / vb.width);
                var clone = svg.cloneNode(true);
                clone.removeAttribute('style');
                clone.setAttribute('width', W); clone.setAttribute('height', H);
                var xml = new XMLSerializer().serializeToString(clone);
                var img = new Image();
                img.onload = function () {
                    var pad = 48, c = document.createElement('canvas');
                    c.width = W + pad * 2; c.height = H + pad * 2;
                    var ctx = c.getContext('2d');
                    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
                    ctx.drawImage(img, pad, pad, W, H);
                    c.toBlob(function (blob) {
                        var a = document.createElement('a');
                        a.href = URL.createObjectURL(blob);
                        a.download = 'qr-kado.png';
                        document.body.appendChild(a); a.click(); document.body.removeChild(a);
                        setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
                    }, 'image/png');
                };
                img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(xml);
            });
        }

        document.addEventListener('click', function (e) {
            var btn = e.target.closest ? e.target.closest('[data-copy]') : null;
            if (!btn) return;
            var text = btn.getAttribute('data-copy');
            var done = function (ok) {
                var old = btn.getAttribute('data-label') || btn.textContent.trim();
                btn.setAttribute('data-label', old);
                btn.textContent = ok ? 'Tersalin ✓' : 'Gagal, salin manual';
                setTimeout(function () { btn.textContent = old; }, 1800);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(function () { done(true); }, function () { done(false); });
            } else {
                var ta = document.createElement('textarea');
                ta.value = text; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
                document.body.appendChild(ta); ta.select();
                var ok = false; try { ok = document.execCommand('copy'); } catch (err) {}
                document.body.removeChild(ta); done(ok);
            }
        });

        function lockForm(form) {
            form.dataset.locked = '1';
            form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach(function (b) {
                if (b.disabled) return;
                b.dataset.wasEnabled = '1';
                b.disabled = true;
                b.setAttribute('aria-busy', 'true');
                b.style.opacity = '0.6';
                b.style.cursor = 'wait';
                var label = b.getAttribute('data-loading-text');
                if (label && b.tagName === 'BUTTON') { b.dataset.originalHtml = b.innerHTML; b.textContent = label; }
            });
        }
        function unlockForm(form) {
            delete form.dataset.locked;
            form.querySelectorAll('[data-was-enabled]').forEach(function (b) {
                b.disabled = false;
                b.removeAttribute('aria-busy');
                b.style.opacity = '';
                b.style.cursor = '';
                if (b.dataset.originalHtml) { b.innerHTML = b.dataset.originalHtml; delete b.dataset.originalHtml; }
                delete b.dataset.wasEnabled;
            });
        }
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-no-lock')) return;
            if (form.dataset.locked === '1') { e.preventDefault(); return; }
            setTimeout(function () { if (!e.defaultPrevented) lockForm(form); }, 0);
        });
        window.addEventListener('pageshow', function (e) {
            if (e.persisted) document.querySelectorAll('form[data-locked]').forEach(unlockForm);
        });

        ['menu-pc', 'menu-kategori'].forEach(function (id) {
            var dd = document.getElementById(id);
            if (!dd) return;
            document.addEventListener('click', function (e) { if (!dd.contains(e.target)) dd.removeAttribute('open'); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') dd.removeAttribute('open'); });
        });

        var kbtn = document.getElementById('kategori-btn');
        var ksheet = document.getElementById('kategori-sheet');
        if (kbtn && ksheet) {
            var kOpen = function () { return !ksheet.classList.contains('hidden'); };
            var kSet = function (open) {
                ksheet.classList.toggle('hidden', !open);
                kbtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                document.body.style.overflow = open ? 'hidden' : '';
                if (open) { var first = ksheet.querySelector('a[href]'); if (first) first.focus(); } else { kbtn.focus(); }
            };
            kbtn.addEventListener('click', function () { kSet(!kOpen()); });
            ksheet.querySelectorAll('[data-ksheet-close]').forEach(function (el) {
                el.addEventListener('click', function () { kSet(false); });
            });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && kOpen()) kSet(false); });
            window.matchMedia('(min-width: 768px)').addEventListener('change', function (ev) {
                if (ev.matches && kOpen()) { ksheet.classList.add('hidden'); kbtn.setAttribute('aria-expanded', 'false'); document.body.style.overflow = ''; }
            });
        }

        var btn = document.getElementById('akun-btn');
        var sheet = document.getElementById('akun-sheet');
        if (btn && sheet) {
            var focusables = function () {
                return Array.prototype.slice.call(sheet.querySelectorAll('a[href], button:not([disabled])'))
                    .filter(function (el) { return el.offsetParent !== null; });
            };
            var isOpen = function () { return !sheet.classList.contains('hidden'); };
            var set = function (open) {
                sheet.classList.toggle('hidden', !open);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                btn.classList.toggle('text-blush-600', open);
                btn.classList.toggle('text-muted', !open);
                document.body.style.overflow = open ? 'hidden' : '';
                if (open) { var f = focusables(); if (f.length) f[0].focus(); } else { btn.focus(); }
            };
            btn.addEventListener('click', function () { set(true); });
            sheet.querySelectorAll('[data-sheet-close]').forEach(function (el) {
                el.addEventListener('click', function () { set(false); });
            });
            document.addEventListener('keydown', function (e) {
                if (!isOpen()) return;
                if (e.key === 'Escape') { set(false); return; }
                if (e.key === 'Tab') {
                    var f = focusables();
                    if (!f.length) return;
                    var first = f[0], last = f[f.length - 1];
                    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
                }
            });
            var mq = window.matchMedia('(min-width: 768px)');
            var onChange = function (ev) {
                if (ev.matches && isOpen()) {
                    sheet.classList.add('hidden');
                    btn.setAttribute('aria-expanded', 'false');
                    document.body.style.overflow = '';
                }
            };
            if (mq.addEventListener) mq.addEventListener('change', onChange); else mq.addListener(onChange);
        }

        var banner = document.getElementById('verify-banner');
        if (banner) {
            var dismissed = false;
            try { dismissed = sessionStorage.getItem('verify-dismissed') === '1'; } catch (e) {}
            if (!dismissed) banner.hidden = false;
            var closeBtn = document.getElementById('verify-close');
            if (closeBtn) closeBtn.addEventListener('click', function () {
                banner.hidden = true;
                try { sessionStorage.setItem('verify-dismissed', '1'); } catch (e) {}
            });
        }
    })();
</script>

{{-- ============ TOMBOL FLOATING CS WHATSAPP ============ --}}
@if(! $hideChrome && $whatsapp !== '')
    <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode('Halo Admin MediaGiftDigital, saya butuh bantuan.') }}"
       target="_blank"
       rel="noopener noreferrer"
       aria-label="Hubungi Customer Service via WhatsApp"
       class="fixed right-4 z-40 flex items-center gap-2 rounded-full bg-emerald-600 px-3.5 py-2.5 text-xs font-semibold text-white shadow-lift transition hover:bg-emerald-700 md:bottom-6 md:right-6 md:px-4 md:py-3 md:text-sm {{ $hasStickyCta ? 'bottom-36' : 'bottom-20' }}">
        <svg class="h-5 w-5 shrink-0 fill-current" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824zM12 2C6.477 2 2 6.477 2 12c0 1.89.525 3.66 1.438 5.168L2.05 22l4.978-1.305A9.955 9.955 0 0012 22c5.523 0 10-4.477 10-10S17.523 2 12 2z"/>
        </svg>
        <span class="hidden sm:inline">CS WhatsApp</span>
    </a>
@endif

@stack('scripts')
</body>
</html>