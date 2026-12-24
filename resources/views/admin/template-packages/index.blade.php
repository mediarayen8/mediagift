@extends('layouts.admin')

@section('title', 'Paket & Harga')
@section('header_title', 'Paket & Harga')

@section('header_actions')
    <a href="{{ route('admin.template-packages.create', array_filter(['template_id' => request('template_id')])) }}" class="text-xs font-bold bg-pink-500 hover:bg-pink-600 text-white px-3 md:px-4 py-2 rounded-xl transition shadow-md shadow-pink-200">+ <span class="hidden sm:inline">Paket baru</span><span class="sm:hidden">Baru</span></a>
@endsection

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');

    // Label ramah untuk kunci batasan fitur yang umum. Kunci lain tampil apa adanya.
    $limitLabels = [
        'max_photos'           => 'Maks. foto',
        'max_gallery_photos'   => 'Maks. foto galeri',
        'max_bouquet_items'    => 'Maks. bunga buket',
        'slap_game_tones'      => 'Gaya game tabok',
        'certificate_download' => 'Unduh sertifikat',
        'music'                => 'Musik',
        'include_letter'       => 'Surat',
        'counter'              => 'Penghitung hari',
        'clues'                => 'Petunjuk bertahap',
        'quiz'                 => 'Kuis interaktif',
        'blackout_candle'      => 'Tiup lilin',
    ];
    // Membuka lapisan JSON sampai ketemu array (paket lama id 2, 3, 12 tersimpan sebagai JSON di dalam string).
    $decodeLimits = function ($v) {
        for ($i = 0; $i < 3 && is_string($v); $i++) {
            $d = json_decode($v, true);
            if (json_last_error() !== JSON_ERROR_NONE) return [];
            $v = $d;
        }
        return is_array($v) ? $v : [];
    };
    // Nilai batasan bisa berupa angka, boolean, teks, atau array (mis. slap_game_tones = ["lucu"]).
    $chips = function ($limits) use ($limitLabels, $decodeLimits) {
        $out = [];
        foreach ($decodeLimits($limits) as $k => $v) {
            if ($v === false || $v === null || $v === '' || $v === []) continue;
            $label = $limitLabels[$k] ?? ucfirst(str_replace('_', ' ', (string) $k));
            if (is_bool($v)) { $out[] = $label; continue; }
            if (is_array($v)) {
                $v = implode(', ', array_map(
                    fn ($x) => is_scalar($x) ? (string) $x : json_encode($x, JSON_UNESCAPED_UNICODE),
                    $v
                ));
            }
            $out[] = $label . ': ' . $v;
        }
        return $out;
    };

    $priceRange = $stats['min_price'] === null ? '—'
        : ($stats['min_price'] == $stats['max_price'] ? $rp($stats['min_price']) : $rp($stats['min_price']) . ' – ' . $rp($stats['max_price']));
@endphp

{{-- Ringkasan --}}
<div class="grid grid-cols-2 lg:grid-cols-3 gap-3 mb-5">
    <div class="rounded-2xl border border-slate-100 bg-white shadow-sm p-4">
        <span class="text-xs font-semibold text-slate-500 block">Total paket</span>
        <strong class="text-2xl font-extrabold text-slate-800 tabular-nums block mt-1">{{ number_format($stats['total']) }}</strong>
    </div>
    <div class="rounded-2xl border bg-white shadow-sm p-4 {{ $stats['without_package'] > 0 ? 'border-amber-200 bg-amber-50/50' : 'border-slate-100' }}">
        <span class="text-xs font-semibold text-slate-500 block">Templat tanpa paket</span>
        <strong class="text-2xl font-extrabold tabular-nums block mt-1 {{ $stats['without_package'] > 0 ? 'text-amber-600' : 'text-emerald-600' }}">{{ number_format($stats['without_package']) }}</strong>
        @if($stats['without_package'] > 0)
            <span class="text-[11px] text-amber-700 block mt-0.5">belum bisa dibeli pelanggan</span>
        @endif
    </div>
    <div class="col-span-2 lg:col-span-1 rounded-2xl border border-slate-100 bg-white shadow-sm p-4">
        <span class="text-xs font-semibold text-slate-500 block">Rentang harga</span>
        <strong class="text-lg font-extrabold text-slate-800 tabular-nums block mt-1.5">{{ $priceRange }}</strong>
    </div>
</div>

{{-- Filter --}}
<form method="GET" class="bg-white rounded-2xl border border-slate-100 shadow-sm p-3 sm:p-4 mb-5 grid gap-2 md:grid-cols-[1fr_14rem_10rem_auto]">
    <label class="relative block">
        <span class="sr-only">Cari paket</span>
        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-300 pointer-events-none" aria-hidden="true">🔍</span>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama paket…"
               class="w-full text-sm md:text-xs rounded-xl border border-slate-200 pl-11 pr-4 py-3 md:py-2.5 focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300">
    </label>

    <select name="template_id" aria-label="Filter templat"
            class="text-sm md:text-xs rounded-xl border border-slate-200 px-3 py-3 md:py-2.5 bg-white focus:outline-none focus:ring-2 focus:ring-pink-200">
        <option value="">Semua templat</option>
        @foreach($templates as $tpl)
            <option value="{{ $tpl->id }}" @selected((string) request('template_id') === (string) $tpl->id)>{{ $tpl->title }}</option>
        @endforeach
    </select>

    <select name="sort" aria-label="Urutkan"
            class="text-sm md:text-xs rounded-xl border border-slate-200 px-3 py-3 md:py-2.5 bg-white focus:outline-none focus:ring-2 focus:ring-pink-200">
        <option value="">Per templat</option>
        <option value="termurah" @selected(request('sort') === 'termurah')>Termurah</option>
        <option value="termahal" @selected(request('sort') === 'termahal')>Termahal</option>
    </select>

    <div class="flex gap-2">
        <button type="submit" class="flex-1 md:flex-none text-sm md:text-xs font-bold bg-pink-500 hover:bg-pink-600 text-white px-6 py-3 md:py-2.5 rounded-xl transition">Cari</button>
        @if(request()->hasAny(['q', 'template_id', 'sort']))
            <a href="{{ route('admin.template-packages.index') }}" class="text-sm md:text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-3 md:py-2.5 rounded-xl transition">Reset</a>
        @endif
    </div>
</form>

@if($packages->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm px-6 py-16 text-center">
        <span class="text-4xl block mb-3" aria-hidden="true">💰</span>
        <strong class="text-slate-700 block text-sm">Belum ada paket yang cocok</strong>
        <span class="text-xs text-slate-400 block mb-4">Ubah filter, atau buat paket harga pertama.</span>
        <a href="{{ route('admin.template-packages.create') }}" class="inline-flex text-xs font-bold bg-pink-500 hover:bg-pink-600 text-white px-5 py-3 rounded-xl transition">+ Paket baru</a>
    </div>
@else
    {{-- DESKTOP: tabel --}}
    <div class="hidden md:block bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <table class="w-full text-xs">
            <thead class="bg-slate-50 text-slate-500 text-left">
                <tr>
                    <th class="px-5 py-3 font-semibold">Paket</th>
                    <th class="px-4 py-3 font-semibold">Templat</th>
                    <th class="px-4 py-3 font-semibold text-right">Harga</th>
                    <th class="px-4 py-3 font-semibold">Masa aktif</th>
                    <th class="px-4 py-3 font-semibold">Isi paket</th>
                    <th class="px-4 py-3 font-semibold text-center">Terjual</th>
                    <th class="px-5 py-3 font-semibold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($packages as $p)
                    <tr class="hover:bg-slate-50/60 align-top">
                        <td class="px-5 py-4">
                            <a href="{{ route('admin.template-packages.edit', $p) }}" class="font-extrabold text-slate-800 hover:text-pink-600">{{ $p->name }}</a>
                        </td>
                        <td class="px-4 py-4">
                            <span class="text-slate-700 font-semibold block">{{ $p->template?->title ?? '—' }}</span>
                            @if($p->template && ! $p->template->is_active)
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-500">Disembunyikan</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 text-right font-extrabold text-slate-800 tabular-nums whitespace-nowrap">{{ $rp($p->price) }}</td>
                        <td class="px-4 py-4 text-slate-600 whitespace-nowrap">{{ $p->duration_days }} hari</td>
                        <td class="px-4 py-4">
                            <div class="flex flex-wrap gap-1 max-w-[18rem]">
                                @forelse($chips($p->features_limit) as $chip)
                                    <span class="text-[10px] font-semibold px-2 py-1 rounded-full bg-pink-50 text-pink-700">{{ $chip }}</span>
                                @empty
                                    <span class="text-slate-300">—</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="px-4 py-4 text-center tabular-nums">
                            <strong class="text-slate-800">{{ $p->paid_orders_count }}</strong>
                            <span class="text-slate-400 block text-[10px]">dari {{ $p->orders_count }} pesanan</span>
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap">
                            <a href="{{ route('admin.template-packages.edit', $p) }}" class="font-bold text-pink-600 hover:underline mr-3">Edit</a>
                            @if($p->orders_count === 0)
                                <form method="POST" action="{{ route('admin.template-packages.destroy', $p) }}" class="inline" onsubmit="return confirm('Hapus paket “{{ e($p->name) }}”?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="font-bold text-red-500 hover:underline">Hapus</button>
                                </form>
                            @else
                                <span class="font-bold text-slate-300 cursor-not-allowed" title="Sudah punya pesanan, tidak bisa dihapus">Hapus</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- HP: kartu --}}
    <div class="md:hidden space-y-3">
        @foreach($packages as $p)
            <article class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('admin.template-packages.edit', $p) }}" class="font-extrabold text-slate-800 leading-snug block">{{ $p->name }}</a>
                            <span class="text-[11px] text-slate-400 block truncate">{{ $p->template?->title ?? '—' }}</span>
                        </div>
                        <div class="text-right shrink-0">
                            <strong class="text-sm font-extrabold text-slate-800 tabular-nums block">{{ $rp($p->price) }}</strong>
                            <span class="text-[11px] text-slate-400">{{ $p->duration_days }} hari</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-1 mt-3">
                        @foreach($chips($p->features_limit) as $chip)
                            <span class="text-[10px] font-semibold px-2 py-1 rounded-full bg-pink-50 text-pink-700">{{ $chip }}</span>
                        @endforeach
                    </div>

                    <p class="text-[11px] text-slate-400 mt-3 pt-3 border-t border-slate-100">
                        <strong class="text-slate-700">{{ $p->paid_orders_count }}</strong> terjual · {{ $p->orders_count }} pesanan
                    </p>
                </div>

                <div class="flex border-t border-slate-100 divide-x divide-slate-100 text-xs font-bold">
                    <a href="{{ route('admin.template-packages.edit', $p) }}" class="flex-1 py-3.5 text-center text-pink-600 hover:bg-pink-50 transition">Edit</a>
                    @if($p->orders_count === 0)
                        <form method="POST" action="{{ route('admin.template-packages.destroy', $p) }}" class="flex-1 flex" onsubmit="return confirm('Hapus paket “{{ e($p->name) }}”?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="flex-1 py-3.5 text-center text-red-500 hover:bg-red-50 transition">Hapus</button>
                        </form>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    @if($packages->hasPages())
        <div class="mt-6">{{ $packages->links() }}</div>
    @endif
@endif
@endsection