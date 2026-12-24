@extends('layouts.admin')

@section('title', 'Daftar Pelanggan')
@section('header_title', 'Daftar Pelanggan')

@section('content')
@php
    $filter = request('filter', '');
    $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');

    $tabs = [
        ['key' => '',           'label' => 'Semua',       'count' => $stats['total'],       'tone' => 'text-slate-800'],
        ['key' => 'pembeli',    'label' => 'Sudah beli',  'count' => $stats['buyers'],      'tone' => 'text-emerald-600'],
        ['key' => 'belum_beli', 'label' => 'Belum beli',  'count' => $stats['no_purchase'], 'tone' => 'text-slate-500'],
        ['key' => 'baru',       'label' => 'Baru 7 hari', 'count' => $stats['new'],         'tone' => 'text-pink-600'],
    ];

    $avatars = [
        'from-pink-400 to-rose-500',
        'from-indigo-400 to-violet-500',
        'from-emerald-400 to-teal-500',
        'from-amber-400 to-orange-500',
        'from-sky-400 to-blue-500',
    ];

    $sorts = ['terbaru' => 'Terbaru', 'terlama' => 'Terlama', 'belanja' => 'Belanja terbanyak', 'nama' => 'Nama A–Z'];
@endphp

{{-- Ringkasan pendapatan --}}
<section class="grid grid-cols-2 gap-3 mb-4">
    <div class="rounded-2xl border border-pink-100 bg-gradient-to-br from-pink-50 to-white p-4 sm:p-5">
        <span class="block text-[11px] font-semibold text-slate-400">Pendapatan dari pelanggan</span>
        <strong class="block mt-1 text-lg sm:text-2xl font-extrabold text-slate-800 tabular-nums">{{ $rp($stats['revenue']) }}</strong>
        <span class="text-[11px] text-slate-400">Dari pesanan yang sudah lunas</span>
    </div>
    <div class="rounded-2xl border border-indigo-100 bg-gradient-to-br from-indigo-50 to-white p-4 sm:p-5">
        <span class="block text-[11px] font-semibold text-slate-400">Pelanggan yang membeli</span>
        <strong class="block mt-1 text-lg sm:text-2xl font-extrabold text-slate-800 tabular-nums">{{ $stats['conversion'] }}%</strong>
        <span class="text-[11px] text-slate-400">{{ $stats['buyers'] }} dari {{ $stats['total'] }} pelanggan</span>
    </div>
</section>

{{-- Filter: chip geser di HP, kartu di layar lebar --}}
<nav aria-label="Filter pelanggan"
     class="-mx-4 sm:-mx-6 md:mx-0 px-4 sm:px-6 md:px-0 mb-4 flex gap-2 overflow-x-auto pb-1 lg:grid lg:grid-cols-4 lg:gap-3 lg:overflow-visible [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
    @foreach($tabs as $tab)
        @php $on = $filter === $tab['key']; @endphp
        <a href="{{ route('admin.users.index', array_filter(['filter' => $tab['key'], 'sort' => $sort !== 'terbaru' ? $sort : null])) }}"
           @if($on) aria-current="true" @endif
           class="shrink-0 flex items-center gap-2 lg:block rounded-full lg:rounded-2xl border px-4 py-2.5 lg:p-4 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-pink-300
                  {{ $on ? 'border-pink-300 bg-pink-50 ring-2 ring-pink-100' : 'border-slate-200 bg-white hover:border-pink-200 lg:shadow-sm' }}">
            <span class="text-xs font-semibold text-slate-500 whitespace-nowrap">{{ $tab['label'] }}</span>
            <strong class="text-xs lg:text-2xl lg:block lg:mt-1 font-extrabold tabular-nums {{ $tab['tone'] }}">{{ number_format($tab['count']) }}</strong>
        </a>
    @endforeach
</nav>

{{-- Pencarian & urutan --}}
<form method="GET" class="bg-white rounded-2xl border border-slate-100 shadow-sm p-3 sm:p-4 mb-4 grid gap-2 md:grid-cols-[1fr_13rem_auto]">
    @if($filter !== '')<input type="hidden" name="filter" value="{{ $filter }}">@endif

    <label class="relative block">
        <span class="sr-only">Cari pelanggan</span>
        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-300 pointer-events-none" aria-hidden="true">🔍</span>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau email…"
               class="w-full text-sm md:text-xs rounded-xl border border-slate-200 pl-11 pr-4 py-3 md:py-2.5 focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300">
    </label>

    <select name="sort" aria-label="Urutkan"
            class="text-sm md:text-xs rounded-xl border border-slate-200 px-3 py-3 md:py-2.5 bg-white focus:outline-none focus:ring-2 focus:ring-pink-200">
        @foreach($sorts as $value => $label)
            <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
        @endforeach
    </select>

    <div class="flex gap-2">
        <button type="submit" class="flex-1 md:flex-none text-sm md:text-xs font-bold bg-pink-500 hover:bg-pink-600 text-white px-6 py-3 md:py-2.5 rounded-xl transition">Cari</button>
        @if(request()->hasAny(['q', 'filter', 'sort']))
            <a href="{{ route('admin.users.index') }}" class="text-sm md:text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-3 md:py-2.5 rounded-xl transition">Reset</a>
        @endif
    </div>
</form>

<p class="text-[11px] text-slate-400 mb-3 px-1">
    @if($customers->total() > 0)
        Menampilkan {{ $customers->firstItem() }}–{{ $customers->lastItem() }} dari {{ $customers->total() }} pelanggan
    @endif
</p>

@if($customers->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm px-6 py-16 text-center">
        <span class="text-4xl block mb-3" aria-hidden="true">👥</span>
        <strong class="text-slate-700 block text-sm">Tidak ada pelanggan yang cocok</strong>
        <span class="text-xs text-slate-400">Coba ubah kata kunci atau filter.</span>
    </div>
@else

    {{-- ===== HP & tablet: kartu ===== --}}
    <div class="lg:hidden space-y-3">
        @foreach($customers as $c)
            @php $isBuyer = $c->paid_orders_count > 0; @endphp
            <article class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <a href="{{ route('admin.users.show', $c) }}" class="flex items-center gap-3 p-4 focus:outline-none focus-visible:bg-pink-50/50">
                    <div class="w-11 h-11 shrink-0 rounded-2xl bg-gradient-to-br {{ $avatars[$c->id % count($avatars)] }} text-white font-extrabold flex items-center justify-center text-base shadow-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</div>
                    <div class="min-w-0 flex-1">
                        <h4 class="font-extrabold text-slate-800 text-sm truncate">{{ $c->name }}</h4>
                        <p class="text-[11px] text-slate-400 truncate">{{ $c->email }}</p>
                    </div>
                    <span class="shrink-0 text-[10px] font-bold px-2.5 py-1 rounded-full border {{ $isBuyer ? 'bg-emerald-50 text-emerald-700 border-emerald-100' : 'bg-slate-100 text-slate-500 border-slate-200' }}">{{ $isBuyer ? 'Pembeli' : 'Belum beli' }}</span>
                </a>

                <dl class="grid grid-cols-3 border-t border-slate-100 divide-x divide-slate-100 text-center">
                    <div class="py-3 px-2">
                        <dt class="text-[11px] text-slate-400">Pesanan</dt>
                        <dd class="text-sm font-extrabold text-slate-800 tabular-nums">{{ $c->paid_orders_count }}<span class="text-[11px] font-semibold text-slate-300">/{{ $c->orders_count }}</span></dd>
                    </div>
                    <div class="py-3 px-2">
                        <dt class="text-[11px] text-slate-400">Kado aktif</dt>
                        <dd class="text-sm font-extrabold text-slate-800 tabular-nums">{{ $c->active_websites_count }}</dd>
                    </div>
                    <div class="py-3 px-2 min-w-0">
                        <dt class="text-[11px] text-slate-400">Belanja</dt>
                        <dd class="text-sm font-extrabold text-slate-800 tabular-nums truncate">{{ $c->total_spent ? $rp($c->total_spent) : '-' }}</dd>
                    </div>
                </dl>

                <div class="flex border-t border-slate-100 divide-x divide-slate-100 text-xs font-bold">
                    <a href="mailto:{{ $c->email }}" class="flex-1 py-3.5 text-center text-slate-500 hover:bg-slate-50 transition">Kirim email</a>
                    <a href="{{ route('admin.users.show', $c) }}" class="flex-1 py-3.5 text-center text-pink-600 hover:bg-pink-50 transition">Lihat detail</a>
                </div>
            </article>
        @endforeach
    </div>

    {{-- ===== Layar lebar: tabel ===== --}}
    <div class="hidden lg:block bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50/80 text-slate-400 text-[11px] font-bold">
                <tr>
                    <th scope="col" class="px-5 py-3.5">Pelanggan</th>
                    <th scope="col" class="px-5 py-3.5">Aktivitas</th>
                    <th scope="col" class="px-5 py-3.5 text-right">Total belanja</th>
                    <th scope="col" class="px-5 py-3.5">Bergabung</th>
                    <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($customers as $c)
                    <tr class="hover:bg-pink-50/30 transition">
                        <td class="px-5 py-4 max-w-[16rem]">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 shrink-0 rounded-xl bg-gradient-to-br {{ $avatars[$c->id % count($avatars)] }} text-white font-extrabold flex items-center justify-center shadow-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</div>
                                <div class="min-w-0">
                                    <a href="{{ route('admin.users.show', $c) }}" class="font-bold text-slate-800 hover:text-pink-600 block truncate">{{ $c->name }}</a>
                                    <span class="text-[11px] text-slate-400 block truncate">{{ $c->email }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <span class="font-semibold text-slate-700 block">{{ $c->paid_orders_count }} lunas <span class="text-slate-300 font-normal">dari {{ $c->orders_count }} pesanan</span></span>
                            <span class="text-[11px] text-slate-400">{{ $c->active_websites_count }} kado aktif · {{ $c->generated_websites_count }} total</span>
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap">
                            @if($c->total_spent)
                                <span class="font-extrabold text-slate-800 tabular-nums">{{ $rp($c->total_spent) }}</span>
                            @else
                                <span class="text-slate-300">Belum ada</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <span class="font-semibold text-slate-700 block">{{ $c->created_at?->format('d M Y') }}</span>
                            <span class="text-[11px] text-slate-400">{{ $c->created_at?->diffForHumans() }}</span>
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap">
                            <a href="mailto:{{ $c->email }}" class="text-[11px] font-semibold text-slate-500 hover:text-slate-800 mr-3">Email</a>
                            <a href="{{ route('admin.users.show', $c) }}" class="text-[11px] font-bold bg-pink-50 hover:bg-pink-100 text-pink-600 px-3.5 py-2 rounded-lg transition">Detail</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($customers->hasPages())
        <div class="mt-6">{{ $customers->links() }}</div>
    @endif
@endif
@endsection