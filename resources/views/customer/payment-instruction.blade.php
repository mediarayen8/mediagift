@extends('layouts.customer')

@section('title', 'Instruksi Pembayaran | GiftSaaS')

@section('content')
@php
    $paymentSetting = $paymentSetting ?? null;

    // URL gambar QR dari admin (path relatif di disk public -> /storage/...)
    $qrPath = $paymentSetting?->qr_image_path;
    $qrUrl  = $qrPath
        ? (\Illuminate\Support\Str::startsWith($qrPath, ['http://', 'https://', '/']) ? $qrPath : asset('storage/' . $qrPath))
        : null;
    $qrExt      = $qrPath ? (pathinfo(parse_url($qrPath, PHP_URL_PATH) ?: $qrPath, PATHINFO_EXTENSION) ?: 'png') : 'png';
    $qrFileName = 'QR-' . \Illuminate\Support\Str::slug($paymentSetting?->name ?? 'pembayaran') . '-' . $order->order_number . '.' . $qrExt;

    $methodLabel = $paymentSetting?->name ?? strtoupper($payment->payment_method);
    $hasAccount  = filled($paymentSetting?->account_number);
    $hasDetails  = $qrUrl || $hasAccount;
    $totalPlain  = (string) (int) $order->total_amount;

    // ---------- Diskon ----------
    // total_amount = harga akhir yang ditagih (sudah dipotong diskon).
    // Harga normal diambil dari kolom order jika ada (original_amount), jika tidak dari harga paket.
    // Rincian hanya tampil bila harga normal memang lebih besar dari total tagihan.
    $totalAmount  = (float) $order->total_amount;
    $normalPrice  = (float) (data_get($order, 'original_amount') ?? data_get($order, 'package.price') ?? 0);
    $hasDisc      = $normalPrice > $totalAmount && $totalAmount >= 0;
    $discAmount   = $hasDisc ? $normalPrice - $totalAmount : 0;
    $discLabel    = data_get($order, 'generatedWebsite.template.discount_label')
                    ?? data_get($order, 'package.template.discount_label');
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

    {{-- Judul --}}
    <div class="flex items-center gap-3">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-blush-50 text-xl text-blush-600 ring-1 ring-blush-100" aria-hidden="true">⏳</span>
        <div class="min-w-0">
            <h1 class="font-display text-xl font-semibold leading-tight tracking-tight text-ink sm:text-3xl">Selesaikan pembayaran</h1>
            <p class="truncate text-xs text-muted">Pesanan <span class="font-bold text-ink">{{ $order->order_number }}</span></p>
        </div>
    </div>

    @if (session('error'))
        <div role="alert" class="mt-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-medium text-red-800 sm:text-sm">{{ session('error') }}</div>
    @endif

    {{-- Satu kartu: total, tujuan pembayaran, lalu upload bukti --}}
    <div class="mt-4 rounded-3xl bg-white p-4 ring-1 ring-lilac-100 shadow-sm sm:p-6">

        {{-- ===================== TOTAL ===================== --}}
        @if ($hasDisc)
            <dl class="mb-3 space-y-1.5 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-muted">Harga normal</dt>
                    <dd class="text-right text-muted"><del>{{ $rupiahNormal }}</del></dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="flex items-center gap-2 text-muted">
                        Diskon
                        @if (filled($discLabel))
                            <span class="rounded-full bg-blush-600 px-2 py-0.5 text-[11px] font-bold text-white">{{ $discLabel }}</span>
                        @endif
                    </dt>
                    <dd class="text-right font-semibold text-emerald-700">&minus; {{ $rupiahDisc }}</dd>
                </div>
            </dl>
        @endif

        <div class="flex items-center justify-between gap-3 rounded-2xl bg-lilac-50 px-4 py-2.5">
            <div class="min-w-0">
                <span class="block text-[11px] text-muted">Total yang harus dibayar</span>
                <strong class="block font-display text-xl font-semibold leading-tight text-blush-700">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong>
            </div>
            <button type="button" data-copy="{{ $totalPlain }}" data-copy-label="Salin"
                    class="shrink-0 rounded-full bg-white px-3.5 py-2 text-[11px] font-semibold text-ink ring-1 ring-lilac-200 transition hover:bg-lilac-100">Salin</button>
        </div>

        <hr class="my-4 border-lilac-100">

        {{-- ===================== TUJUAN PEMBAYARAN ===================== --}}
        <section aria-labelledby="h-tujuan">
            <h2 id="h-tujuan" class="mb-2.5 font-display text-base font-semibold">Bayar lewat {{ $methodLabel }}</h2>

            @if (! $hasDetails)
                {{-- Tidak ada data tujuan dari admin: jangan tampilkan rekening palsu --}}
                <p class="rounded-2xl bg-blush-50 p-3 text-xs leading-relaxed text-blush-700 ring-1 ring-blush-100">
                    Detail pembayaran untuk metode ini belum tersedia. Silakan hubungi admin sebelum melakukan transfer.
                </p>
            @else
                <div class="flex items-center gap-4">
                    @if ($qrUrl)
                        <div class="grid aspect-square w-[clamp(7.5rem,24dvh,11rem)] shrink-0 place-items-center rounded-2xl bg-white p-2 ring-1 ring-lilac-200">
                            <img src="{{ $qrUrl }}" alt="Kode QR pembayaran {{ $methodLabel }}" class="h-full w-full object-contain">
                        </div>
                    @endif

                    <div class="min-w-0 flex-1 space-y-2.5">
                        @if ($qrUrl)
                            <div class="space-y-2">
                                <p class="text-xs leading-snug text-muted">Scan dengan aplikasi mobile banking atau e-wallet.</p>
                                <a href="{{ $qrUrl }}" download="{{ $qrFileName }}"
                                   class="inline-flex min-h-[38px] items-center justify-center rounded-full bg-lilac-50 px-4 text-xs font-semibold text-ink ring-1 ring-lilac-200 transition hover:bg-lilac-100">Unduh QR</a>
                            </div>
                        @endif

                        @if ($hasAccount)
                            <div class="rounded-2xl bg-lilac-50/60 px-3.5 py-2.5 ring-1 ring-lilac-200">
                                <span class="block text-[11px] text-muted">{{ $qrUrl ? 'Atau transfer ke:' : 'Nomor tujuan:' }}</span>
                                <div class="break-all font-mono text-base font-bold tracking-wide text-ink">{{ $paymentSetting->account_number }}</div>
                                @if (filled($paymentSetting->account_holder))
                                    <span class="block text-xs text-muted">a.n. <strong class="text-ink">{{ $paymentSetting->account_holder }}</strong></span>
                                @endif
                                <button type="button" data-copy="{{ $paymentSetting->account_number }}" data-copy-label="Salin nomor"
                                        class="mt-1 text-[11px] font-semibold text-muted underline underline-offset-2 transition hover:text-ink">Salin nomor</button>
                            </div>
                        @endif
                    </div>
                </div>

                <p class="mt-2.5 text-[11px] text-muted">Bayar sesuai nominal total di atas.</p>
            @endif
        </section>

        <hr class="my-4 border-lilac-100">

        {{-- ===================== UPLOAD BUKTI ===================== --}}
        <form id="proofForm" action="{{ route('gift.payment.confirm', $order->order_number) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf

            <div class="space-y-1.5">
                <label for="payment_proof" class="block font-display text-base font-semibold">Upload bukti pembayaran</label>
                <input id="payment_proof" type="file" name="payment_proof" accept="image/*" required
                       class="w-full rounded-2xl bg-white p-2 text-xs text-muted ring-1 ring-lilac-200 file:mr-3 file:rounded-xl file:border-0 file:bg-blush-50 file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-blush-700 hover:file:bg-blush-100">
                <p class="text-[11px] text-muted">Screenshot atau foto bukti transfer.</p>
                @error('payment_proof')
                    <p class="text-xs font-medium text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div style="padding-bottom:env(safe-area-inset-bottom)">
                <button id="proofSubmit" type="submit"
                        class="flex min-h-[48px] w-full items-center justify-center gap-2 rounded-full bg-ink px-6 text-sm font-semibold text-white shadow-lift transition hover:bg-ink/90 disabled:cursor-not-allowed disabled:opacity-60">
                    Konfirmasi & Kirim Bukti ✨
                </button>
                <a href="{{ route('home') }}" class="mt-1 block w-full py-2 text-center text-xs font-semibold text-muted hover:text-ink">Bayar Nanti (Kembali ke Beranda)</a>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    // Salin nomor / nominal
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var text = btn.getAttribute('data-copy');
            var label = btn.getAttribute('data-copy-label');
            var done = function () {
                btn.textContent = 'Tersalin ✓';
                setTimeout(function () { btn.textContent = label; }, 1800);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done);
            } else {
                var t = document.createElement('textarea');
                t.value = text; t.style.position = 'fixed'; t.style.opacity = '0';
                document.body.appendChild(t); t.select();
                try { document.execCommand('copy'); done(); } catch (e) {}
                document.body.removeChild(t);
            }
        });
    });

    // Cegah kirim ganda saat bukti sedang diunggah
    var form = document.getElementById('proofForm');
    var submit = document.getElementById('proofSubmit');
    form.addEventListener('submit', function () {
        submit.disabled = true;
        submit.textContent = 'Mengirim…';
    });
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) { submit.disabled = false; submit.textContent = 'Konfirmasi & Kirim Bukti ✨'; }
    });
})();
</script>
@endsection