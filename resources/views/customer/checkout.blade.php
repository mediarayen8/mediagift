@extends('layouts.customer')

@section('title', 'Pembayaran | GiftSaaS')

@section('content')
@php
    // Daftar metode bawaan. Dipakai hanya jika controller TIDAK mengirim $paymentSettings.
    $staticMethods = [
        ['value' => 'qris',    'badge' => 'QRIS', 'name' => 'QRIS',                  'desc' => 'GoPay, OVO, DANA, BCA, ShopeePay, dan lainnya', 'tag' => 'Disarankan'],
        ['value' => 'bca',     'badge' => 'BCA',  'name' => 'Transfer Bank BCA',     'desc' => 'Virtual Account atau transfer manual', 'tag' => null],
        ['value' => 'mandiri', 'badge' => 'MDR',  'name' => 'Transfer Bank Mandiri', 'desc' => 'Virtual Account Mandiri', 'tag' => null],
        ['value' => 'dana',    'badge' => 'E-WL', 'name' => 'DANA atau GoPay',       'desc' => 'Bayar lewat dompet digital', 'tag' => null],
    ];

    // Jika controller mengirim $paymentSettings (tabel payment_settings), pakai itu.
    if (isset($paymentSettings)) {
        $methods = collect($paymentSettings)
            ->filter(fn ($s) => $s->is_active ?? true)
            ->map(function ($s) {
                $isQris = strtolower($s->gateway_code) === 'qris';
                return [
                    'value' => $s->gateway_code,
                    'badge' => strtoupper(mb_substr($s->gateway_code, 0, 4)),
                    'name'  => $s->name,
                    'desc'  => $isQris
                        ? 'GoPay, OVO, DANA, BCA, ShopeePay, dan lainnya'
                        : (filled($s->account_holder) ? 'a.n. ' . $s->account_holder : 'Transfer lalu unggah bukti pembayaran'),
                    'tag'   => $isQris ? 'Disarankan' : null,
                ];
            })->values()->all();
    } else {
        $methods = $staticMethods;
    }

    // QRIS selalu paling atas, sisanya mengikuti urutan
    $methods  = collect($methods)->sortBy(fn ($m) => strtolower($m['value']) === 'qris' ? 0 : 1)->values()->all();
    $selected = old('payment_method', $methods[0]['value'] ?? null);
    $current  = collect($methods)->firstWhere('value', $selected) ?? ($methods[0] ?? null);
    $selected = $current['value'] ?? null;
    $rupiah   = 'Rp ' . number_format($price, 0, ',', '.');

    // ---------- Diskon ----------
    // Asumsi: $price = harga akhir yang ditagih (sudah dipotong diskon), dihitung di controller dengan
    // rumus yang sama seperti halaman katalog: harga paket - $template->discountFor(harga paket).
    $template     = $generatedWebsite->template;
    $normalPrice  = $package ? (float) $package->price : (float) $price;

    // Diskon tampil hanya jika template punya diskon aktif DAN harga tagihan memang lebih murah dari harga normal
    $hasDisc      = $package && $template->hasActiveDiscount() && $normalPrice > (float) $price;
    $discAmount   = $hasDisc ? $normalPrice - (float) $price : 0;
    $rupiahNormal = 'Rp ' . number_format($normalPrice, 0, ',', '.');
    $rupiahDisc   = 'Rp ' . number_format($discAmount, 0, ',', '.');
@endphp

<div class="mx-auto w-full max-w-xl px-4 pb-6 pt-4 sm:px-6 sm:pt-8">

    {{-- Langkah --}}
    <ol class="mb-4 flex items-center gap-2 text-[11px] font-semibold" aria-label="Langkah pembuatan kado">
        <li class="flex items-center gap-1.5 text-muted">
            <span class="grid h-5 w-5 place-items-center rounded-full bg-mint-100 text-emerald-900" aria-hidden="true">✓</span> Isi cerita
        </li>
        <li class="h-px flex-1 bg-lilac-200" aria-hidden="true"></li>
        <li class="flex items-center gap-1.5 text-ink" aria-current="step">
            <span class="grid h-5 w-5 place-items-center rounded-full bg-ink text-white" aria-hidden="true">2</span> Bayar
        </li>
        <li class="h-px flex-1 bg-lilac-200" aria-hidden="true"></li>
        <li class="flex items-center gap-1.5 text-muted">
            <span class="grid h-5 w-5 place-items-center rounded-full bg-lilac-100" aria-hidden="true">3</span> Bagikan
        </li>
    </ol>

    <h1 class="font-display text-xl font-semibold tracking-tight sm:text-3xl">Pilih metode pembayaran</h1>
    <p class="mt-1 text-xs leading-relaxed text-muted sm:text-sm">Link unik kadomu aktif setelah pembayaran terkonfirmasi.</p>

    @if ($errors->any())
        <div id="pay-error" tabindex="-1" role="alert"
             class="mt-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-medium text-red-800 sm:text-sm">
            @foreach (array_unique($errors->all()) as $msg)
                <p>{{ $msg }}</p>
            @endforeach
        </div>
    @endif

    <form id="pay-form" action="{{ route('gift.checkout.process', $generatedWebsite->slug) }}" method="POST" class="mt-4" novalidate>
        @csrf

        {{-- Satu kartu: ringkasan, metode (dropdown), lalu tombol bayar --}}
        <div class="rounded-3xl bg-white p-4 ring-1 ring-lilac-100 shadow-sm sm:p-6">

            {{-- ===================== RINGKASAN ===================== --}}
            <section aria-labelledby="h-ringkasan">
                <h2 id="h-ringkasan" class="mb-2.5 font-display text-base font-semibold">Ringkasan pesanan</h2>
                <dl class="space-y-1.5 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted">Template</dt>
                        <dd class="text-right font-semibold">{{ $generatedWebsite->template->title }}</dd>
                    </div>
                    @if (filled($generatedWebsite->recipient_name ?? null))
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Untuk</dt>
                            <dd class="text-right font-semibold">{{ $generatedWebsite->recipient_name }}</dd>
                        </div>
                    @endif
                    @if ($package)
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Paket</dt>
                            <dd class="text-right font-semibold">{{ $package->name }}@if ($package->duration_days) ({{ $package->duration_days }} hari)@endif</dd>
                        </div>
                    @endif
                </dl>

                {{-- Rincian diskon (hanya jika ada diskon aktif) --}}
                @if ($hasDisc)
                    <dl class="mt-3 space-y-1.5 border-t border-lilac-100 pt-3 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Harga normal</dt>
                            <dd class="text-right text-muted"><del>{{ $rupiahNormal }}</del></dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt class="flex items-center gap-2 text-muted">
                                Diskon
                                <span class="rounded-full bg-blush-600 px-2 py-0.5 text-[11px] font-bold text-white">{{ $template->discount_label }}</span>
                            </dt>
                            <dd class="text-right font-semibold text-emerald-700">&minus; {{ $rupiahDisc }}</dd>
                        </div>
                    </dl>
                @endif

                <div class="mt-3 flex items-center justify-between rounded-2xl bg-lilac-50 px-4 py-2.5">
                    <span class="text-sm font-semibold">Total tagihan</span>
                    <span class="font-display text-xl font-semibold text-blush-700">{{ $rupiah }}</span>
                </div>
            </section>

            <hr class="my-4 border-lilac-100">

            {{-- ===================== METODE (DROPDOWN) ===================== --}}
            <div>
                <span id="pm-label" class="mb-2.5 block font-display text-base font-semibold">Metode pembayaran</span>

                @if (empty($methods))
                    <p class="rounded-2xl bg-blush-50 p-3 text-xs leading-relaxed text-blush-700 ring-1 ring-blush-100">
                        Belum ada metode pembayaran yang tersedia. Silakan coba lagi nanti atau hubungi admin.
                    </p>
                @else
                    <div id="pm" class="relative">
                        <input type="hidden" name="payment_method" id="pm-input" value="{{ $selected }}">

                        {{-- Tombol: hanya menampilkan metode yang sedang dipilih --}}
                        <button type="button" id="pm-btn" aria-haspopup="listbox" aria-expanded="false" aria-controls="pm-list" aria-labelledby="pm-label"
                                class="flex min-h-[60px] w-full items-center gap-3 rounded-2xl bg-white p-2.5 pr-4 text-left ring-1 ring-lilac-200 transition hover:ring-lilac-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink">
                            <span id="pm-current" class="flex min-w-0 flex-1 items-center gap-3">
                                <span class="grid h-10 w-12 shrink-0 place-items-center rounded-xl bg-lilac-100 text-[11px] font-bold tracking-wide text-ink" aria-hidden="true">{{ $current['badge'] }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-center gap-x-2 text-sm font-semibold leading-tight text-ink">
                                        {{ $current['name'] }}
                                        @if ($current['tag'])
                                            <span class="rounded-full bg-mint-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-900">{{ $current['tag'] }}</span>
                                        @endif
                                    </span>
                                    <span class="mt-0.5 block truncate text-xs text-muted">{{ $current['desc'] }}</span>
                                </span>
                            </span>
                            <svg id="pm-chevron" class="h-5 w-5 shrink-0 text-muted transition-transform" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 7.5l5 5 5-5"/></svg>
                        </button>

                        {{-- Daftar pilihan: tersembunyi sampai tombol diketuk --}}
                        <ul id="pm-list" role="listbox" tabindex="-1" aria-labelledby="pm-label"
                            class="absolute left-0 right-0 top-full z-30 mt-2 hidden max-h-72 space-y-1 overflow-y-auto rounded-2xl bg-white p-1.5 shadow-lift ring-1 ring-lilac-200 focus:outline-none">
                            @foreach ($methods as $i => $m)
                                <li role="option" id="pm-opt-{{ $i }}" data-value="{{ $m['value'] }}" aria-selected="{{ $selected === $m['value'] ? 'true' : 'false' }}"
                                    class="flex min-h-[56px] cursor-pointer items-center gap-3 rounded-xl p-2.5 transition hover:bg-lilac-50">
                                    <span data-content class="flex min-w-0 flex-1 items-center gap-3">
                                        <span class="grid h-10 w-12 shrink-0 place-items-center rounded-xl bg-lilac-100 text-[11px] font-bold tracking-wide text-ink" aria-hidden="true">{{ $m['badge'] }}</span>
                                        <span class="min-w-0 flex-1">
                                            <span class="flex flex-wrap items-center gap-x-2 text-sm font-semibold leading-tight text-ink">
                                                {{ $m['name'] }}
                                                @if ($m['tag'])
                                                    <span class="rounded-full bg-mint-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-900">{{ $m['tag'] }}</span>
                                                @endif
                                            </span>
                                            <span class="mt-0.5 block truncate text-xs text-muted">{{ $m['desc'] }}</span>
                                        </span>
                                    </span>
                                    <svg data-check class="h-5 w-5 shrink-0 text-blush-600 {{ $selected === $m['value'] ? '' : 'hidden' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 10.5l3.5 3.5 7.5-8"/></svg>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <p id="pm-error" role="alert" class="mt-1.5 hidden text-xs font-medium text-red-700">Pilih salah satu metode pembayaran.</p>
                    <p class="mt-1.5 text-[11px] text-muted">Ketuk untuk memilih metode lain ({{ count($methods) }} tersedia).</p>
                @endif
            </div>

            {{-- ===================== BAYAR ===================== --}}
            <div class="mt-4" style="padding-bottom:env(safe-area-inset-bottom)">
                <button type="submit" id="pay-btn" data-label="Bayar {{ $rupiah }}" @disabled(empty($methods))
                        class="min-h-[48px] w-full rounded-full bg-ink px-6 text-sm font-semibold text-white shadow-lift transition hover:bg-ink/90 disabled:cursor-not-allowed disabled:opacity-60">
                    Bayar {{ $rupiah }}
                </button>
                <p class="mt-2 text-center text-[11px] text-muted">Setelah ini kamu akan melihat instruksi pembayaran.</p>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('pay-form'), payBtn = document.getElementById('pay-btn');
    if (!form) return;

    // Bila server menolak, fokus ke pesan agar tidak terlewat
    var err = document.getElementById('pay-error');
    if (err) { err.scrollIntoView({ block: 'center' }); setTimeout(function () { err.focus({ preventScroll: true }); }, 150); }

    // ---------- Dropdown metode pembayaran ----------
    var pm = document.getElementById('pm');
    var input, btn, list, current, chevron, pmError, opts = [], selIdx = 0, activeIdx = 0, isOpen = false;

    if (pm) {
        input   = document.getElementById('pm-input');
        btn     = document.getElementById('pm-btn');
        list    = document.getElementById('pm-list');
        current = document.getElementById('pm-current');
        chevron = document.getElementById('pm-chevron');
        pmError = document.getElementById('pm-error');
        opts    = Array.prototype.slice.call(list.querySelectorAll('[role="option"]'));

        opts.forEach(function (o, i) { if (o.dataset.value === input.value) selIdx = i; });
        activeIdx = selIdx;
        paintSelected();

        btn.addEventListener('click', function () { isOpen ? close(true) : open(); });
        btn.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); open(); }
        });

        list.addEventListener('click', function (e) {
            var li = e.target.closest('[role="option"]');
            if (!li) return;
            choose(opts.indexOf(li));
        });

        list.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') { e.preventDefault(); setActive(Math.min(activeIdx + 1, opts.length - 1)); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(Math.max(activeIdx - 1, 0)); }
            else if (e.key === 'Home') { e.preventDefault(); setActive(0); }
            else if (e.key === 'End') { e.preventDefault(); setActive(opts.length - 1); }
            else if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); choose(activeIdx); }
            else if (e.key === 'Escape') { e.preventDefault(); close(true); }
            else if (e.key === 'Tab') { close(false); }
        });

        document.addEventListener('click', function (e) { if (isOpen && !pm.contains(e.target)) close(false); });
    }

    function place() {
        // Buka ke atas bila ruang di bawah tidak cukup
        list.classList.remove('bottom-full', 'mb-2');
        list.classList.add('top-full', 'mt-2');
        var r = btn.getBoundingClientRect();
        var need = Math.min(list.scrollHeight, 288) + 16;
        var below = window.innerHeight - r.bottom;
        if (below < need && r.top > below) {
            list.classList.remove('top-full', 'mt-2');
            list.classList.add('bottom-full', 'mb-2');
        }
    }

    function open() {
        if (isOpen) return;
        isOpen = true;
        list.classList.remove('hidden');
        place();
        btn.setAttribute('aria-expanded', 'true');
        chevron.classList.add('rotate-180');
        setActive(selIdx);
        list.focus({ preventScroll: true });
    }

    function close(returnFocus) {
        if (!isOpen) return;
        isOpen = false;
        list.classList.add('hidden');
        btn.setAttribute('aria-expanded', 'false');
        chevron.classList.remove('rotate-180');
        if (returnFocus) btn.focus();
    }

    function setActive(i) {
        opts.forEach(function (o) { o.classList.remove('ring-2', 'ring-inset', 'ring-lilac-300'); });
        activeIdx = i;
        opts[i].classList.add('ring-2', 'ring-inset', 'ring-lilac-300');
        list.setAttribute('aria-activedescendant', opts[i].id);
        opts[i].scrollIntoView({ block: 'nearest' });
    }

    function choose(i) {
        selIdx = i;
        input.value = opts[i].dataset.value;
        paintSelected();
        pmError.classList.add('hidden');
        close(true);
    }

    function paintSelected() {
        opts.forEach(function (o, i) {
            var on = i === selIdx;
            o.setAttribute('aria-selected', on ? 'true' : 'false');
            o.classList.toggle('bg-blush-100/40', on);
            o.querySelector('[data-check]').classList.toggle('hidden', !on);
        });
        current.innerHTML = opts[selIdx].querySelector('[data-content]').innerHTML;
    }

    // ---------- Kirim form ----------
    form.addEventListener('submit', function (e) {
        if (pm && !input.value) {
            e.preventDefault();
            pmError.classList.remove('hidden');
            btn.focus();
            return;
        }
        // Cegah bayar ganda: satu klik, satu transaksi
        payBtn.disabled = true;
        payBtn.textContent = 'Memproses…';
    });
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) { payBtn.disabled = false; payBtn.textContent = payBtn.dataset.label; }
    });
})();
</script>
@endpush