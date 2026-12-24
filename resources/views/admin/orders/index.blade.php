@extends('layouts.admin')

@section('title', 'Pesanan')
@section('header_title', 'Pesanan')

@section('header_actions')
    <a href="{{ request()->fullUrlWithQuery(['export' => 1, 'page' => null]) }}"
       class="text-xs font-semibold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 px-3 md:px-4 py-2 rounded-xl transition flex items-center gap-2">
        <span>⬇️</span> <span class="hidden sm:inline">Ekspor CSV</span>
    </a>
@endsection

@section('content')
@php
    $rp    = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $local = fn ($v) => \Carbon\Carbon::parse($v, $dbTz)->setTimezone($tz)->locale('id');
    $methodLabel = ['qris' => 'QRIS', 'bca' => 'BCA', 'mandiri' => 'Mandiri', 'dana' => 'DANA / GoPay'];

    // Tab status: tiga status utama selalu tampil, status lain tampil bila ada datanya
    $known = ['waiting_approval' => 'Perlu Dicek', 'pending' => 'Belum Bayar', 'paid' => 'Lunas'];
    $tabs  = ['all' => ['Semua', $statusCounts->sum()]];
    foreach ($known as $key => $label) {
        $tabs[$key] = [$label, $statusCounts[$key] ?? 0];
    }
    foreach ($statusCounts as $key => $total) {
        if (!isset($known[$key]) && $total > 0) {
            $tabs[$key] = [ucwords(str_replace('_', ' ', $key)), $total];
        }
    }
    $hasFilter = request()->filled('q') || request()->filled('method') || request()->filled('from') || request()->filled('to');
@endphp

{{-- Ringkasan hasil --}}
<div class="grid grid-cols-2 gap-3 md:gap-4 mb-5">
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4">
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Pesanan Ditampilkan</span>
        <strong class="text-lg text-slate-800">{{ number_format($summary->total, 0, ',', '.') }}</strong>
    </div>
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4">
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Pendapatan (Lunas)</span>
        <strong class="text-lg text-slate-800">{{ $rp($summary->revenue) }}</strong>
    </div>
</div>

{{-- Tab status --}}
<div class="flex gap-2 overflow-x-auto pb-2 mb-3">
    @foreach($tabs as $key => [$label, $total])
        @php $active = $status === $key; @endphp
        <a href="{{ request()->fullUrlWithQuery(['status' => $key, 'page' => null, 'export' => null]) }}"
           class="shrink-0 inline-flex items-center gap-2 px-4 py-2 rounded-2xl text-xs font-semibold transition
                  {{ $active ? 'bg-pink-500 text-white shadow-md shadow-pink-200' : 'bg-white text-slate-600 border border-slate-100 hover:bg-slate-50' }}">
            {{ $label }}
            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full {{ $active ? 'bg-white/90 text-pink-600' : ($key === 'waiting_approval' && $total > 0 ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-500') }}">{{ $total }}</span>
        </a>
    @endforeach
</div>

{{-- Filter --}}
<form method="GET" action="{{ route('admin.orders.index') }}"
      class="bg-white rounded-3xl border border-slate-100 shadow-sm p-4 mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_10rem_9rem_9rem_auto]">
    <input type="hidden" name="status" value="{{ $status }}">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari invoice, nama, email, atau templat…"
           class="w-full text-xs rounded-xl border border-slate-200 px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300">
    <select name="method" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 bg-white focus:outline-none focus:ring-2 focus:ring-pink-200">
        <option value="">Semua metode</option>
        @foreach($methods as $m)
            <option value="{{ $m }}" @selected(request('method') === $m)>{{ $methodLabel[$m] ?? strtoupper($m) }}</option>
        @endforeach
    </select>
    <input type="date" name="from" value="{{ request('from') }}" aria-label="Dari tanggal"
           class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-pink-200">
    <input type="date" name="to" value="{{ request('to') }}" aria-label="Sampai tanggal"
           class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-pink-200">
    <div class="flex gap-2">
        <button type="submit" class="flex-1 text-xs font-bold text-white bg-pink-500 hover:bg-pink-600 rounded-xl px-4 py-2.5 transition">Terapkan</button>
        @if($hasFilter)
            <a href="{{ route('admin.orders.index', ['status' => $status]) }}" class="text-xs font-semibold text-slate-500 bg-slate-100 hover:bg-slate-200 rounded-xl px-3 py-2.5 transition">Reset</a>
        @endif
    </div>
</form>

{{-- Tabel --}}
<section class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50/70 text-[10px] uppercase tracking-wider text-slate-400">
                <tr>
                    <th class="px-5 py-3 font-bold">Pesanan</th>
                    <th class="px-3 py-3 font-bold hidden lg:table-cell">Templat & Paket</th>
                    <th class="px-3 py-3 font-bold hidden md:table-cell">Metode</th>
                    <th class="px-3 py-3 font-bold text-right">Total</th>
                    <th class="px-3 py-3 font-bold">Status</th>
                    <th class="px-5 py-3 font-bold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse($orders as $o)
                    <tr class="hover:bg-slate-50/50 transition align-top">
                        <td class="px-5 py-3">
                            <a href="{{ route('admin.orders.show', $o->id) }}" class="font-bold text-slate-800 hover:text-pink-600 block">{{ $o->customer }}</a>
                            <span class="text-[10px] text-slate-400 block">{{ $o->order_number }}</span>
                            <span class="text-[10px] text-slate-400">{{ $local($o->created_at)->translatedFormat('d M Y, H:i') }}</span>
                        </td>
                        <td class="px-3 py-3 hidden lg:table-cell text-slate-600">
                            {{ $o->template }}
                            <span class="block text-[10px] text-slate-400">{{ $o->package ?? '-' }}</span>
                        </td>
                        <td class="px-3 py-3 hidden md:table-cell text-slate-600">{{ $methodLabel[$o->payment_method] ?? ($o->payment_method ?: '-') }}</td>
                        <td class="px-3 py-3 text-right font-semibold text-slate-800 whitespace-nowrap">
                            {{ $rp($o->total_amount) }}
                            @if($o->discount > 0)<span class="block text-[10px] font-normal text-emerald-600">Diskon {{ $rp($o->discount) }}</span>@endif
                        </td>
                        <td class="px-3 py-3">@include('admin.orders._status-badge', ['status' => $o->status])</td>
                        <td class="px-5 py-3">
                            <div class="flex items-center justify-end gap-1.5">
                                @if($o->status === 'waiting_approval' && Route::has('admin.order.approve'))
                                    <form method="POST" action="{{ route('admin.order.approve', $o->id) }}"
                                          onsubmit="return confirm('Setujui pembayaran {{ $o->order_number }} sebesar {{ $rp($o->total_amount) }}?')">
                                        @csrf
                                        <button class="text-[11px] font-bold text-white bg-emerald-500 hover:bg-emerald-600 rounded-lg px-2.5 py-1.5 transition" title="Setujui">✓</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.order.reject', $o->id) }}"
                                          onsubmit="return confirm('Tolak pembayaran {{ $o->order_number }}?')">
                                        @csrf
                                        <button class="text-[11px] font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg px-2.5 py-1.5 transition" title="Tolak">✕</button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.orders.show', $o->id) }}" class="text-[11px] font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg px-2.5 py-1.5 transition">Detail</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-14 text-center">
                            <span class="text-3xl block mb-2">🧾</span>
                            <p class="text-sm font-bold text-slate-600">Tidak ada pesanan</p>
                            <p class="text-xs text-slate-400 mt-1">{{ $hasFilter || $status !== 'all' ? 'Coba ubah filter atau kata kunci pencarian.' : 'Pesanan akan muncul di sini setelah ada pelanggan yang memesan.' }}</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($orders->hasPages())
        <div class="px-5 py-4 border-t border-slate-100">{{ $orders->links() }}</div>
    @endif
</section>
@endsection