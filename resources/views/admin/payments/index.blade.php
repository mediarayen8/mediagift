@extends('layouts.admin')

@section('title', 'Verifikasi Pembayaran')
@section('header_title', 'Verifikasi Pembayaran')

@push('styles')
<style>
    @keyframes sheet-up { from { transform: translateY(100%); } to { transform: none; } }

    /* HP: kartu disembunyikan total, hanya tampil sebagai lembar saat baris diketuk.
       PC (md ke atas): kartu tampil biasa dalam grid.
       !important dipakai agar tidak kalah dari utility Tailwind "flex" pada <article>. */
    @media (max-width: 767px) {
        article.pay-card:not(.is-open) { display: none !important; }
        article.pay-card.is-open {
            display: flex !important; position: fixed; left: 0; right: 0; bottom: 0; z-index: 75;
            max-height: 92vh; max-height: 92dvh; overflow-y: auto; overscroll-behavior: contain;
            border: 0; border-radius: 1.5rem 1.5rem 0 0;
            box-shadow: 0 -20px 50px -12px rgba(15, 23, 42, .35);
            animation: sheet-up .24s cubic-bezier(.2, .9, .3, 1);
        }
    }
    @media (prefers-reduced-motion: reduce) { .pay-card.is-open { animation: none; } }
</style>
@endpush

@section('content')
@php
    $rp    = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $local = fn ($v) => \Carbon\Carbon::parse($v, $dbTz)->setTimezone($tz)->locale('id');
    $methodLabel = ['qris' => 'QRIS', 'bca' => 'BCA', 'mandiri' => 'Mandiri', 'dana' => 'DANA / GoPay'];
    $isImage = fn ($path) => preg_match('/\.(png|jpe?g|webp|gif)$/i', (string) $path);
    $proofUrl = fn ($path) => preg_match('#^https?://#', (string) $path) ? $path : asset('storage/' . $path);

    $tabs = [
        'review'   => ['Perlu Dicek', $counts['review']],
        'approved' => ['Disetujui',   $counts['approved']],
        'other'    => ['Lainnya',     $counts['other']],
    ];
    $oldestHours = $queue->oldest ? $local($queue->oldest)->diffInHours(now($tz)) : null;
@endphp

{{-- Ringkasan antrean --}}
<div class="grid grid-cols-3 gap-2 sm:gap-3 md:gap-4 mb-4 md:mb-5">
    <div class="bg-white rounded-2xl border {{ $counts['review'] > 0 ? 'border-amber-200' : 'border-slate-100' }} shadow-sm p-3 sm:p-4">
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Antrean</span>
        <strong class="text-base sm:text-lg text-slate-800">{{ $counts['review'] }}</strong>
        <span class="text-[10px] text-slate-400 block">menunggu dicek</span>
    </div>
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-3 sm:p-4 min-w-0">
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block truncate">Nilai Antrean</span>
        <strong class="text-sm sm:text-lg text-slate-800 block truncate">{{ $rp($queue->amount) }}</strong>
    </div>
    <div class="bg-white rounded-2xl border {{ $oldestHours !== null && $oldestHours >= 24 ? 'border-rose-200' : 'border-slate-100' }} shadow-sm p-3 sm:p-4 min-w-0">
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block truncate">Terlama</span>
        <strong class="text-sm sm:text-lg block truncate {{ $oldestHours !== null && $oldestHours >= 24 ? 'text-rose-600' : 'text-slate-800' }}">
            {{ $queue->oldest ? $local($queue->oldest)->diffForHumans(null, true) : '-' }}
        </strong>
    </div>
</div>

{{-- Tab --}}
<div class="-mx-4 sm:mx-0 px-4 sm:px-0 flex gap-2 overflow-x-auto pb-2 mb-3" role="tablist" aria-label="Kategori pembayaran">
    @foreach($tabs as $key => [$label, $total])
        @php $active = $tab === $key; @endphp
        <a href="{{ route('admin.payments.index', ['tab' => $key]) }}" role="tab" aria-selected="{{ $active ? 'true' : 'false' }}"
           class="shrink-0 inline-flex min-h-[40px] items-center gap-2 px-4 rounded-2xl text-xs font-semibold transition
                  {{ $active ? 'bg-blush-600 text-white shadow-md shadow-blush-200' : 'bg-white text-slate-600 border border-slate-100 hover:bg-slate-50' }}">
            {{ $label }}
            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full {{ $active ? 'bg-white/90 text-blush-600' : ($key === 'review' && $total > 0 ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-500') }}">{{ $total }}</span>
        </a>
    @endforeach
</div>

{{-- Cari cepat (pada halaman yang sedang tampil) --}}
@if($orders->count() > 0)
    <div class="mb-4">
        <label for="paySearch" class="sr-only">Cari nama pelanggan, email, atau nomor invoice</label>
        <div class="relative">
            <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-slate-400" aria-hidden="true">🔎</span>
            <input id="paySearch" type="search" autocomplete="off" placeholder="Cari nama, email, atau invoice"
                   class="w-full min-h-[48px] rounded-2xl border-0 bg-white pl-11 pr-4 text-sm text-slate-700 shadow-sm ring-1 ring-slate-100 placeholder:text-slate-400 focus:ring-2 focus:ring-blush-500">
        </div>
        <p id="payInfo" class="mt-1.5 px-1 text-[11px] text-slate-400" aria-live="polite"></p>
    </div>
@endif

{{-- Daftar: HP = baris ringkas + lembar periksa; PC = kartu --}}
<div class="grid gap-2.5 md:grid-cols-2 md:gap-3 xl:grid-cols-3 2xl:grid-cols-4">
    @forelse($orders as $o)
        @php
            $account   = $accounts[$o->payment_method] ?? null;
            $waiting   = $o->status === 'waiting_approval';
            $waitHours = $local($o->updated_at)->diffInHours(now($tz));
            $urgent    = $waiting && $waitHours >= 24;
            $canAct    = $waiting && Route::has('admin.order.approve') && Route::has('admin.order.reject');
            $search    = \Illuminate\Support\Str::lower(trim(($o->customer ?? '') . ' ' . ($o->customer_email ?? '') . ' ' . $o->order_number . ' ' . ($o->template ?? '')));
            $initial   = mb_strtoupper(mb_substr(trim((string) $o->customer) ?: '?', 0, 1));
            $chip = ! $waiting ? null : ($waitHours >= 24 ? 'bg-rose-100 text-rose-700' : ($waitHours >= 6 ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-500'));

            // Diskon: total_amount = nominal yang HARUS dibayar customer (sudah dipotong diskon).
            // Harga normal dari kolom original_amount, atau package_price jika query controller menyediakannya.
            $totalAmt  = (float) $o->total_amount;
            $normalAmt = (float) (data_get($o, 'original_amount') ?? data_get($o, 'package_price') ?? 0);
            $hasDisc   = $normalAmt > $totalAmt && $totalAmt >= 0;
            $discAmt   = $hasDisc ? $normalAmt - $totalAmt : 0;
            $discLabel = data_get($o, 'discount_label');
        @endphp

        {{-- ===== Baris ringkas (hanya HP) ===== --}}
        <button type="button"
                class="pay-row md:hidden flex w-full items-center gap-3 rounded-2xl bg-white p-3.5 text-left shadow-sm ring-1 transition active:scale-[.99] active:bg-slate-50 {{ $urgent ? 'ring-rose-200' : 'ring-slate-100' }}"
                data-search="{{ $search }}" aria-haspopup="dialog"
                aria-label="Periksa pembayaran {{ $o->order_number }} dari {{ $o->customer }}">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-gradient-to-tr from-blush-500 to-lilac-200 text-sm font-extrabold text-white" aria-hidden="true">{{ $initial }}</span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-[13px] font-extrabold text-slate-800">{{ $o->customer }}</span>
                <span class="block truncate text-[11px] text-slate-500">{{ $o->template }}</span>
                <span class="block truncate font-mono text-[10px] text-slate-400">{{ $o->order_number }}</span>
            </span>
            <span class="shrink-0 text-right">
                <span class="block text-[13px] font-extrabold text-slate-800">{{ $rp($o->total_amount) }}</span>
                @if($waiting)
                    <span class="mt-1 inline-block rounded-full px-2 py-0.5 text-[10px] font-bold {{ $chip }}">{{ $local($o->updated_at)->diffForHumans(null, true) }}</span>
                @else
                    <span class="mt-1 block">@include('admin.orders._status-badge', ['status' => $o->status])</span>
                @endif
            </span>
            <span class="shrink-0 text-lg text-slate-300" aria-hidden="true">›</span>
        </button>

        {{-- ===== Kartu verifikasi (PC) / lembar dari bawah (HP) ===== --}}
        <article class="pay-card bg-white rounded-3xl border {{ $urgent ? 'border-rose-200' : 'border-slate-100' }} shadow-sm md:overflow-hidden flex flex-col"
                 data-search="{{ $search }}" aria-label="Pembayaran {{ $o->order_number }}">

            {{-- Bilah lembar (hanya HP): pegangan, navigasi antar pesanan, tutup --}}
            <div class="md:hidden sticky top-0 z-10 border-b border-slate-100 bg-white/95 backdrop-blur">
                <div class="mx-auto mt-2 h-1.5 w-10 rounded-full bg-slate-200" aria-hidden="true"></div>
                <div class="flex items-center justify-between px-3 py-2">
                    <div class="flex items-center gap-1">
                        <button type="button" data-nav="-1" aria-label="Pesanan sebelumnya"
                                class="grid h-10 w-10 place-items-center rounded-full text-lg text-slate-600 transition hover:bg-slate-100 disabled:opacity-30">‹</button>
                        <span data-pos class="min-w-[3.5rem] text-center text-xs font-bold text-slate-500" aria-live="polite"></span>
                        <button type="button" data-nav="1" aria-label="Pesanan berikutnya"
                                class="grid h-10 w-10 place-items-center rounded-full text-lg text-slate-600 transition hover:bg-slate-100 disabled:opacity-30">›</button>
                    </div>
                    <button type="button" data-close aria-label="Tutup"
                            class="grid h-10 w-10 place-items-center rounded-full bg-slate-100 text-sm text-slate-500 transition hover:bg-slate-200">✕</button>
                </div>
            </div>

            {{-- Kepala --}}
            <div class="px-5 pt-5 pb-3 md:px-4 md:pt-4 md:pb-2 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <a href="{{ route('admin.orders.show', $o->id) }}" class="text-sm font-extrabold text-slate-800 hover:text-blush-600 block truncate">{{ $o->customer }}</a>
                    <span class="text-[11px] text-slate-400 block truncate">{{ $o->customer_email }}</span>
                    <span class="text-[10px] text-slate-400">{{ $o->order_number }}</span>
                </div>
                <div class="text-right shrink-0">
                    <strong class="text-base text-slate-800 block">{{ $rp($o->total_amount) }}</strong>
                    @include('admin.orders._status-badge', ['status' => $o->status])
                </div>
            </div>

            {{-- Bukti bayar --}}
            <div class="px-5 md:px-4">
                @if($o->payment_proof && $isImage($o->payment_proof))
                    <button type="button" data-proof="{{ $proofUrl($o->payment_proof) }}"
                            class="proof-open block w-full rounded-2xl bg-slate-50 border border-slate-100 overflow-hidden cursor-zoom-in focus:outline-none focus:ring-2 focus:ring-blush-200"
                            aria-label="Perbesar bukti pembayaran {{ $o->order_number }}">
                        <img src="{{ $proofUrl($o->payment_proof) }}" alt="Bukti pembayaran {{ $o->order_number }}" loading="lazy"
                             class="w-full max-h-72 md:max-h-40 object-contain">
                        <span class="block border-t border-slate-100 bg-white py-1.5 text-center text-[10px] font-semibold text-slate-400">Ketuk untuk memperbesar</span>
                    </button>
                @elseif($o->payment_proof)
                    <a href="{{ $proofUrl($o->payment_proof) }}" target="_blank" rel="noopener"
                       class="block text-center text-xs font-bold text-blush-600 bg-blush-50 hover:bg-blush-100 rounded-2xl py-8 md:py-5 transition">📎 Buka berkas bukti →</a>
                @else
                    <div class="text-center text-xs text-amber-700 bg-amber-50 rounded-2xl py-8 md:py-5">
                        <span class="text-xl block mb-1">🖼️</span>Belum ada gambar bukti pembayaran
                    </div>
                @endif
            </div>

            {{-- Detail untuk dicocokkan --}}
            <dl class="px-5 py-4 md:px-4 md:py-2 text-xs divide-y divide-slate-50">
                {{-- Rincian diskon: admin perlu tahu mengapa nominal lebih kecil dari harga paket --}}
                @if($hasDisc)
                    <div class="flex justify-between gap-3 py-2 md:py-1.5"><dt class="text-slate-500">Harga normal</dt><dd class="text-slate-400"><del>{{ $rp($normalAmt) }}</del></dd></div>
                    <div class="flex items-center justify-between gap-3 py-2 md:py-1.5">
                        <dt class="flex items-center gap-1.5 text-slate-500">
                            Diskon
                            @if(filled($discLabel))
                                <span class="rounded-full bg-blush-600 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $discLabel }}</span>
                            @endif
                        </dt>
                        <dd class="font-semibold text-emerald-600">&minus; {{ $rp($discAmt) }}</dd>
                    </div>
                @endif
                {{-- Di HP nominal sudah tampil besar di kepala lembar, jadi baris ini hanya untuk PC --}}
                <div class="flex justify-between gap-3 py-2 md:py-1.5 max-md:hidden"><dt class="text-slate-500">Nominal harus</dt><dd class="font-extrabold text-slate-800">{{ $rp($o->total_amount) }}</dd></div>
                <div class="flex justify-between gap-3 py-2 md:py-1.5"><dt class="text-slate-500">Metode</dt><dd class="font-semibold text-slate-800">{{ $methodLabel[$o->payment_method] ?? ($o->payment_method ?: '-') }}</dd></div>
                @if($account)
                    <div class="flex justify-between gap-3 py-2 md:py-1.5">
                        <dt class="text-slate-500">Tujuan</dt>
                        <dd class="text-right text-slate-800"><strong>{{ $account->account_number }}</strong><span class="block text-[10px] text-slate-400">{{ $account->account_holder }}</span></dd>
                    </div>
                @endif
                <div class="flex justify-between gap-3 py-2 md:py-1.5"><dt class="text-slate-500">Pesanan</dt><dd class="text-slate-800 text-right">{{ $o->template }}<span class="block text-[10px] text-slate-400">{{ $o->package ?? '-' }}</span></dd></div>
                <div class="flex justify-between gap-3 py-2 md:py-1.5">
                    <dt class="text-slate-500">{{ $waiting ? 'Menunggu sejak' : 'Diperbarui' }}</dt>
                    <dd class="text-right {{ $urgent ? 'text-rose-600 font-bold' : 'text-slate-800' }}">
                        {{ $local($o->updated_at)->translatedFormat('d M Y, H:i') }}
                        <span class="block text-[10px] font-normal text-slate-400">{{ $local($o->updated_at)->diffForHumans() }}</span>
                    </dd>
                </div>
            </dl>

            {{-- Tindakan: di HP menempel di dasar lembar agar selalu terjangkau ibu jari --}}
            <div class="mt-auto px-5 pb-5 md:px-4 max-md:sticky max-md:bottom-0 max-md:border-t max-md:border-slate-100 max-md:bg-white/95 max-md:pt-3 max-md:backdrop-blur"
                 style="padding-bottom: max(1.25rem, env(safe-area-inset-bottom, 0px))">
                @if($canAct)
                    <p class="text-[10px] text-slate-400 mb-2">Cocokkan nominal, tujuan transfer, dan waktu pada bukti sebelum menyetujui.</p>
                    <div class="grid grid-cols-2 gap-2">
                        <form method="POST" action="{{ route('admin.order.approve', $o->id) }}" data-confirm="Ketuk lagi untuk setujui">
                            @csrf
                            <button type="submit" class="w-full min-h-[48px] md:min-h-[40px] text-xs font-bold text-white bg-emerald-500 hover:bg-emerald-600 rounded-xl transition">✓ Setujui</button>
                        </form>
                        <form method="POST" action="{{ route('admin.order.reject', $o->id) }}" data-confirm="Ketuk lagi untuk tolak">
                            @csrf
                            <button type="submit" class="w-full min-h-[48px] md:min-h-[40px] text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-xl transition">✕ Tolak</button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('admin.orders.show', $o->id) }}" class="flex min-h-[48px] md:min-h-[40px] items-center justify-center text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">Lihat detail pesanan</a>
                @endif
            </div>
        </article>
    @empty
        <div class="col-span-full bg-white rounded-3xl border border-slate-100 shadow-sm px-6 py-16 text-center">
            <span class="text-4xl block mb-3">{{ $tab === 'review' ? '🎉' : '🧾' }}</span>
            <p class="text-sm font-bold text-slate-600">{{ $tab === 'review' ? 'Antrean kosong' : 'Belum ada data' }}</p>
            <p class="text-xs text-slate-400 mt-1">{{ $tab === 'review' ? 'Semua pembayaran sudah diperiksa. Kerja bagus!' : 'Belum ada pesanan pada kategori ini.' }}</p>
        </div>
    @endforelse
</div>

<div id="payNone" hidden class="mt-2 rounded-3xl border border-slate-100 bg-white px-6 py-12 text-center shadow-sm">
    <span class="block text-3xl mb-2">🔍</span>
    <p class="text-sm font-bold text-slate-600">Tidak ada yang cocok</p>
    <p class="mt-1 text-xs text-slate-400">Pencarian hanya mencakup pesanan di halaman ini. Coba kata lain atau pindah halaman.</p>
</div>

@if($orders->hasPages())
    <div class="mt-5">{{ $orders->links() }}</div>
@endif

{{-- Latar gelap di belakang lembar (HP) --}}
<div id="sheetBackdrop" class="hidden md:hidden fixed inset-0 z-[74] bg-slate-900/50 backdrop-blur-[1px]"></div>

{{-- Lightbox bukti bayar --}}
<div id="proofModal" class="hidden fixed inset-0 z-[90] bg-slate-900/80 backdrop-blur-sm items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Bukti pembayaran">
    <button type="button" id="proofClose" class="absolute top-4 right-4 w-11 h-11 rounded-full bg-white/90 hover:bg-white text-slate-700 text-lg" aria-label="Tutup" style="top: max(1rem, env(safe-area-inset-top, 0px))">✕</button>
    <img id="proofImg" src="" alt="Bukti pembayaran diperbesar" class="max-w-full max-h-full rounded-2xl shadow-2xl object-contain">
</div>
@endsection

@push('scripts')
<script>
(function () {
    var cards = [].slice.call(document.querySelectorAll('.pay-card'));
    var rows = [].slice.call(document.querySelectorAll('.pay-row'));
    var backdrop = document.getElementById('sheetBackdrop');
    var current = -1, pushed = false;

    /* ---------- Lembar periksa (HP) ---------- */
    function visible() {
        var out = [];
        rows.forEach(function (r, i) { if (r.style.display !== 'none') out.push(i); });
        return out;
    }
    function updatePos() {
        if (current < 0) return;
        var vis = visible(), pos = vis.indexOf(current), card = cards[current];
        var label = card.querySelector('[data-pos]');
        var prev = card.querySelector('[data-nav="-1"]'), next = card.querySelector('[data-nav="1"]');
        if (label) label.textContent = (pos + 1) + ' / ' + vis.length;
        if (prev) prev.disabled = pos <= 0;
        if (next) next.disabled = pos >= vis.length - 1;
    }
    function show(i) {
        if (current > -1) cards[current].classList.remove('is-open');
        current = i;
        cards[i].classList.add('is-open');
        cards[i].scrollTop = 0;
        backdrop.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        updatePos();
    }
    function hide() {
        if (current > -1) cards[current].classList.remove('is-open');
        current = -1;
        backdrop.classList.add('hidden');
        document.body.style.overflow = '';
    }
    function openSheet(i) {
        show(i);
        if (!pushed) { history.pushState({ sheet: 1 }, ''); pushed = true; }
    }
    function closeSheet() {
        if (pushed) { pushed = false; history.back(); } else { hide(); }
    }
    function go(delta) {
        var vis = visible(), pos = vis.indexOf(current), target = vis[pos + delta];
        if (target !== undefined) show(target);
    }

    rows.forEach(function (r, i) { r.addEventListener('click', function () { openSheet(i); }); });
    cards.forEach(function (c) {
        var x = c.querySelector('[data-close]');
        if (x) x.addEventListener('click', closeSheet);
        c.querySelectorAll('[data-nav]').forEach(function (b) {
            b.addEventListener('click', function () { go(parseInt(b.dataset.nav, 10)); });
        });
    });
    backdrop.addEventListener('click', closeSheet);
    // Tombol kembali di HP menutup lembar, bukan meninggalkan halaman
    window.addEventListener('popstate', function () { if (current > -1) { pushed = false; hide(); } });

    var mq = window.matchMedia('(min-width: 768px)');
    var onResize = function (e) { if (e.matches) { pushed = false; hide(); } };
    if (mq.addEventListener) mq.addEventListener('change', onResize); else mq.addListener(onResize);

    /* ---------- Cari cepat ---------- */
    var q = document.getElementById('paySearch'), none = document.getElementById('payNone'), info = document.getElementById('payInfo');
    function filter() {
        var v = q.value.trim().toLowerCase(), shown = 0;
        rows.forEach(function (r, i) {
            var ok = !v || (r.dataset.search || '').indexOf(v) > -1;
            r.style.display = ok ? '' : 'none';
            cards[i].style.display = ok ? '' : 'none';
            if (ok) shown++;
        });
        none.hidden = shown > 0 || !rows.length;
        info.textContent = v ? shown + ' dari ' + rows.length + ' pesanan ditemukan' : '';
    }
    if (q) q.addEventListener('input', filter);

    /* ---------- Setujui/Tolak: ketuk dua kali agar tidak salah pencet, tanpa dialog bawaan ---------- */
    var forms = [].slice.call(document.querySelectorAll('form[data-confirm]'));
    function disarm(f) {
        var b = f.querySelector('button[type=submit]');
        if (!f._armed) return;
        f._armed = false; clearTimeout(f._t);
        b.textContent = f._label;
        b.classList.remove('ring-4', 'ring-amber-300', 'animate-pulse');
    }
    forms.forEach(function (f) {
        var b = f.querySelector('button[type=submit]');
        f.addEventListener('submit', function (e) {
            if (!f._armed) {
                e.preventDefault();
                forms.forEach(function (o) { if (o !== f) disarm(o); });
                f._armed = true; f._label = b.textContent;
                b.textContent = f.dataset.confirm;
                b.classList.add('ring-4', 'ring-amber-300', 'animate-pulse');
                f._t = setTimeout(function () { disarm(f); }, 4000);
                return;
            }
            // Ketukan kedua: kirim, dan kunci semua tombol agar tidak terkirim ganda
            clearTimeout(f._t);
            forms.forEach(function (o) {
                var ob = o.querySelector('button[type=submit]');
                ob.disabled = true;
                if (o === f) { ob.textContent = 'Memproses…'; ob.classList.remove('animate-pulse'); }
            });
        });
    });

    /* ---------- Lightbox bukti ---------- */
    var modal = document.getElementById('proofModal'), img = document.getElementById('proofImg');
    function openProof(src) {
        img.src = src; modal.classList.remove('hidden'); modal.classList.add('flex');
    }
    function closeProof() {
        modal.classList.add('hidden'); modal.classList.remove('flex'); img.src = '';
    }
    document.querySelectorAll('.proof-open').forEach(function (btn) {
        btn.addEventListener('click', function () { openProof(btn.dataset.proof); });
    });
    modal.addEventListener('click', function (e) { if (e.target !== img) closeProof(); });
    document.getElementById('proofClose').addEventListener('click', closeProof);

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (!modal.classList.contains('hidden')) closeProof();
        else if (current > -1) closeSheet();
    });
})();
</script>
@endpush