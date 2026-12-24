@extends('layouts.customer')

@section('title', $template->title . ' | Detail Kado GiftSaaS')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) $template->description), 155))

@section('content')
@php
    $packages = $template->packages->sortBy('price')->values();
    $hasPackages = $packages->isNotEmpty();

    // Paket terpilih: dari ?paket=ID bila valid, selain itu yang bertanda populer, selain itu yang termurah
    $selected = $packages->firstWhere('id', (int) request('paket'))
        ?? $packages->firstWhere('is_popular', true)
        ?? $packages->first();

    $catName = $template->category?->name;

    // Utamakan accessor preview_url (tanpa file_exists per request), fallback ke logika katalog
    $image = $template->preview_url ?? null;
    if (! $image && ! empty($template->preview_image)) {
        $p = $template->preview_image;
        $image = \Illuminate\Support\Str::startsWith($p, ['http://', 'https://'])
            ? $p
            : (file_exists(public_path($p)) ? asset($p) : null);
    }

    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');

    // Diskon: harga akhir sebuah paket setelah diskon template yang sedang berlaku
    $hasDisc = $hasPackages && $template->hasActiveDiscount();
    $finalOf = fn ($pkg) => (float) $pkg->price - $template->discountFor((float) $pkg->price);

    // Kirim $related dari controller: Template::with('packages', 'category')->..., kategori sama, take(3).
    $related = ($related ?? collect())->take(3);

    // Opsional. Kolom/atribut ini boleh belum ada; blok hanya tampil bila datanya ada.
    //   $template->features  : array string, isi "Yang kamu dapat"
    //   $template->occasions : array string, mis. ['Ulang tahun', 'Anniversary']
    //   $template->gifts_count : jumlah kado yang sudah dibuat dari template ini
    $features  = is_array($template->features ?? null) ? array_values(array_filter($template->features)) : [];
    $occasions = is_array($template->occasions ?? null) ? array_values(array_filter($template->occasions)) : [];
    $giftsCount = (int) ($template->gifts_count ?? 0);
    $showProof = $giftsCount >= 10; // jangan pajang angka kecil

    $detailUrl = route('gift.detail', $template->slug);

    // Teks bilah bawah HP: nama paket + masa aktif kado
    $selIndex = $selected ? ($packages->search(fn ($p) => $p->id === $selected->id) ?: 0) : 0;
    $selName  = $selected?->name ?: 'Paket ' . ($selIndex + 1);
    $selDays  = $selected ? (int) $selected->duration_days : 0;
    $selLabel = $selName . ($selDays > 0 ? ' · ' . $selDays . ' hari' : '');
@endphp

<div class="mx-auto w-full max-w-5xl px-5 pb-28 pt-8 sm:px-6 lg:pb-16 lg:pt-10">

    <a href="{{ route('home') }}#katalog"
       class="mb-6 inline-flex min-h-[44px] items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink">
        <span aria-hidden="true">←</span> Kembali ke katalog
    </a>

    <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12">

        {{-- ============ KIRI: pratinjau, fitur, cara kerja ============ --}}
        <div class="space-y-6 lg:col-span-7">

            <div class="relative overflow-hidden rounded-[32px] bg-white p-3 shadow-soft ring-1 ring-lilac-100">
                <div class="relative aspect-[16/10] w-full overflow-hidden rounded-[24px] bg-gradient-to-br from-blush-50 via-lilac-50 to-blush-100">
                    @if($image)
                        <img src="{{ $image }}" alt="Pratinjau template {{ $template->title }}" width="960" height="600"
                             decoding="async" fetchpriority="high" class="h-full w-full object-cover">
                    @else
                        <div class="grid h-full w-full place-items-center text-6xl" aria-hidden="true">✨</div>
                    @endif

                    @if(Route::has('gift.demo'))
                        <a href="{{ route('gift.demo', $template->slug) }}" data-track="demo_click"
                           class="absolute bottom-3 right-3 flex min-h-[44px] items-center rounded-full bg-ink/90 px-5 text-xs font-semibold text-white shadow-lift backdrop-blur transition hover:bg-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                            ▶ Coba demo gratis
                        </a>
                    @endif
                </div>
                @if($catName)
                    <span class="absolute left-6 top-6 rounded-full bg-white/90 px-3.5 py-1.5 text-xs font-bold text-blush-700 shadow-sm backdrop-blur-md">{{ $catName }}</span>
                @endif
                @if($hasDisc)
                    <span class="absolute right-6 top-6 rounded-full bg-blush-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-sm">Diskon {{ $template->discount_label }}</span>
                @endif
            </div>

            @if(count($features) > 0)
                <section class="rounded-[28px] bg-white p-6 shadow-soft ring-1 ring-lilac-100/70 sm:p-8" aria-labelledby="h-fitur">
                    <h2 id="h-fitur" class="border-b border-lilac-100 pb-3 font-display text-lg font-semibold">Yang kamu dapat</h2>
                    <ul class="mt-4 space-y-3">
                        @foreach($features as $feature)
                            <li class="flex items-start gap-3 text-sm text-muted">
                                <span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-50 text-[11px] font-bold text-emerald-700" aria-hidden="true">✓</span>
                                <span>{{ $feature }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="rounded-[28px] bg-white p-6 shadow-soft ring-1 ring-lilac-100/70 sm:p-8" aria-labelledby="h-alur">
                <h2 id="h-alur" class="border-b border-lilac-100 pb-3 font-display text-lg font-semibold">Setelah kamu klik “Buat kado ini”</h2>
                <ol class="mt-4 space-y-4 text-sm">
                    <li class="flex gap-3"><span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-blush-100 text-xs font-bold text-blush-700" aria-hidden="true">1</span>
                        <span><strong class="font-semibold">Isi cerita.</strong> <span class="text-muted">Tulis pesan dan unggah foto kenangan.</span></span></li>
                    <li class="flex gap-3"><span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-lilac-100 text-xs font-bold text-ink" aria-hidden="true">2</span>
                        <span><strong class="font-semibold">Bayar.</strong> <span class="text-muted">Lewat QRIS atau transfer bank, lalu unggah bukti bayar.</span></span></li>
                    <li class="flex gap-3"><span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-mint-100 text-xs font-bold text-emerald-800" aria-hidden="true">3</span>
                        <span><strong class="font-semibold">Bagikan.</strong> <span class="text-muted">Setelah pembayaran diverifikasi, tautan aktif dan siap dikirim ke WhatsApp.</span></span></li>
                </ol>
            </section>
        </div>

        {{-- ============ KANAN: paket dan aksi ============ --}}
        <div class="lg:col-span-5">
            <div class="space-y-5 rounded-[28px] bg-white p-6 shadow-soft ring-1 ring-lilac-100/70 sm:p-8 lg:sticky lg:top-24">

                <div>
                    <h1 class="font-display text-2xl font-semibold text-ink sm:text-3xl">{{ $template->title }}</h1>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ $template->description }}</p>

                    @if($hasDisc)
                        <p class="mt-3 rounded-2xl bg-blush-50 px-4 py-2.5 text-xs font-semibold text-blush-700 ring-1 ring-blush-200/70">
                            Diskon {{ $template->discount_label }} untuk semua paket
                            @if($template->discount_ends_at)
                                <span class="font-normal text-blush-700/80">· berlaku sampai {{ $template->discount_ends_at->translatedFormat('j F Y, H:i') }}</span>
                            @endif
                        </p>
                    @endif

                    @if(count($occasions) > 0)
                        <p class="mt-3 text-sm text-ink"><span class="font-semibold">Cocok untuk:</span> <span class="text-muted">{{ implode(', ', $occasions) }}</span></p>
                    @endif

                    @if($showProof)
                        <p class="mt-1 text-sm text-muted">Sudah dipakai untuk {{ number_format($giftsCount, 0, ',', '.') }} kado.</p>
                    @endif
                </div>

                @if($hasPackages)
                    {{-- Formulir GET: tetap berfungsi tanpa JavaScript. Controller gift.create membaca ?paket=ID --}}
                    <form id="paket-form" method="GET" action="{{ route('gift.create', $template->slug) }}" class="space-y-4">
                        <fieldset>
                            <legend class="mb-2 text-sm font-semibold">Pilih paket</legend>
                            <div class="space-y-2">
                                @foreach($packages as $pkg)
                                    @php
                                        $pkgName  = $pkg->name ?: 'Paket ' . $loop->iteration;
                                        $pkgFinal = $finalOf($pkg);
                                        $pkgMeta = implode(', ', array_filter([
                                            ((int) $pkg->duration_days) > 0 ? 'Aktif ' . (int) $pkg->duration_days . ' hari' : null,
                                            $pkg->description ?: null,
                                        ]));
                                    @endphp
                                    <label class="block cursor-pointer">
                                        <input type="radio" name="paket" value="{{ $pkg->id }}" class="peer sr-only"
                                               data-price="{{ (int) $pkgFinal }}" data-name="{{ $pkgName }}" data-duration="{{ (int) $pkg->duration_days }}"
                                               @checked($selected && $selected->id === $pkg->id)>
                                        <span class="flex items-center justify-between gap-3 rounded-2xl bg-canvas p-4 ring-1 ring-lilac-100 transition peer-checked:bg-blush-50 peer-checked:ring-2 peer-checked:ring-blush-600 peer-focus-visible:ring-2 peer-focus-visible:ring-ink">
                                            <span class="min-w-0">
                                                <span class="flex flex-wrap items-center gap-2">
                                                    <span class="text-sm font-semibold">{{ $pkgName }}</span>
                                                    @if(!empty($pkg->is_popular))
                                                        <span class="rounded-full bg-ink px-2 py-0.5 text-[11px] font-semibold text-white">Populer</span>
                                                    @endif
                                                </span>
                                                @if($pkgMeta !== '')
                                                    <span class="mt-0.5 block text-xs text-muted">{{ $pkgMeta }}</span>
                                                @endif
                                            </span>
                                            <span class="shrink-0 text-right">
                                                @if($hasDisc)
                                                    <span class="block text-xs text-muted"><span class="sr-only">Harga normal </span><del>{{ $rp($pkg->price) }}</del></span>
                                                @endif
                                                <span class="block font-display text-lg font-bold text-blush-700">@if($hasDisc)<span class="sr-only">Harga setelah diskon </span>@endif{{ $rp($pkgFinal) }}</span>
                                            </span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <div class="space-y-3">
                            <button type="submit" data-track="create_click"
                                    class="block min-h-[52px] w-full rounded-2xl bg-ink py-4 text-center text-sm font-bold text-white shadow-lift transition hover:bg-ink/90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                Buat kado ini
                            </button>
                            @if(Route::has('gift.demo'))
                                <a href="{{ route('gift.demo', $template->slug) }}" data-track="demo_click"
                                   class="flex min-h-[48px] w-full items-center justify-center rounded-2xl bg-white text-xs font-bold text-ink ring-1 ring-lilac-200 transition hover:bg-lilac-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    Coba demo gratis, tanpa akun
                                </a>
                            @endif
                        </div>
                    </form>
                @else
                    <div class="rounded-2xl bg-canvas p-5 text-sm text-muted ring-1 ring-lilac-100">
                        <p class="font-semibold text-ink">Paket belum tersedia</p>
                        <p class="mt-1">Template ini belum bisa dipesan. Kamu masih bisa mencoba demo-nya.</p>
                    </div>
                    @if(Route::has('gift.demo'))
                        <a href="{{ route('gift.demo', $template->slug) }}" data-track="demo_click"
                           class="flex min-h-[48px] w-full items-center justify-center rounded-2xl bg-ink text-sm font-bold text-white transition hover:bg-ink/90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">Coba demo gratis</a>
                    @endif
                @endif

                <ul class="space-y-1.5 border-t border-lilac-100 pt-4 text-xs text-muted">
                    <li class="flex gap-2"><span aria-hidden="true">💳</span> Bayar lewat QRIS atau transfer bank.</li>
                    <li class="flex gap-2"><span aria-hidden="true">🔗</span> Tautan unik aktif setelah pembayaran diverifikasi.</li>
                    <li class="flex gap-2"><span aria-hidden="true">📱</span> Penerima membuka di browser, tanpa install aplikasi.</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- ============ Template serupa ============ --}}
    @if($related->isNotEmpty())
        <section class="mt-14" aria-labelledby="h-serupa">
            <h2 id="h-serupa" class="font-display text-xl font-semibold sm:text-2xl">Template serupa</h2>
            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
                @foreach($related as $r)
                    @php
                        // Hindari N+1: pakai withMin('packages','price') dari controller, atau relasi yang sudah di-load.
                        $rMin = $r->packages_min_price
                            ?? ($r->relationLoaded('packages') ? $r->packages->min('price') : null);

                        // Harga setelah diskon milik template serupa itu sendiri
                        $rFinal = $rMin !== null ? (float) $rMin - $r->discountFor((float) $rMin) : null;
                        $rDisc  = $rMin !== null && $r->hasActiveDiscount();
                    @endphp
                    <a href="{{ route('gift.detail', $r->slug) }}"
                       class="group block rounded-3xl bg-white p-5 ring-1 ring-lilac-100 transition hover:shadow-lift focus-visible:outline focus-visible:outline-2 focus-visible:outline-ink">
                        @if($r->category?->name)<p class="text-xs font-semibold text-blush-700">{{ $r->category->name }}</p>@endif
                        <h3 class="mt-1 font-display text-lg font-semibold leading-snug group-hover:text-blush-700">{{ $r->title }}</h3>
                        <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $r->description }}</p>
                        @if($rFinal !== null)
                            <p class="mt-3 text-sm font-bold">
                                Mulai {{ $rp($rFinal) }}
                                @if($rDisc)
                                    <del class="ml-1 text-xs font-normal text-muted"><span class="sr-only">Harga normal </span>{{ $rp($rMin) }}</del>
                                    <span class="ml-1 rounded-full bg-blush-600 px-2 py-0.5 text-[11px] font-bold text-white">{{ $r->discount_label }}</span>
                                @endif
                            </p>
                        @endif
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>

{{-- Bilah aksi bawah untuk HP. Dirender di akhir <body> lewat stack supaya position:fixed
     tidak rusak oleh transform/filter/overflow pada elemen induk di layout. --}}
@if($hasPackages)
@push('scripts')
<div class="fixed inset-x-0 bottom-0 z-50 border-t border-lilac-100 bg-white px-5 pt-3 shadow-[0_-4px_16px_rgba(0,0,0,0.06)] lg:hidden"
     style="position:fixed; bottom:0; left:0; right:0; padding-bottom:max(.75rem, env(safe-area-inset-bottom))">
    <div class="mx-auto flex max-w-5xl items-center justify-between gap-4">
        <div class="min-w-0" aria-live="polite">
            <p class="truncate text-xs text-muted" data-selected-name>{{ $selLabel }}</p>
            <p class="font-display text-lg font-bold leading-tight" data-selected-price>{{ $rp($selected ? $finalOf($selected) : 0) }}</p>
        </div>
        <button type="submit" form="paket-form" data-track="create_click"
                class="min-h-[48px] shrink-0 rounded-full bg-ink px-7 text-sm font-bold text-white shadow-lift transition hover:bg-ink/90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">Buat kado ini</button>
    </div>
</div>
@endpush
@endif

{{-- Data terstruktur untuk mesin pencari (harga setelah diskon yang sedang berlaku) --}}
@if($hasPackages)
<script type="application/ld+json">
{!! json_encode(array_filter([
    '@context'    => 'https://schema.org',
    '@type'       => 'Product',
    'name'        => $template->title,
    'description' => strip_tags((string) $template->description),
    'url'         => $detailUrl,
    'sku'         => (string) ($template->slug),
    'image'       => $image ?: null,
    'category'    => $catName,
    'offers'      => [
        '@type'         => 'AggregateOffer',
        'url'           => $detailUrl,
        'priceCurrency' => 'IDR',
        'lowPrice'      => (int) $packages->map($finalOf)->min(),
        'highPrice'     => (int) $packages->map($finalOf)->max(),
        'offerCount'    => $packages->count(),
        'availability'  => 'https://schema.org/InStock',
    ],
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
</script>
@endif
@endsection

{{-- Pastikan layouts/customer.blade.php punya @stack('scripts') sebelum </body>. --}}
@push('scripts')
<script>
(function () {
    function track(name, params) {
        try {
            params = params || {};
            if (typeof window.gtag === 'function') window.gtag('event', name, params);
            if (Array.isArray(window.dataLayer)) window.dataLayer.push(Object.assign({ event: name }, params));
        } catch (e) {}
    }
    var slug = @json($template->slug);
    var rupiah = new Intl.NumberFormat('id-ID');
    var radios = document.querySelectorAll('#paket-form input[name="paket"]');
    var barName = document.querySelector('[data-selected-name]');
    var barPrice = document.querySelector('[data-selected-price]');

    radios.forEach(function (r) {
        r.addEventListener('change', function () {
            if (!r.checked) return;
            if (barName) {
                var days = +r.dataset.duration || 0;
                barName.textContent = r.dataset.name + (days > 0 ? ' · ' + days + ' hari' : '');
            }
            if (barPrice) barPrice.textContent = 'Rp ' + rupiah.format(+r.dataset.price);
            track('package_select', { template: slug, package: r.value });
        });
    });

    document.addEventListener('click', function (e) {
        var el = e.target.closest ? e.target.closest('[data-track]') : null;
        if (el) track(el.dataset.track, { template: slug });
    });
})();
</script>
@endpush