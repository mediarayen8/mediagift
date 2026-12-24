@extends('layouts.customer')

@section('title', 'Katalog Kado Digital Interaktif | GiftSaaS')
@section('meta_description', 'Pilih template kado digital, isi dengan cerita kamu, lalu bagikan tautannya ke orang tersayang.')

@section('hide_category_strip', '1')

@section('content')
@php
    // Warna lembut bergantian untuk template yang belum punya gambar
    $tints = [
        'from-blush-100 to-lilac-100',
        'from-lilac-100 to-mint-100',
        'from-peach-100 to-blush-100',
        'from-mint-100 to-lilac-100',
    ];

    $categories  = $templates->pluck('category.name')->filter()->unique()->values();

    // Harga terendah memakai harga SETELAH diskon yang sedang berlaku
    $lowestPrice = $templates->map(function ($t) {
        $min = $t->packages->min('price');
        return $min === null ? null : (float) $min - $t->discountFor((float) $min);
    })->filter()->min();

    $slugOf = fn ($value) => \Illuminate\Support\Str::slug((string) $value);

    // Jumlah template per kategori untuk kartu pilihan kategori
    $categoryCounts = $templates->groupBy(fn ($t) => $slugOf($t->category?->name ?? ''))->map->count();

    // Kategori aktif dari URL (?kategori=slug). Dirender di server agar tidak berkedip saat JS belum jalan.
    // Kosong = belum ada pilihan, jadi daftar template belum ditampilkan.
    $requestedCat = (string) request()->query('kategori', '');
    $validSlugs   = $categories->map(fn ($c) => $slugOf($c))->all();
    $activeCat    = in_array($requestedCat, $validSlugs, true) ? $requestedCat : 'semua';

    // Terlaris = jumlah pesanan berstatus 'paid' per template, diambil langsung dari tabel orders.
    // Tidak bergantung pada kolom is_featured (kolom itu tidak ada di tabel templates).
    $soldMap = \Illuminate\Support\Facades\DB::table('orders')
        ->where('status', 'paid')
        ->select('template_id', \Illuminate\Support\Facades\DB::raw('COUNT(*) as total'))
        ->groupBy('template_id')
        ->pluck('total', 'template_id');

    // Urut: terjual terbanyak dulu, seri dipecah urutan asli dari controller (stabil di semua versi PHP)
    $templates = $templates
        ->values()
        ->map(function ($t, $i) use ($soldMap) {
            $t->setAttribute('_pos', $i);
            $t->setAttribute('_sold', (int) ($soldMap[$t->id] ?? 0));
            return $t;
        })
        ->sort(fn ($a, $b) => ($b->_sold <=> $a->_sold) ?: ($a->_pos <=> $b->_pos))
        ->values();

    // 3 template terlaris (minimal 1 penjualan) mendapat badge "Terlaris"
    $bestIds = $templates->filter(fn ($t) => $t->_sold > 0)->take(3)->pluck('id')->all();

    // Ikon sementara sesuai kategori. Idealnya dipindah ke kolom categories.icon
    $emojiFor = function (string $slug): string {
        return match (true) {
            str_contains($slug, 'ulang') || str_contains($slug, 'birthday')            => '🎂',
            str_contains($slug, 'maaf')                                                => '🌿',
            str_contains($slug, 'ldr') || str_contains($slug, 'relationship')          => '💌',
            str_contains($slug, 'cinta')                                               => '💘',
            default                                                                    => '🎁',
        };
    };

    // Utamakan accessor $template->preview_url (tanpa file_exists per request).
    $imageFor = function ($template) {
        if (! empty($template->preview_url)) return $template->preview_url;
        $path = $template->preview_image ?? null;
        if (! $path) return null;
        if (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://'])) return $path;
        
        // Bersihkan path jika mengandung awalan storage/ atau uploads/ agar tidak double,
        // lalu arahkan langsung ke folder uploads/
        $cleanPath = ltrim(str_replace(['storage/', 'uploads/'], '', $path), '/');
        
        return asset('uploads/' . $cleanPath);
    };

    // FAQ: kirim $faqs dari controller/tabel faqs bila sudah ada. Format: [[pertanyaan, jawaban], ...]
    // Saran tambahan yang perlu kamu isi sesuai kebijakan nyata: lama verifikasi pembayaran,
    // apakah isi bisa diedit setelah dibayar, batas foto dan musik, perpanjangan masa aktif, refund.
    $faqItems = $faqs ?? [
        ['Berapa lama kadonya aktif?', 'Tergantung paket yang kamu pilih. Masa aktif tertera di setiap paket, dan tautan berhenti bisa dibuka setelah masa itu habis.'],
        ['Apakah penerima perlu install aplikasi?', 'Tidak. Penerima cukup membuka tautan di browser HP atau komputer.'],
        ['Bagaimana cara membayarnya?', 'Setelah mengisi cerita, kamu diarahkan ke halaman pembayaran. Bayar lewat QRIS atau transfer bank, unggah bukti bayar, lalu tunggu admin memverifikasinya.'],
        ['Bisakah melihat contohnya sebelum membeli?', 'Bisa. Setiap template punya halaman demo yang bisa dicoba gratis tanpa akun.'],
        ['Apakah harus punya akun?', 'Untuk membuat dan memantau kado, kamu perlu akun. Daftarnya gratis dan hanya butuh nama, email, dan kata sandi.'],
    ];
@endphp

{{-- ================= HERO ================= --}}
<section class="relative overflow-hidden">
    {{-- Radial-gradient statis: jauh lebih ringan daripada blur-3xl di HP kelas menengah ke bawah --}}
    <div class="pointer-events-none absolute -left-32 -top-10 h-72 w-72 rounded-full" aria-hidden="true"
         style="background:radial-gradient(closest-side, rgba(251,207,232,.75), rgba(251,207,232,0))"></div>
    <div class="pointer-events-none absolute -right-28 top-24 h-72 w-72 rounded-full" aria-hidden="true"
         style="background:radial-gradient(closest-side, rgba(221,214,254,.75), rgba(221,214,254,0))"></div>

    <div class="relative mx-auto grid max-w-6xl items-center gap-10 px-5 pb-12 pt-10 sm:px-6 sm:pb-16 sm:pt-16 lg:grid-cols-[1.1fr_0.9fr] lg:gap-6 lg:pb-24 lg:pt-20">

        <div>
            <h1 class="font-display text-[2rem] font-semibold leading-[1.15] tracking-tight sm:text-5xl lg:text-[3.4rem]">
                Kado digital yang dibuka lewat satu tautan
            </h1>
            <p class="mt-5 max-w-xl text-[15px] leading-relaxed text-muted sm:text-base">
                Pilih template, isi dengan foto dan pesanmu, lalu kirim ke WhatsApp. Penerima cukup membukanya di HP, tanpa install aplikasi.
            </p>

            <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                <a href="#katalog"
                   class="rounded-full bg-ink px-7 py-3.5 text-center text-sm font-semibold text-white shadow-lift transition hover:bg-ink/90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    Pilih template
                </a>
                <a href="#cara-kerja"
                   class="rounded-full bg-white px-7 py-3.5 text-center text-sm font-semibold text-ink ring-1 ring-lilac-200 transition hover:bg-lilac-50">
                    Lihat cara kerja
                </a>
            </div>

            <ul class="mt-7 space-y-2 text-sm text-muted">
                <li class="flex items-center gap-2.5">
                    <svg class="h-4 w-4 shrink-0 text-blush-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    @if($lowestPrice)
                        Mulai dari Rp {{ number_format($lowestPrice, 0, ',', '.') }}, tanpa biaya langganan
                    @else
                        Bayar sekali per kado, tanpa biaya langganan
                    @endif
                </li>
                <li class="flex items-center gap-2.5">
                    <svg class="h-4 w-4 shrink-0 text-blush-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Lihat demo dulu sebelum membeli
                </li>
                <li class="flex items-center gap-2.5">
                    <svg class="h-4 w-4 shrink-0 text-blush-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Bayar lewat QRIS atau transfer bank
                </li>
                {{-- Bukti sosial dari data nyata. Kirim $giftsCount dari controller (mis. Gift::count()) --}}
                @if(isset($giftsCount) && $giftsCount >= 10)
                    <li class="flex items-center gap-2.5 font-medium text-ink">
                        <svg class="h-4 w-4 shrink-0 text-blush-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        {{ number_format($giftsCount, 0, ',', '.') }} kado sudah dikirim lewat GiftSaaS
                    </li>
                @endif
            </ul>
        </div>

        {{-- Kado contoh yang bisa dibuka: satu-satunya elemen interaktif di hero --}}
        <div class="mx-auto w-full max-w-xs">
            <button type="button" id="gift-toggle" aria-expanded="false" aria-controls="gift-letter"
                    class="relative mx-auto block h-72 w-64 rounded-3xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blush-600 sm:h-80 sm:w-72">
                <span class="sr-only">Buka kado contoh</span>

                {{-- Tutup kotak (di belakang) --}}
                <span id="gift-lid" aria-hidden="true"
                      class="absolute inset-x-3 bottom-[6.25rem] z-0 block h-12 origin-bottom-left rounded-xl bg-blush-500 transition duration-500 ease-out motion-reduce:transition-none">
                    <span class="absolute inset-y-0 left-1/2 block w-6 -translate-x-1/2 bg-blush-200"></span>
                </span>

                {{-- Surat (muncul saat dibuka). translate-y-0 dihapus agar tidak bentrok dengan kelas dari JS --}}
                <span id="gift-letter" aria-hidden="true"
                      class="pointer-events-none absolute inset-x-8 bottom-20 z-10 block rounded-2xl bg-white p-4 text-left opacity-0 shadow-lift ring-1 ring-lilac-100 transition duration-500 ease-out motion-reduce:transition-none">
                    <span class="block font-display text-lg font-semibold leading-snug">Selamat ulang tahun!</span>
                    <span class="mt-1 block text-xs leading-relaxed text-muted">Terima kasih sudah jadi bagian dari cerita kami.</span>
                    <span class="mt-3 flex gap-1.5 text-base" aria-hidden="true"><span>📸</span><span>💌</span><span>🎵</span></span>
                </span>

                {{-- Badan kotak (di depan) --}}
                <span aria-hidden="true" class="absolute inset-x-6 bottom-0 z-20 block h-28 rounded-2xl bg-blush-100 ring-1 ring-blush-200/70">
                    <span class="absolute inset-y-0 left-1/2 block w-6 -translate-x-1/2 bg-blush-200/90"></span>
                </span>
            </button>
            <p id="gift-caption" class="mt-4 text-center text-sm font-medium text-muted" aria-live="polite">Ketuk kadonya untuk membuka contoh</p>
        </div>
    </div>
</section>


{{-- ================= KATALOG ================= --}}
<section id="katalog" class="mx-auto w-full max-w-6xl scroll-mt-20 px-5 pb-16 sm:px-6 md:pb-20">
    <div class="mb-6 sm:mb-8">
        <h2 class="font-display text-2xl font-semibold tracking-tight sm:text-3xl">Pilih template</h2>
        <p class="mt-1 text-sm text-muted" aria-live="polite">
            <span id="jumlah-template">{{ $activeCat === 'semua' ? $templates->count() : ($categoryCounts[$activeCat] ?? 0) }}</span> template tersedia
        </p>
    </div>

    {{-- Cari & urutkan --}}
    <div class="mb-4 flex flex-col gap-3 sm:flex-row">
        <label class="relative block flex-1">
            <span class="sr-only">Cari template</span>
            <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 110-15 7.5 7.5 0 010 15z"/></svg>
            <input id="cari" type="search" placeholder="Cari template, misalnya ulang tahun" autocomplete="off"
                   class="w-full rounded-full border-0 bg-white py-3 pl-11 pr-4 text-sm text-ink shadow-soft ring-1 ring-lilac-100 placeholder:text-muted/70 focus:ring-2 focus:ring-blush-500">
        </label>
        <label class="block sm:w-52">
            <span class="sr-only">Urutkan template</span>
            <select id="urut"
                    class="w-full rounded-full border-0 bg-white px-4 py-3 text-sm text-ink shadow-soft ring-1 ring-lilac-100 focus:ring-2 focus:ring-blush-500">
                <option value="default">Terlaris dulu</option>
                <option value="rekomendasi" hidden>Paling cocok untukmu</option>
                <option value="murah">Harga terendah</option>
                <option value="mahal">Harga tertinggi</option>
            </select>
        </label>
    </div>

    @if($templates->isEmpty())
        <div class="rounded-3xl bg-white px-6 py-16 text-center ring-1 ring-lilac-100">
            <p class="text-4xl" aria-hidden="true">🎀</p>
            <p class="mt-4 font-display text-lg font-semibold">Template belum tersedia</p>
            <p class="mt-1 text-sm text-muted">Belum ada template yang diaktifkan. Coba lagi nanti.</p>
        </div>
    @else
        <div id="grid" data-cats="{{ $categories->map(fn ($c) => $slugOf($c))->implode(',') }}" class="grid grid-cols-2 gap-3 sm:gap-5 md:grid-cols-3 lg:grid-cols-4">
            @foreach($templates as $template)
                @php
                    $idx      = $loop->index;
                    $catName  = $template->category?->name ?? '';
                    $catSlug  = $slugOf($catName);
                    $minPrice = $template->packages->min('price');
                    $minDays  = $template->packages->min('duration_days');
                    $maxDays  = $template->packages->max('duration_days');
                    $image    = $imageFor($template);
                    $tagSlugs = $template->tags?->pluck('slug')->implode(' ') ?? '';
                    $badge    = in_array($template->id, $bestIds, true) ? 'Terlaris' : null;

                    // Diskon: harga akhir untuk paket termurah
                    $hasDisc  = $minPrice !== null && $template->hasActiveDiscount();
                    $finalMin = $minPrice !== null
                                    ? (float) $minPrice - $template->discountFor((float) $minPrice)
                                    : null;
                @endphp

                <article class="template-card {{ ($activeCat !== 'semua' && $catSlug !== $activeCat) ? 'hidden' : '' }} group relative flex flex-col overflow-hidden rounded-2xl bg-white ring-1 ring-lilac-100 transition duration-300 sm:rounded-3xl md:hover:-translate-y-1 md:hover:shadow-lift"
                         data-index="{{ $idx }}"
                         data-category="{{ $catSlug }}"
                         data-tags="{{ $tagSlugs }}"
                         data-slug="{{ $template->slug }}"
                         data-price="{{ $finalMin !== null ? (int) $finalMin : '' }}"
                         data-search="{{ \Illuminate\Support\Str::lower($template->title . ' ' . $template->description . ' ' . $catName) }}">

                    {{-- Gambar --}}
                    {{-- Gambar --}}
                    <div class="relative aspect-[4/3] overflow-hidden bg-gradient-to-br {{ $tints[$idx % count($tints)] }}" aria-hidden="true">
                        @if($badge)
                            <span class="absolute left-2 top-2 z-10 rounded-full bg-ink px-2 py-0.5 text-[10px] sm:left-3 sm:top-3 sm:px-3 sm:py-1 sm:text-[11px] font-semibold text-white">{{ $badge }}</span>
                        @endif
                        <span class="badge-match absolute right-2 top-2 z-10 hidden rounded-full bg-white px-2 py-0.5 text-[10px] sm:right-3 sm:top-3 sm:px-3 sm:py-1 sm:text-[11px] font-semibold text-blush-700 shadow-soft">Cocok untukmu</span>
                        @if($hasDisc)
                            <span class="absolute bottom-2 left-2 z-10 rounded-full bg-blush-600 px-2 py-0.5 text-[10px] font-bold text-white shadow-soft sm:bottom-3 sm:left-3 sm:px-3 sm:py-1 sm:text-[11px]">Diskon {{ $template->discount_label }}</span>
                        @endif

                        @if($image)
                            <img src="{{ $image }}" alt="" width="640" height="480" loading="lazy" decoding="async"
                                 class="h-full w-full object-cover transition duration-500 motion-reduce:transition-none group-hover:scale-105">
                        @else
                            <span class="absolute -right-8 -top-8 h-32 w-32 rounded-full bg-white/40"></span>
                            <span class="absolute -bottom-10 -left-6 h-28 w-28 rounded-full bg-white/30"></span>
                            <span class="absolute inset-0 grid place-items-center text-4xl sm:text-6xl">{{ $emojiFor($catSlug) }}</span>
                        @endif
                    </div>

                    {{-- Info --}}
                    <div class="flex flex-1 flex-col p-3 sm:p-5">
                        @if($catName)
                            <p class="truncate text-[11px] font-semibold text-blush-700 sm:text-xs">{{ $catName }}</p>
                        @endif

                        <h3 class="mt-0.5 font-display text-sm font-semibold leading-snug sm:mt-1 sm:text-lg">
                            {{-- Seluruh kartu bisa diketuk lewat after:absolute, cincin fokus mengikuti kartu --}}
                            <a href="{{ route('gift.detail', $template->slug) }}"
                               data-track="detail_click"
                               class="transition after:absolute after:inset-0 after:rounded-2xl sm:after:rounded-3xl after:content-[''] hover:text-blush-700 focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-blush-600">
                                {{ $template->title }}
                            </a>
                        </h3>

                        <p class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-muted sm:mt-2 sm:text-sm">{{ $template->description }}</p>

                        @if($minDays)
                            <p class="mt-2 flex items-center gap-1 text-[11px] text-muted sm:mt-3 sm:gap-1.5 sm:text-xs">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/></svg>
                                {{ $minDays == $maxDays ? "Aktif {$minDays} hari" : "Aktif {$minDays} sampai {$maxDays} hari" }}
                            </p>
                        @endif

                        <div class="mt-auto pt-3 sm:pt-5">
                            <div class="mb-2 sm:mb-3">
                                @if($minPrice !== null)
                                    <p class="text-xs text-muted">Mulai dari</p>
                                    @if($hasDisc)
                                        <p class="text-[11px] text-muted sm:text-xs">
                                            <span class="sr-only">Harga normal</span>
                                            <del>Rp {{ number_format($minPrice, 0, ',', '.') }}</del>
                                        </p>
                                    @endif
                                    <p class="text-base font-bold text-ink sm:text-xl">
                                        @if($hasDisc)<span class="sr-only">Harga setelah diskon </span>@endif
                                        Rp {{ number_format($finalMin, 0, ',', '.') }}
                                    </p>
                                @else
                                    <p class="text-sm text-muted">Paket belum diatur</p>
                                @endif
                            </div>

                            {{-- Demo adalah aksi utama: orang membeli setelah melihat hasilnya --}}
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <a href="{{ route('gift.demo', $template->slug) }}"
                                   data-track="demo_click"
                                   class="relative z-10 flex min-h-[44px] items-center justify-center rounded-full bg-ink text-xs font-semibold text-white transition hover:bg-ink/90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    Coba demo gratis
                                </a>
                                <span class="hidden min-h-[44px] items-center justify-center rounded-full bg-white text-xs font-semibold text-ink ring-1 ring-lilac-200 sm:flex transition group-hover:bg-lilac-50">
                                    Lihat detail
                                </span>
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Hasil kosong saat filter/cari --}}
        <div id="filter-kosong" class="hidden rounded-3xl bg-white px-6 py-14 text-center ring-1 ring-lilac-100">
            <p class="text-3xl" aria-hidden="true">🔍</p>
            <p class="mt-3 font-display text-lg font-semibold">Tidak ada template yang cocok</p>
            <p class="mt-1 text-sm text-muted">Coba kata kunci lain atau tampilkan semua kategori.</p>
            <button type="button" data-reset
                    class="mt-5 min-h-[44px] rounded-full bg-ink px-6 text-sm font-semibold text-white transition hover:bg-ink/90">
                Tampilkan semua template
            </button>
        </div>
    @endif
</section>

{{-- ================= CARA KERJA ================= --}}
<section id="cara-kerja" class="scroll-mt-20 border-y border-lilac-100/80 bg-white/60">
    <div class="mx-auto max-w-6xl px-5 py-14 sm:px-6 md:py-20">
        <h2 class="font-display text-2xl font-semibold tracking-tight sm:text-3xl">Dari template sampai tautan siap kirim</h2>

        <ol class="mt-10 grid gap-8 md:grid-cols-3 md:gap-10">
            <li class="flex gap-4 md:block">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-blush-100 font-display text-lg font-semibold text-blush-700" aria-hidden="true">1</span>
                <div class="md:mt-4">
                    <h3 class="font-semibold">Pilih template</h3>
                    <p class="mt-1 text-sm leading-relaxed text-muted">Coba demo-nya dulu, lalu pilih paket dengan masa aktif yang kamu butuhkan.</p>
                </div>
            </li>
            <li class="flex gap-4 md:block">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-lilac-100 font-display text-lg font-semibold text-ink" aria-hidden="true">2</span>
                <div class="md:mt-4">
                    <h3 class="font-semibold">Isi ceritamu</h3>
                    <p class="mt-1 text-sm leading-relaxed text-muted">Tulis pesan, unggah foto kenangan, dan atur detail lain yang diminta template.</p>
                </div>
            </li>
            <li class="flex gap-4 md:block">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-mint-100 font-display text-lg font-semibold text-emerald-800" aria-hidden="true">3</span>
                <div class="md:mt-4">
                    <h3 class="font-semibold">Bayar dan bagikan</h3>
                    <p class="mt-1 text-sm leading-relaxed text-muted">Setelah pembayaran diverifikasi, tautan kado aktif dan siap dikirim ke WhatsApp.</p>
                </div>
            </li>
        </ol>
    </div>
</section>

{{-- ================= FAQ ================= --}}
<section class="mx-auto w-full max-w-3xl px-5 py-14 sm:px-6 md:py-20">
    <h2 class="font-display text-2xl font-semibold tracking-tight sm:text-3xl">Pertanyaan yang sering muncul</h2>

    <div class="mt-8 divide-y divide-lilac-100 border-y border-lilac-100">
        @foreach($faqItems as [$q, $a])
            <details class="group py-4">
                <summary class="flex min-h-[44px] cursor-pointer items-center justify-between gap-4 text-[15px] font-semibold">
                    {{ $q }}
                    <svg class="h-5 w-5 shrink-0 text-muted transition group-open:rotate-45" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
                </summary>
                <p class="mt-3 pr-8 text-sm leading-relaxed text-muted">{{ $a }}</p>
            </details>
        @endforeach
    </div>

    {{-- Data terstruktur FAQ untuk SEO, dibangun dari daftar yang sama --}}
    <script type="application/ld+json">
        {!! json_encode([
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => collect($faqItems)->map(fn ($f) => [
                '@type'          => 'Question',
                'name'           => $f[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]],
            ])->all(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
    </script>
</section>

{{-- ================= AJAKAN AKHIR ================= --}}
<section class="mx-auto w-full max-w-6xl px-5 pb-16 sm:px-6 md:pb-24">
    <div class="rounded-[32px] bg-ink px-6 py-12 text-center sm:px-12 sm:py-16">
        <h2 class="font-display text-2xl font-semibold tracking-tight text-white sm:text-3xl">Siap membuat kado pertamamu?</h2>
        <p class="mx-auto mt-3 max-w-md text-sm leading-relaxed text-white/70">
            @guest Buat akun gratis, pilih template, dan kadonya bisa dikirim hari ini. @else Pilih template berikutnya, atau cek kado yang sudah kamu buat. @endguest
        </p>
        <div class="mt-7 flex flex-col items-center justify-center gap-3 sm:flex-row">
            @guest
                <a href="{{ route('register') }}" class="w-full rounded-full bg-blush-600 px-7 py-3.5 text-sm font-semibold text-white transition hover:bg-blush-700 sm:w-auto">Daftar gratis</a>
                <a href="#katalog" class="w-full rounded-full px-7 py-3.5 text-sm font-semibold text-white ring-1 ring-white/30 transition hover:bg-white/10 sm:w-auto">Lihat template</a>
            @else
                <a href="#katalog" class="w-full rounded-full bg-blush-600 px-7 py-3.5 text-sm font-semibold text-white transition hover:bg-blush-700 sm:w-auto">Pilih template</a>
                @if(Route::has('customer.dashboard'))
                    <a href="{{ route('customer.dashboard') }}" class="w-full rounded-full px-7 py-3.5 text-sm font-semibold text-white ring-1 ring-white/30 transition hover:bg-white/10 sm:w-auto">Lihat kado saya</a>
                @endif
            @endguest
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    (function () {
        /* ---------- Analitik ringan (aman jika belum ada GA/GTM) ---------- */
        function track(name, params) {
            try {
                params = params || {};
                if (typeof window.gtag === 'function') window.gtag('event', name, params);
                if (Array.isArray(window.dataLayer)) window.dataLayer.push(Object.assign({ event: name }, params));
            } catch (e) {}
        }

        /* ---------- Kado contoh di hero ---------- */
        var giftBtn = document.getElementById('gift-toggle');
        if (giftBtn) {
            var lid = document.getElementById('gift-lid');
            var letter = document.getElementById('gift-letter');
            var caption = document.getElementById('gift-caption');
            giftBtn.addEventListener('click', function () {
                var open = giftBtn.getAttribute('aria-expanded') !== 'true';
                giftBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                giftBtn.querySelector('.sr-only').textContent = open ? 'Tutup kado contoh' : 'Buka kado contoh';
                lid.classList.toggle('-translate-x-3', open);
                lid.classList.toggle('-translate-y-4', open);
                lid.classList.toggle('-rotate-[16deg]', open);
                letter.classList.toggle('-translate-y-[4.75rem]', open);
                letter.classList.toggle('opacity-100', open);
                letter.classList.toggle('opacity-0', !open);
                letter.setAttribute('aria-hidden', open ? 'false' : 'true');
                caption.textContent = open
                    ? 'Seperti inilah penerima membuka kadomu'
                    : 'Ketuk kadonya untuk membuka contoh';
            });
        }

        /* ---------- Cari, filter kategori, urutkan, rekomendasi ---------- */
        var grid = document.getElementById('grid');
        if (!grid) return;

        var cards    = Array.prototype.slice.call(grid.querySelectorAll('.template-card'));
        var chips    = document.querySelectorAll('.filter-chip');
        var catList   = (grid.getAttribute('data-cats') || '').split(',').filter(Boolean);
        var hasCats  = catList.length > 0;
        var search   = document.getElementById('cari');
        var sort     = document.getElementById('urut');
        var counter  = document.getElementById('jumlah-template');
        var empty    = document.getElementById('filter-kosong');
        var picks    = document.querySelectorAll('.quiz-q');
        var quizHint = document.getElementById('quiz-hint');
        var quizClear = document.getElementById('quiz-reset');
        var recOption = sort ? sort.querySelector('option[value="rekomendasi"]') : null;
        // cat: '' = belum memilih (daftar disembunyikan), 'semua' = tampilkan semua, selain itu slug kategori
        var state    = { cat: 'semua', q: '' };

        var activeCls = ['bg-ink', 'text-white', 'shadow-soft'];
        var idleCls   = ['bg-white', 'text-muted', 'ring-1', 'ring-lilac-100', 'hover:ring-lilac-200', 'hover:text-ink'];

        function styleChip(chip, on) {
            chip.setAttribute('aria-pressed', on ? 'true' : 'false');
            (on ? idleCls : activeCls).forEach(function (c) { chip.classList.remove(c); });
            (on ? activeCls : idleCls).forEach(function (c) { chip.classList.add(c); });
        }

        function price(card) {
            return card.dataset.price === '' ? null : Number(card.dataset.price);
        }

        function wanted() {
            return Array.prototype.map.call(picks, function (s) { return s.value; }).filter(Boolean);
        }

        function score(card, want) {
            var tags = (card.dataset.tags || '').split(' ');
            var cat  = card.dataset.category;
            return want.filter(function (w) { return tags.indexOf(w) > -1 || cat === w; }).length;
        }

        function apply() {
            var q = state.q.trim().toLowerCase();
            var want = wanted();
            var shown = 0;

            // Daftar baru tampil setelah memilih kategori atau mengetik pencarian.
            // Jika situs belum punya kategori sama sekali, tampilkan semuanya seperti biasa.
            var showList = true;

            cards.forEach(function (card) {
                var catOk = !hasCats || state.cat === '' || state.cat === 'semua' || card.dataset.category === state.cat;
                var ok = showList && catOk && (!q || card.dataset.search.indexOf(q) !== -1);
                card.classList.toggle('hidden', !ok);
                if (ok) shown++;
            });

            var mode = sort ? sort.value : 'default';
            var scores = new Map();
            cards.forEach(function (c) { scores.set(c, want.length ? score(c, want) : 0); });
            var best = 0;
            scores.forEach(function (v) { if (v > best) best = v; });

            // data-index dibaca sebagai angka agar tidak terbanding sebagai string
            function idx(card) { return Number(card.dataset.index); }

            cards.slice().sort(function (a, b) {
                if (mode === 'rekomendasi') {
                    return (scores.get(b) - scores.get(a)) || (idx(a) - idx(b));
                }
                if (mode === 'default') return idx(a) - idx(b);
                var pa = price(a), pb = price(b);
                if (pa === null && pb === null) return idx(a) - idx(b);
                if (pa === null) return 1;      // template tanpa harga selalu di bawah
                if (pb === null) return -1;
                return (mode === 'murah' ? pa - pb : pb - pa) || (idx(a) - idx(b));
            }).forEach(function (card) { grid.appendChild(card); });

            // Lencana "Cocok untukmu" untuk skor tertinggi (> 0)
            cards.forEach(function (card) {
                var badge = card.querySelector('.badge-match');
                if (badge) badge.classList.toggle('hidden', !(want.length && best > 0 && scores.get(card) === best));
            });

            counter.textContent = shown;
            empty.classList.toggle('hidden', !showList || shown !== 0);
            grid.classList.toggle('hidden', !showList || shown === 0);
            return shown;
        }

        function setCategory(cat, updateUrl) {
            state.cat = cat;
            chips.forEach(function (chip) { styleChip(chip, chip.dataset.filter === cat); });
            apply();
            if (updateUrl) {
                try {
                    var url = new URL(window.location.href);
                    if (cat === 'semua') url.searchParams.delete('kategori'); else url.searchParams.set('kategori', cat);
                    history.replaceState(null, '', url);
                } catch (e) {}
            }
        }

        function pick(slug) {
            setCategory(slug, true);
            track('catalog_filter', { category: slug });
        }

        chips.forEach(function (chip) {
            chip.addEventListener('click', function () { pick(chip.dataset.filter); });
        });

        // Pencarian dengan debounce 150 ms; catat pencarian tanpa hasil
        var searchTimer;
        if (search) search.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                state.q = search.value;
                var n = apply();
                if (n === 0 && state.q.trim()) track('catalog_search_empty', { term: state.q.trim().toLowerCase() });
            }, 150);
        });

        if (sort) sort.addEventListener('change', function () {
            apply();
            track('catalog_sort', { mode: sort.value });
        });

        // Bantu pilih
        function onQuiz() {
            var want = wanted();
            if (recOption) recOption.hidden = want.length === 0;
            if (sort) sort.value = want.length ? 'rekomendasi' : 'default';
            if (quizClear) quizClear.classList.toggle('hidden', want.length === 0);
            apply();
            if (quizHint) {
                quizHint.classList.toggle('hidden', want.length === 0);
                quizHint.textContent = want.length ? 'Template diurutkan berdasarkan kecocokan dengan pilihanmu.' : '';
            }
            if (want.length) track('quiz_complete', { answers: want.join(',') });
        }
        picks.forEach(function (s) { s.addEventListener('change', onQuiz); });
        if (quizClear) quizClear.addEventListener('click', function () {
            picks.forEach(function (s) { s.value = ''; });
            onQuiz();
        });

        // Klik demo dan detail
        document.getElementById('katalog').addEventListener('click', function (e) {
            var link = e.target.closest ? e.target.closest('[data-track]') : null;
            if (!link) return;
            var card = link.closest('.template-card, .row-card');
            track(link.dataset.track, { template: card ? card.dataset.slug : '' });
        });

        document.querySelectorAll('[data-reset]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (search) search.value = '';
                picks.forEach(function (s) { s.value = ''; });
                if (recOption) recOption.hidden = true;
                if (quizClear) quizClear.classList.add('hidden');
                if (quizHint) quizHint.classList.add('hidden');
                if (sort) sort.value = 'default';
                state.q = '';
                setCategory('semua', true);
            });
        });

        // Kategori dari URL (?kategori=ulang-tahun atau ?kategori=semua), jika ada dan cocok
        var fromUrl = new URLSearchParams(window.location.search).get('kategori');
        var valid = fromUrl && (fromUrl === 'semua' || catList.indexOf(fromUrl) > -1);
        setCategory(valid ? fromUrl : 'semua', false);
    })();
</script>
@endpush