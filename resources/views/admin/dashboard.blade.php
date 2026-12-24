@extends('layouts.admin')

@section('title', 'Dashboard')
@section('header_title', 'Dashboard Utama')

@section('content')
@php
    $rp   = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $short = fn ($v) => $v >= 1000000 ? rtrim(rtrim(number_format($v / 1000000, 1, ',', '.'), '0'), ',') . ' jt'
                      : ($v >= 1000 ? round($v / 1000) . ' rb' : (string) round($v));
    $local = fn ($v) => \Carbon\Carbon::parse($v, $dbTz)->setTimezone($tz)->locale('id');

    $methodLabel = ['qris' => 'QRIS', 'bca' => 'BCA', 'mandiri' => 'Mandiri', 'dana' => 'DANA / GoPay'];
    $statusBadge = [
        'paid'    => ['Lunas',    'bg-emerald-50 text-emerald-700 ring-emerald-200', '✓'],
        'waiting_approval' => ['Perlu Dicek', 'bg-amber-50 text-amber-700 ring-amber-200', '🔎'],
        'pending' => ['Belum Bayar', 'bg-slate-50 text-slate-600 ring-slate-200', '⏳'],
    ];
    $siteStatusLabel = [
        'published' => ['Terbit',       'bg-emerald-500'],
        'draft'     => ['Draft',        'bg-slate-300'],
        'suspended' => ['Ditangguhkan', 'bg-rose-500'],
        'expired'   => ['Kedaluwarsa',  'bg-amber-500'],
    ];
    $sitesTotal = max(1, $sitesByStatus->sum());
    $hasRoute = fn ($name) => Route::has($name);

    // ---------- Diskon ----------
    // Semua angka pendapatan di dashboard = nominal SETELAH diskon (total_amount).
    // Variabel agregat dikirim controller; jika belum ada, kartu menampilkan "-" (bukan angka palsu).
    $discountThisMonth = $discountThisMonth ?? null;   // total potongan pada pesanan lunas bulan ini
    $discountTotal     = $discountTotal ?? null;       // total potongan semua waktu
    $discountedOrders  = $discountedOrders ?? null;    // jumlah pesanan lunas yang memakai diskon (bulan ini)

    // Rincian diskon per pesanan: [harga normal, nominal potongan] atau null bila tanpa diskon.
    // Harga normal dari original_amount, atau package_price bila query controller menyediakannya.
    $discOf = function ($o) {
        $normal = (float) (data_get($o, 'original_amount') ?? data_get($o, 'package_price') ?? 0);
        $total  = (float) $o->total_amount;
        return ($normal > $total && $total >= 0) ? [$normal, $normal - $total] : null;
    };
@endphp

{{-- ===== Sapaan ===== --}}
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-1 mb-6">
    <div>
        <h1 class="text-lg md:text-xl font-extrabold text-slate-800">Halo, {{ \Illuminate\Support\Str::words(Auth::user()->name ?? 'Admin', 1, '') }} 👋</h1>
        <p class="text-xs text-slate-500">Ringkasan toko kado digital Anda hari ini.</p>
    </div>
    <span class="text-[11px] font-semibold text-slate-400">{{ $now->locale('id')->translatedFormat('l, d F Y') }}</span>
</div>

{{-- ===== Peringatan yang perlu ditindak ===== --}}
@if($overdueSites > 0 || $reviewCount > 0)
    <div class="mb-6 grid gap-3 md:grid-cols-2">
        @if($reviewCount > 0)
            <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-start gap-3">
                <span class="text-base">🔎</span>
                <div>
                    <strong class="font-bold">{{ $reviewCount }} pembayaran menunggu konfirmasi</strong>
                    <p class="text-amber-800/80 mt-0.5">Pelanggan sudah mengirim bukti bayar. Periksa lalu setujui atau tolak.</p>
                </div>
            </div>
        @endif
        @if($overdueSites > 0)
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs flex items-start gap-3">
                <span class="text-base">⚠️</span>
                <div>
                    <strong class="font-bold">{{ $overdueSites }} website sudah lewat masa aktif</strong>
                    <p class="text-rose-800/80 mt-0.5">Statusnya masih "terbit". Ubah ke kedaluwarsa atau perpanjang.</p>
                </div>
            </div>
        @endif
    </div>
@endif

{{-- ===== Kartu statistik utama ===== --}}
<div class="grid grid-cols-2 xl:grid-cols-4 gap-3 md:gap-4 mb-6">
    {{-- Pendapatan bulan ini --}}
    <div class="col-span-2 xl:col-span-1 bg-white rounded-3xl border border-slate-100 shadow-sm p-5">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Pendapatan Bulan Ini</span>
            <span class="w-8 h-8 rounded-xl bg-emerald-50 flex items-center justify-center text-sm">💰</span>
        </div>
        <p class="mt-3 text-2xl font-extrabold text-slate-800 tracking-tight">{{ $rp($revenueThisMonth) }}</p>
        <p class="mt-1 text-[11px] flex items-center gap-1.5">
            @if(is_null($revenueGrowth))
                <span class="text-slate-400">Belum ada pembanding bulan lalu</span>
            @elseif($revenueGrowth >= 0)
                <span class="font-bold text-emerald-600">▲ {{ $revenueGrowth }}%</span>
                <span class="text-slate-400">dari bulan lalu ({{ $short($revenueLastMonth) }})</span>
            @else
                <span class="font-bold text-rose-600">▼ {{ abs($revenueGrowth) }}%</span>
                <span class="text-slate-400">dari bulan lalu ({{ $short($revenueLastMonth) }})</span>
            @endif
        </p>
        <p class="mt-1 text-[10px] text-slate-400">
            Setelah diskon
            @if(! is_null($discountThisMonth) && $discountThisMonth > 0)
                · diskon diberikan <strong class="text-pink-600">{{ $rp($discountThisMonth) }}</strong>
            @endif
        </p>
    </div>

    {{-- Menunggu pembayaran --}}
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-5">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Perlu Dicek</span>
            <span class="w-8 h-8 rounded-xl bg-amber-50 flex items-center justify-center text-sm">⏳</span>
        </div>
        <p class="mt-3 text-2xl font-extrabold text-slate-800">{{ $reviewCount }}</p>
        <p class="mt-1 text-[11px] text-slate-400">
            pembayaran menunggu konfirmasi
            @if($unpaidRecentCount > 0) · {{ $unpaidRecentCount }} belum bayar @endif
        </p>
    </div>

    {{-- Kado aktif --}}
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-5">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Kado Aktif</span>
            <span class="w-8 h-8 rounded-xl bg-pink-50 flex items-center justify-center text-sm">🌐</span>
        </div>
        <p class="mt-3 text-2xl font-extrabold text-slate-800">{{ $activeSites }}</p>
        <p class="mt-1 text-[11px] text-slate-400">
            @if($expiringSoon->count() > 0) {{ $expiringSoon->count() }} berakhir ≤ 3 hari @else website sedang terbit @endif
        </p>
    </div>

    {{-- Pelanggan --}}
    <div class="col-span-2 xl:col-span-1 bg-white rounded-3xl border border-slate-100 shadow-sm p-5">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Pelanggan</span>
            <span class="w-8 h-8 rounded-xl bg-indigo-50 flex items-center justify-center text-sm">👥</span>
        </div>
        <p class="mt-3 text-2xl font-extrabold text-slate-800">{{ number_format($customers, 0, ',', '.') }}</p>
        <p class="mt-1 text-[11px] text-slate-400">+{{ $customersNew }} baru bulan ini</p>
    </div>
</div>

{{-- ===== Grafik + Templat terlaris ===== --}}
<div class="grid gap-4 lg:grid-cols-3 mb-6">

    {{-- Grafik pendapatan 14 hari --}}
    <section class="lg:col-span-2 bg-white rounded-3xl border border-slate-100 shadow-sm p-5 md:p-6" aria-labelledby="chart-title">
        <div class="flex items-start justify-between gap-3 mb-5">
            <div>
                <h2 id="chart-title" class="text-sm font-extrabold text-slate-800">Pendapatan 14 Hari Terakhir</h2>
                <p class="text-[11px] text-slate-400 mt-0.5">Total {{ $rp($chartTotal) }} dari {{ $chart->sum('orders') }} pesanan lunas (setelah diskon)</p>
            </div>
            <div class="text-right">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total semua waktu</span>
                <strong class="text-sm text-slate-800">{{ $rp($revenueTotal) }}</strong>
            </div>
        </div>

        <div class="flex gap-2">
            {{-- Label sumbu Y --}}
            <div class="flex flex-col justify-between text-[9px] text-slate-400 text-right w-10 h-44 pb-0.5 select-none" aria-hidden="true">
                <span>{{ $short($chartMax) }}</span>
                <span>{{ $short($chartMax / 2) }}</span>
                <span>0</span>
            </div>

            <div class="flex-1 min-w-0">
                <div class="relative h-44">
                    {{-- Garis bantu --}}
                    <div class="absolute inset-x-0 top-0 border-t border-slate-100"></div>
                    <div class="absolute inset-x-0 top-1/2 border-t border-slate-100"></div>
                    <div class="absolute inset-x-0 bottom-0 border-t border-slate-200"></div>

                    {{-- Batang --}}
                    <div class="absolute inset-0 flex items-end gap-1.5">
                        @foreach($chart as $d)
                            @php $h = $chartMax > 0 ? ($d['revenue'] / $chartMax) * 100 : 0; @endphp
                            <div class="group relative flex-1 h-full flex items-end outline-none" tabindex="0"
                                 aria-label="{{ $d['full'] }}: {{ $rp($d['revenue']) }}, {{ $d['orders'] }} pesanan">
                                <div class="w-full rounded-t-[4px] bg-[#2a78d6] group-hover:bg-[#256abf] group-focus:bg-[#256abf] transition-colors"
                                     style="height: {{ $d['revenue'] > 0 ? max($h, 2) : 0 }}%"></div>
                                <div class="pointer-events-none absolute bottom-full left-1/2 -translate-x-1/2 mb-2 z-20 whitespace-nowrap rounded-xl bg-slate-800 text-white text-[10px] px-2.5 py-1.5 shadow-lg opacity-0 group-hover:opacity-100 group-focus:opacity-100 transition-opacity">
                                    <span class="block text-slate-300">{{ $d['full'] }}</span>
                                    <strong class="block">{{ $rp($d['revenue']) }}</strong>
                                    <span class="block text-slate-300">{{ $d['orders'] }} pesanan</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Label sumbu X --}}
                <div class="flex gap-1.5 mt-2" aria-hidden="true">
                    @foreach($chart as $d)
                        <span class="flex-1 text-center text-[9px] text-slate-400 {{ $loop->even ? 'max-sm:invisible' : '' }}">{{ $d['label'] }}</span>
                    @endforeach
                </div>
            </div>
        </div>

        @if($chartTotal <= 0)
            <p class="mt-4 text-center text-[11px] text-slate-400">Belum ada pesanan lunas dalam 14 hari terakhir.</p>
        @endif

        {{-- Tampilan tabel (aksesibilitas) --}}
        <details class="mt-4 group/details">
            <summary class="text-[11px] font-semibold text-slate-500 cursor-pointer hover:text-slate-700 select-none">Lihat sebagai tabel</summary>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-[11px] text-left">
                    <thead class="text-slate-400">
                        <tr><th class="py-1.5 font-semibold">Tanggal</th><th class="py-1.5 font-semibold text-right">Pesanan</th><th class="py-1.5 font-semibold text-right">Pendapatan</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @foreach($chart->reverse() as $d)
                            <tr>
                                <td class="py-1.5">{{ $d['full'] }}</td>
                                <td class="py-1.5 text-right">{{ $d['orders'] }}</td>
                                <td class="py-1.5 text-right font-semibold text-slate-700">{{ $rp($d['revenue']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    </section>

    {{-- Templat terlaris --}}
    <section class="bg-white rounded-3xl border border-slate-100 shadow-sm p-5 md:p-6">
        <h2 class="text-sm font-extrabold text-slate-800">Templat Terlaris</h2>
        <p class="text-[11px] text-slate-400 mt-0.5 mb-5">Berdasarkan pesanan lunas</p>

        @php $topMax = max(1, (int) ($topTemplates->max('total') ?? 1)); @endphp
        @forelse($topTemplates as $t)
            <div class="mb-4 last:mb-0">
                <div class="flex items-baseline justify-between gap-2 text-xs">
                    <span class="font-semibold text-slate-700 truncate">{{ $t->title }}</span>
                    <span class="text-slate-500 shrink-0"><strong class="text-slate-800">{{ $t->total }}</strong> terjual</span>
                </div>
                <div class="mt-1.5 h-2 rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full rounded-full bg-[#2a78d6]" style="width: {{ ($t->total / $topMax) * 100 }}%"></div>
                </div>
                <span class="text-[10px] text-slate-400">{{ $rp($t->revenue) }}</span>
            </div>
        @empty
            <p class="text-xs text-slate-400 py-6 text-center">Belum ada penjualan.</p>
        @endforelse
    </section>
</div>

{{-- ===== Ringkasan kecil ===== --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4">
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Rata-rata Pesanan</span>
        <strong class="text-sm md:text-base text-slate-800">{{ $rp($avgOrder) }}</strong>
    </div>
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4">
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Konversi Bayar</span>
        <strong class="text-sm md:text-base text-slate-800">{{ $conversion }}%</strong>
        <span class="text-[10px] text-slate-400 block">{{ $ordersPaid }} dari {{ $ordersTotal }} pesanan</span>
    </div>
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4">
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Pesanan</span>
        <strong class="text-sm md:text-base text-slate-800">{{ number_format($ordersTotal, 0, ',', '.') }}</strong>
    </div>
    <div class="bg-white rounded-2xl border {{ ! is_null($discountThisMonth) && $discountThisMonth > 0 ? 'border-pink-200' : 'border-slate-100' }} shadow-sm p-4 min-w-0">
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block truncate">Diskon Bulan Ini</span>
        <strong class="text-sm md:text-base text-slate-800 block truncate">{{ is_null($discountThisMonth) ? '-' : $rp($discountThisMonth) }}</strong>
        <span class="text-[10px] text-slate-400 block truncate">
            @if(! is_null($discountedOrders)){{ $discountedOrders }} pesanan berdiskon @endif
            @if(! is_null($discountTotal)){{ ! is_null($discountedOrders) ? '· ' : '' }}total {{ $short($discountTotal) }}@endif
        </span>
    </div>
</div>

{{-- ===== Pesanan terbaru + panel samping ===== --}}
<div class="grid gap-4 lg:grid-cols-3 mb-6">

    <section class="lg:col-span-2 bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-5 md:px-6 py-4 flex items-center justify-between border-b border-slate-100">
            <h2 class="text-sm font-extrabold text-slate-800">Pesanan Terbaru</h2>
            @if($hasRoute('admin.orders.index'))
                <a href="{{ route('admin.orders.index') }}" class="text-[11px] font-bold text-pink-600 hover:text-pink-700">Lihat semua →</a>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50/70 text-[10px] uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-5 md:px-6 py-3 font-bold">Pesanan</th>
                        <th class="px-3 py-3 font-bold hidden md:table-cell">Templat</th>
                        <th class="px-3 py-3 font-bold hidden sm:table-cell">Metode</th>
                        <th class="px-3 py-3 font-bold text-right">Total</th>
                        <th class="px-5 md:px-6 py-3 font-bold text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($recentOrders as $o)
                        @php
                            $badge = $statusBadge[$o->status] ?? [ucfirst($o->status), 'bg-slate-50 text-slate-600 ring-slate-200', '•'];
                            $dd    = $discOf($o);
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="px-5 md:px-6 py-3">
                                <span class="font-bold text-slate-800 block">{{ $o->customer }}</span>
                                <span class="text-[10px] text-slate-400">{{ $o->order_number }} · {{ $local($o->created_at)->diffForHumans() }}</span>
                            </td>
                            <td class="px-3 py-3 hidden md:table-cell text-slate-600">{{ $o->template }}</td>
                            <td class="px-3 py-3 hidden sm:table-cell text-slate-600">{{ $methodLabel[$o->payment_method] ?? ($o->payment_method ?: '-') }}</td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">
                                @if($dd)
                                    <del class="block text-[10px] text-slate-400">{{ $rp($dd[0]) }}</del>
                                @endif
                                <span class="font-semibold text-slate-800">{{ $rp($o->total_amount) }}</span>
                                @if($dd)
                                    <span class="block text-[10px] font-bold text-pink-600">Diskon {{ $rp($dd[1]) }}</span>
                                @endif
                            </td>
                            <td class="px-5 md:px-6 py-3 text-right">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold ring-1 ring-inset {{ $badge[1] }}">
                                    <span>{{ $badge[2] }}</span>{{ $badge[0] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-10 text-center text-slate-400">Belum ada pesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Panel samping --}}
    <div class="space-y-4">

        {{-- Perlu tindakan --}}
        <section class="bg-white rounded-3xl border border-slate-100 shadow-sm p-5">
            <h2 class="text-sm font-extrabold text-slate-800 mb-3">Menunggu Konfirmasi</h2>
            @forelse($needsAction as $o)
                @php $dd = $discOf($o); @endphp
                <div class="py-3 {{ $loop->last ? '' : 'border-b border-slate-50' }}">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <span class="text-xs font-bold text-slate-700 block truncate">{{ $o->customer }}</span>
                            <span class="text-[10px] text-slate-400">{{ $o->order_number }} · {{ $o->template }}</span>
                            <span class="text-[10px] text-slate-400 block">{{ $methodLabel[$o->payment_method] ?? '-' }} · {{ $local($o->updated_at)->diffForHumans() }}</span>
                        </div>
                        <div class="text-right shrink-0">
                            @if($dd)
                                <del class="block text-[10px] text-slate-400">{{ $rp($dd[0]) }}</del>
                            @endif
                            <strong class="text-xs text-slate-800 block">{{ $rp($o->total_amount) }}</strong>
                            @if($dd)
                                <span class="block text-[10px] font-bold text-pink-600">Diskon {{ $rp($dd[1]) }}</span>
                            @endif
                        </div>
                    </div>

                    @if($hasRoute('admin.order.approve') && $hasRoute('admin.order.reject'))
                        <div class="mt-2 flex gap-2">
                            <form method="POST" action="{{ route('admin.order.approve', $o->id) }}" class="flex-1"
                                  onsubmit="return confirm('Setujui pembayaran {{ $o->order_number }} sebesar {{ $rp($o->total_amount) }}{{ $dd ? ' (sudah diskon ' . $rp($dd[1]) . ')' : '' }}?')">
                                @csrf
                                <button type="submit" class="w-full text-[11px] font-bold text-white bg-emerald-500 hover:bg-emerald-600 rounded-xl py-1.5 transition">✓ Setujui</button>
                            </form>
                            <form method="POST" action="{{ route('admin.order.reject', $o->id) }}" class="flex-1"
                                  onsubmit="return confirm('Tolak pembayaran {{ $o->order_number }}?')">
                                @csrf
                                <button type="submit" class="w-full text-[11px] font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-xl py-1.5 transition">✕ Tolak</button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-xs text-slate-400 py-3 text-center">Semua beres ✨ Tidak ada yang menunggu.</p>
            @endforelse
            @if($needsAction->isNotEmpty() && $hasRoute('admin.payments.index'))
                <a href="{{ route('admin.payments.index') }}" class="mt-3 block text-center text-[11px] font-bold text-pink-600 bg-pink-50 hover:bg-pink-100 rounded-xl py-2 transition">Buka verifikasi pembayaran</a>
            @endif
        </section>

        {{-- Segera berakhir --}}
        <section class="bg-white rounded-3xl border border-slate-100 shadow-sm p-5">
            <h2 class="text-sm font-extrabold text-slate-800 mb-3">Segera Berakhir</h2>
            @forelse($expiringSoon as $s)
                <div class="flex items-center justify-between gap-3 py-2.5 {{ $loop->last ? '' : 'border-b border-slate-50' }}">
                    <div class="min-w-0">
                        <span class="text-xs font-bold text-slate-700 block truncate">{{ $s->slug }}</span>
                        <span class="text-[10px] text-slate-400">{{ $s->customer }} · {{ $s->template }}</span>
                    </div>
                    <span class="text-[10px] font-bold text-amber-700 bg-amber-50 ring-1 ring-inset ring-amber-200 px-2 py-1 rounded-full shrink-0">{{ $local($s->expired_at)->diffForHumans() }}</span>
                </div>
            @empty
                <p class="text-xs text-slate-400 py-3 text-center">Tidak ada website yang berakhir dalam 3 hari.</p>
            @endforelse
        </section>

        {{-- Status website --}}
        <section class="bg-white rounded-3xl border border-slate-100 shadow-sm p-5">
            <h2 class="text-sm font-extrabold text-slate-800 mb-3">Status Website</h2>
            <div class="flex h-2.5 rounded-full overflow-hidden gap-0.5 bg-slate-100" role="img"
                 aria-label="Komposisi status website">
                @foreach($siteStatusLabel as $key => $meta)
                    @if(($sitesByStatus[$key] ?? 0) > 0)
                        <div class="{{ $meta[1] }}" style="width: {{ ($sitesByStatus[$key] / $sitesTotal) * 100 }}%"></div>
                    @endif
                @endforeach
            </div>
            <ul class="mt-3 space-y-1.5">
                @foreach($siteStatusLabel as $key => $meta)
                    <li class="flex items-center justify-between text-xs">
                        <span class="flex items-center gap-2 text-slate-600"><span class="w-2.5 h-2.5 rounded-full {{ $meta[1] }}"></span>{{ $meta[0] }}</span>
                        <strong class="text-slate-800">{{ $sitesByStatus[$key] ?? 0 }}</strong>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Metode pembayaran --}}
        <section class="bg-white rounded-3xl border border-slate-100 shadow-sm p-5">
            <h2 class="text-sm font-extrabold text-slate-800 mb-3">Metode Pembayaran</h2>
            @php $methodMax = max(1, (int) ($paymentMethods->max('total') ?? 1)); @endphp
            @forelse($paymentMethods as $m)
                <div class="mb-3 last:mb-0">
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-slate-600">{{ $methodLabel[$m->payment_method] ?? strtoupper($m->payment_method) }}</span>
                        <strong class="text-slate-800">{{ $m->total }}</strong>
                    </div>
                    <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full bg-[#2a78d6]" style="width: {{ ($m->total / $methodMax) * 100 }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400 py-3 text-center">Belum ada pembayaran lunas.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection