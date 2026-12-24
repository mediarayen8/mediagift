@extends('layouts.customer')

@section('title', 'Kado Digital Berhasil Dibuat | GiftSaaS')

@section('content')
@php
    // Idealnya $order dikirim dari controller. Query ini hanya cadangan jika belum dikirim.
    $order = $order ?? \App\Models\Order::where('generated_website_id', $generatedWebsite->id)->latest()->first();

    $isPendingApproval = $order && $order->status === 'waiting_approval';
    $isExpired         = (string) $generatedWebsite->status === 'expired'
                         || ($generatedWebsite->expired_at && $generatedWebsite->expired_at->isPast());
    $isActive          = ! $isExpired && in_array((string) $generatedWebsite->status, ['published', 'active', '1'], true);
    $giftUrl           = route('gift.show', $generatedWebsite->slug);
    $qrFileName        = 'Barcode-Love-Kado-' . $generatedWebsite->slug . '.png';
@endphp

<div class="mx-auto w-full max-w-xl px-4 pb-6 pt-4 sm:px-6 sm:pt-8">

    {{-- Langkah: sudah sampai di langkah akhir --}}
    <ol class="mb-4 flex items-center gap-2 text-[11px] font-semibold" aria-label="Langkah pembuatan kado">
        <li class="flex items-center gap-1.5 text-muted">
            <span class="grid h-5 w-5 place-items-center rounded-full bg-mint-100 text-emerald-900" aria-hidden="true">✓</span> Isi cerita
        </li>
        <li class="h-px flex-1 bg-lilac-200" aria-hidden="true"></li>
        <li class="flex items-center gap-1.5 text-muted">
            <span class="grid h-5 w-5 place-items-center rounded-full bg-mint-100 text-emerald-900" aria-hidden="true">✓</span> Bayar
        </li>
        <li class="h-px flex-1 bg-lilac-200" aria-hidden="true"></li>
        <li class="flex items-center gap-1.5 text-ink" aria-current="step">
            <span class="grid h-5 w-5 place-items-center rounded-full bg-ink text-white" aria-hidden="true">3</span> Bagikan
        </li>
    </ol>

    {{-- Judul --}}
    <div class="flex items-center gap-3">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-blush-50 text-xl text-blush-600 ring-1 ring-blush-100" aria-hidden="true">🎁</span>
        <div class="min-w-0">
            <h1 class="font-display text-xl font-semibold leading-tight tracking-tight text-ink sm:text-3xl">Yeay, kado berhasil dibuat!</h1>
            <p class="text-xs text-muted">Terima kasih sudah mempercayakan momen spesialmu pada kami.</p>
        </div>
    </div>

    {{-- Kartu Utama --}}
    <div class="mt-4 space-y-4 rounded-3xl bg-white p-4 ring-1 ring-lilac-100 shadow-sm sm:p-6">

        {{-- Status --}}
        @if ($isPendingApproval)
            <div role="status" class="flex items-start gap-3 rounded-2xl bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800 ring-1 ring-amber-200">
                <span class="text-base" aria-hidden="true">⏳</span>
                <p class="leading-relaxed"><strong class="font-bold">Menunggu verifikasi admin.</strong> Bukti pembayaran sudah kami terima. Kado dan QR akan <strong>aktif otomatis</strong> setelah disetujui (maksimal 1x24 jam).</p>
            </div>
        @elseif ($isExpired)
            <div role="status" class="flex items-start gap-3 rounded-2xl bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800 ring-1 ring-rose-200">
                <span class="text-base" aria-hidden="true">⌛</span>
                <p class="leading-relaxed"><strong class="font-bold">Masa aktif kado sudah berakhir.</strong> Hubungi admin untuk memperpanjang agar kado bisa dibuka lagi.</p>
            </div>
        @elseif ($isActive)
            <div role="status" class="flex items-start gap-3 rounded-2xl bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-800 ring-1 ring-emerald-200">
                <span class="text-base" aria-hidden="true">✨</span>
                <p class="leading-relaxed"><strong class="font-bold">Pembayaran terverifikasi.</strong> Kado digitalmu sudah aktif dan siap dibagikan ke orang tersayang.</p>
            </div>
        @else
            <div role="status" class="flex items-start gap-3 rounded-2xl bg-lilac-50 px-3.5 py-2.5 text-xs text-ink ring-1 ring-lilac-200">
                <span class="text-base" aria-hidden="true">ℹ️</span>
                <p class="leading-relaxed"><strong class="font-bold">Kado belum aktif.</strong> Jika kamu sudah membayar dan statusnya tak berubah, hubungi admin dengan menyebut nomor pesananmu.</p>
            </div>
        @endif

        {{-- Tautan --}}
        <div>
            <label for="giftLink" class="mb-1.5 block font-display text-base font-semibold">Tautan kado digital</label>
            <div class="flex items-center gap-2">
                <input type="text" id="giftLink" readonly value="{{ $giftUrl }}"
                       class="min-w-0 flex-1 rounded-xl border border-lilac-200 bg-lilac-50/60 px-3 py-2.5 text-xs text-ink focus:outline-none focus:ring-2 focus:ring-blush-600">
                <button type="button" id="copyBtn"
                        class="min-h-[40px] shrink-0 rounded-xl bg-ink px-4 text-xs font-semibold text-white transition hover:bg-ink/90">Salin</button>
                <button type="button" id="shareBtn" hidden
                        class="min-h-[40px] shrink-0 rounded-xl bg-white px-4 text-xs font-semibold text-ink ring-1 ring-lilac-200 transition hover:bg-lilac-50">Bagikan</button>
            </div>
        </div>

        <hr class="border-lilac-100">

        {{-- Kartu QR: QR di dalam bingkai berbentuk hati --}}
        <section aria-labelledby="h-qr">
            <div class="mb-2.5 flex items-center justify-between gap-3">
                <h2 id="h-qr" class="font-display text-base font-semibold">Kartu barcode love 💖</h2>
                <button type="button" id="downloadBtn"
                        class="min-h-[36px] shrink-0 rounded-full bg-white px-4 text-xs font-semibold text-ink ring-1 ring-lilac-200 transition hover:bg-lilac-50 disabled:cursor-wait disabled:opacity-60">Unduh PNG</button>
            </div>

            {{-- Area Kartu QR --}}
            <div id="romanticQrCard" class="relative mx-auto max-w-[20rem] overflow-hidden rounded-3xl bg-gradient-to-b from-rose-100 via-pink-50 to-rose-50 p-4 text-center ring-1 ring-pink-200">
                <div class="absolute -left-3 -top-3 text-2xl opacity-40" aria-hidden="true">💕</div>
                <div class="absolute -right-3 -top-3 text-2xl opacity-40" aria-hidden="true">💖</div>
                <div class="absolute -bottom-3 -left-3 text-2xl opacity-40" aria-hidden="true">💗</div>
                <div class="absolute -bottom-3 -right-3 text-2xl opacity-40" aria-hidden="true">💝</div>

                <p class="font-display text-base font-semibold text-blush-700">A Special Gift For You</p>
                <p class="mb-3 text-[10px] text-muted">Scan QR ini untuk membuka pesan manismu ✨</p>

                <div class="relative inline-block rounded-2xl bg-white p-2.5 ring-1 ring-pink-200 shadow-soft">
                    <div id="qrcode" class="flex min-h-[200px] w-[256px] items-center justify-center text-[10px] text-muted">Membuat QR…</div>
                </div>

                <p class="mt-2.5 text-[10px] font-semibold tracking-widest text-blush-500">SCAN WITH LOVE</p>
            </div>
            <p id="qrMsg" role="status" class="mt-2 hidden text-center text-xs font-medium text-red-700"></p>
        </section>

        {{-- Aksi Bawah --}}
        <div class="grid grid-cols-2 gap-2" style="padding-bottom:env(safe-area-inset-bottom)">
            @if ($isActive)
                <a href="{{ $giftUrl }}" target="_blank" rel="noopener"
                   class="flex min-h-[48px] items-center justify-center rounded-full bg-ink px-4 text-sm font-semibold text-white shadow-lift transition hover:bg-ink/90">Lihat kado 🚀</a>
            @else
                <span role="link" aria-disabled="true"
                      class="flex min-h-[48px] cursor-not-allowed items-center justify-center rounded-full bg-lilac-100 px-4 text-sm font-semibold text-muted">{{ $isExpired ? 'Sudah berakhir' : 'Belum aktif' }}</span>
            @endif

            <a href="{{ route('home') }}"
               class="flex min-h-[48px] items-center justify-center rounded-full border border-lilac-200 bg-white px-4 text-sm font-semibold text-ink transition hover:bg-lilac-50">Ke beranda</a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

<script>
(function () {
    var giftUrl  = @json($giftUrl);
    var fileName = @json($qrFileName);
    var el = function (id) { return document.getElementById(id); };

    var COLOR = '#C2325E'; // warna inline agar tidak berubah menjadi hitam saat di-canvas-kan

    // Pengacak deterministik (hasil sama setiap kali halaman dibuka untuk tautan yang sama)
    function prng(str) {
        var h = 1779033703 ^ str.length, i;
        for (i = 0; i < str.length; i++) { h = Math.imul(h ^ str.charCodeAt(i), 3432918353); h = (h << 13) | (h >>> 19); }
        var a = h >>> 0;
        return function () {
            a |= 0; a = (a + 0x6D2B79F5) | 0;
            var t = Math.imul(a ^ (a >>> 15), 1 | a);
            t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
            return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
        };
    }

    // QR asli = kotak yang diputar 45° (bagian bawah hati). Dua "cuping" atas = hiasan pola QR.
    function heartQr(q, seed) {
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
        var x0 = Math.floor(minX), x1 = Math.ceil(-minX), y0 = Math.floor(minY), y1 = 0, gx, gy, cx, cy;
        for (gy = y0; gy < y1; gy++) {
            for (gx = x0; gx < x1; gx++) {
                cx = gx + 0.5; cy = gy + 0.5;
                var inA = Math.hypot(cx - ax, cy - cy0) <= r + 0.7;
                var inB = Math.hypot(cx - bx, cy - cy0) <= r + 0.7;
                if (!inA && !inB) continue;
                if (Math.abs(cx) + Math.abs(cy) <= h + 1.5) continue;
                if (rand() < 0.5) dec += 'M' + gx + ' ' + gy + 'h1v1h-1z';
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="' + minX + ' ' + minY + ' ' + w + ' ' + ht + '" shape-rendering="geometricPrecision" style="display:block;width:100%;height:auto" role="img" aria-label="QR code berbentuk hati untuk tautan kado">' +
            '<defs><clipPath id="qrHeartClip"><circle cx="' + ax + '" cy="' + cy0 + '" r="' + r + '"/><circle cx="' + bx + '" cy="' + cy0 + '" r="' + r + '"/></clipPath></defs>' +
            '<rect x="' + minX + '" y="' + minY + '" width="' + w + '" height="' + ht + '" fill="#ffffff"/>' +
            '<g clip-path="url(#qrHeartClip)"><path d="' + dec + '" fill="' + COLOR + '"/></g>' +
            // putar 225° supaya sudut tanpa kotak finder berada di atas (tengah cekungan hati)
            '<g transform="rotate(225) translate(' + (-n / 2) + ' ' + (-n / 2) + ')"><path d="' + d + '" fill="' + COLOR + '"/></g>' +
            '</svg>';
    }

    document.addEventListener('DOMContentLoaded', function () {
        var box = el('qrcode');
        try {
            var q = window.qrcode(0, 'M');
            q.addData(giftUrl);
            q.make();
            box.innerHTML = heartQr(q, giftUrl);
        } catch (e) {
            box.textContent = 'QR gagal dimuat.';
            el('downloadBtn').disabled = true;
        }
    });

    // Salin Tautan
    function flash(btn, text, ms) {
        var old = btn.dataset.label || (btn.dataset.label = btn.textContent);
        btn.textContent = text;
        setTimeout(function () { btn.textContent = old; }, ms || 1800);
    }

    el('copyBtn').addEventListener('click', function () {
        var btn = this, input = el('giftLink');
        var done = function () { flash(btn, 'Tersalin ✓'); };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(giftUrl).then(done);
        } else {
            input.select(); input.setSelectionRange(0, 99999);
            try { document.execCommand('copy'); done(); } catch (e) {}
        }
    });

    if (navigator.share) {
        var share = el('shareBtn');
        share.hidden = false;
        share.addEventListener('click', function () {
            navigator.share({ title: document.title, text: 'Ada kado digital spesial untukmu 💝', url: giftUrl }).catch(function () {});
        });
    }

    // Unduh Kartu sebagai PNG dengan html2canvas
    el('downloadBtn').addEventListener('click', function () {
        var btn = this, msg = el('qrMsg');
        msg.classList.add('hidden');

        if (typeof html2canvas === 'undefined') {
            msg.textContent = 'Fitur unduh belum siap. Periksa koneksi internet.';
            msg.classList.remove('hidden');
            return;
        }

        var old = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Menyiapkan…';

        // Konfigurasi html2canvas dengan logging mati dan penggunaan CORS
        html2canvas(el('romanticQrCard'), {
            scale: 3,
            backgroundColor: null,
            useCORS: true,
            logging: false
        })
        .then(function (canvas) {
            var a = document.createElement('a');
            a.download = fileName;
            a.href = canvas.toDataURL('image/png');
            a.click();
        })
        .catch(function () {
            msg.textContent = 'Gagal membuat gambar. Coba beberapa saat lagi.';
            msg.classList.remove('hidden');
        })
        .then(function () {
            btn.disabled = false;
            btn.textContent = old;
        });
    });
})();
</script>
@endpush