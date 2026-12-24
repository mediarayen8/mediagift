@extends('layouts.admin')

@section('title', 'Templat Kado')
@section('header_title', 'Templat Kado')

@section('header_actions')
    <a href="{{ route('admin.templates.create') }}" class="text-xs font-bold bg-pink-500 hover:bg-pink-600 text-white px-3 md:px-4 py-2 rounded-xl transition shadow-md shadow-pink-200">+ <span class="hidden sm:inline">Templat baru</span><span class="sm:hidden">Baru</span></a>
@endsection

@section('content')
@php
    $status = request('status', '');
    $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');

    $tabs = [
        ['key' => '',         'label' => 'Semua',    'count' => $stats['total'],    'tone' => 'text-slate-800'],
        ['key' => 'aktif',    'label' => 'Tampil',   'count' => $stats['active'],   'tone' => 'text-emerald-600'],
        ['key' => 'nonaktif', 'label' => 'Disembunyikan', 'count' => $stats['inactive'], 'tone' => 'text-slate-500'],
    ];
@endphp

<nav aria-label="Filter status"
     class="-mx-4 sm:-mx-6 md:mx-0 px-4 sm:px-6 md:px-0 mb-4 flex gap-2 overflow-x-auto pb-1 lg:grid lg:grid-cols-3 lg:gap-3 lg:overflow-visible [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
    @foreach($tabs as $tab)
        @php $on = $status === $tab['key']; @endphp
        <a href="{{ route('admin.templates.index', array_filter(['status' => $tab['key'], 'category_id' => request('category_id')])) }}"
           @if($on) aria-current="true" @endif
           class="shrink-0 flex items-center gap-2 lg:block rounded-full lg:rounded-2xl border px-4 py-2.5 lg:p-4 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-pink-300
                  {{ $on ? 'border-pink-300 bg-pink-50 ring-2 ring-pink-100' : 'border-slate-200 bg-white hover:border-pink-200 lg:shadow-sm' }}">
            <span class="text-xs font-semibold text-slate-500 whitespace-nowrap">{{ $tab['label'] }}</span>
            <strong class="text-xs lg:text-2xl lg:block lg:mt-1 font-extrabold tabular-nums {{ $tab['tone'] }}">{{ number_format($tab['count']) }}</strong>
        </a>
    @endforeach
</nav>

<form method="GET" class="bg-white rounded-2xl border border-slate-100 shadow-sm p-3 sm:p-4 mb-5 grid gap-2 md:grid-cols-[1fr_14rem_auto]">
    @if($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif

    <label class="relative block">
        <span class="sr-only">Cari templat</span>
        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-300 pointer-events-none" aria-hidden="true">🔍</span>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau deskripsi templat…"
               class="w-full text-sm md:text-xs rounded-xl border border-slate-200 pl-11 pr-4 py-3 md:py-2.5 focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300">
    </label>

    <select name="category_id" aria-label="Filter kategori"
            class="text-sm md:text-xs rounded-xl border border-slate-200 px-3 py-3 md:py-2.5 bg-white focus:outline-none focus:ring-2 focus:ring-pink-200">
        <option value="">Semua kategori</option>
        @foreach($categories as $cat)
            <option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>{{ $cat->name }}</option>
        @endforeach
    </select>

    <div class="flex gap-2">
        <button type="submit" class="flex-1 md:flex-none text-sm md:text-xs font-bold bg-pink-500 hover:bg-pink-600 text-white px-6 py-3 md:py-2.5 rounded-xl transition">Cari</button>
        @if(request()->hasAny(['q', 'status', 'category_id']))
            <a href="{{ route('admin.templates.index') }}" class="text-sm md:text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-3 md:py-2.5 rounded-xl transition">Reset</a>
        @endif
    </div>
</form>

@if($templates->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm px-6 py-16 text-center">
        <span class="text-4xl block mb-3" aria-hidden="true">📦</span>
        <strong class="text-slate-700 block text-sm">Belum ada templat yang cocok</strong>
        <span class="text-xs text-slate-400 block mb-4">Ubah filter, atau buat templat pertama Anda.</span>
        <a href="{{ route('admin.templates.create') }}" class="inline-flex text-xs font-bold bg-pink-500 hover:bg-pink-600 text-white px-5 py-3 rounded-xl transition">+ Templat baru</a>
    </div>
@else
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach($templates as $t)
            @php
                $img = $t->preview_url;
                $price = $t->min_price === null ? null
                    : ($t->min_price == $t->max_price ? $rp($t->min_price) : $rp($t->min_price) . ' – ' . $rp($t->max_price));
                $demo = $t->demo_url ? (str_starts_with($t->demo_url, '/') ? url($t->demo_url) : $t->demo_url) : null;

                // Diskon
                $discActive     = $t->hasActiveDiscount();
                $discConfigured = filled($t->discount_type) && $t->discount_value > 0;
                $minAfter       = ($discActive && $t->min_price !== null)
                                    ? (float) $t->min_price - $t->discountFor((float) $t->min_price)
                                    : null;
            @endphp
            <article class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden flex flex-col">
                <a href="{{ route('admin.templates.edit', $t) }}" class="relative block aspect-[16/10] bg-gradient-to-br from-pink-100 via-rose-50 to-indigo-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-pink-300">
                    @if($img)
                        <img src="{{ $img }}" alt="Pratinjau {{ $t->title }}" loading="lazy" class="absolute inset-0 w-full h-full object-cover {{ $t->is_active ? '' : 'grayscale opacity-70' }}">
                    @else
                        <span class="absolute inset-0 flex items-center justify-center text-5xl select-none" aria-hidden="true">🎁</span>
                    @endif
                    <span class="absolute top-3 left-3 text-[10px] font-bold px-2.5 py-1 rounded-full bg-white/90 backdrop-blur text-slate-600 shadow-sm">{{ $t->category?->name ?? 'Tanpa kategori' }}</span>
                    <span class="absolute top-3 right-3 inline-flex items-center gap-1.5 text-[10px] font-bold px-2.5 py-1 rounded-full shadow-sm {{ $t->is_active ? 'bg-emerald-500 text-white' : 'bg-slate-700 text-white' }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-white/90"></span>{{ $t->is_active ? 'Tampil' : 'Disembunyikan' }}
                    </span>
                    @if($discActive)
                        <span class="absolute bottom-3 left-3 text-[11px] font-extrabold px-2.5 py-1 rounded-full bg-rose-500 text-white shadow-sm">Diskon {{ $t->discount_label }}</span>
                    @endif
                </a>

                <div class="p-4 sm:p-5 flex-1 flex flex-col">
                    <a href="{{ route('admin.templates.edit', $t) }}" class="font-extrabold text-slate-800 hover:text-pink-600 leading-snug">{{ $t->title }}</a>
                    <span class="text-[11px] text-slate-400 truncate">{{ $t->slug }}</span>
                    <p class="text-xs text-slate-500 mt-2 line-clamp-2 leading-relaxed">{{ $t->description ?: 'Belum ada deskripsi.' }}</p>

                    <p class="mt-3 text-sm font-extrabold {{ $price ? 'text-slate-800' : 'text-amber-600' }} tabular-nums">
                        {{ $price ?? 'Belum ada paket harga' }}
                    </p>

                    @if($discActive && $minAfter !== null)
                        <p class="text-[11px] font-semibold text-rose-600 tabular-nums">Mulai {{ $rp($minAfter) }} setelah diskon</p>
                    @elseif($discConfigured && ! $discActive)
                        <p class="text-[11px] text-slate-400">Diskon {{ $t->discount_type === 'percent' ? $t->discount_value . '%' : $rp($t->discount_value) }} sedang tidak berlaku (terjadwal atau sudah berakhir)</p>
                    @endif

                    <dl class="mt-3 grid grid-cols-3 gap-2 text-center mt-auto pt-3 border-t border-slate-100">
                        <div><dt class="text-[11px] text-slate-400">Paket</dt><dd class="text-sm font-extrabold text-slate-800 tabular-nums">{{ $t->packages_count }}</dd></div>
                        <div><dt class="text-[11px] text-slate-400">Terjual</dt><dd class="text-sm font-extrabold text-slate-800 tabular-nums">{{ $t->paid_orders_count }}</dd></div>
                        <div><dt class="text-[11px] text-slate-400">Kado</dt><dd class="text-sm font-extrabold text-slate-800 tabular-nums">{{ $t->generated_websites_count }}</dd></div>
                    </dl>
                </div>

                <div class="flex border-t border-slate-100 divide-x divide-slate-100 text-xs font-bold">
                    <a href="{{ route('admin.templates.edit', $t) }}" class="flex-1 py-3.5 text-center text-pink-600 hover:bg-pink-50 transition">Edit</a>
                    @if($demo)
                        <a href="{{ $demo }}" target="_blank" rel="noopener" class="flex-1 py-3.5 text-center text-slate-500 hover:bg-slate-50 transition">Demo</a>
                    @endif
                    <form method="POST" action="{{ route('admin.templates.toggle', $t) }}" class="flex-1 flex">
                        @csrf @method('PATCH')
                        <button type="submit" class="flex-1 py-3.5 text-center transition {{ $t->is_active ? 'text-amber-600 hover:bg-amber-50' : 'text-emerald-600 hover:bg-emerald-50' }}">{{ $t->is_active ? 'Sembunyikan' : 'Tampilkan' }}</button>
                    </form>
                </div>
            </article>
        @endforeach
    </div>

    @if($templates->hasPages())
        <div class="mt-6">{{ $templates->links() }}</div>
    @endif
@endif
@endsection