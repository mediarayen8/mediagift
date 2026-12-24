@extends('layouts.admin')

@section('title', 'Kategori Kado')
@section('header_title', 'Kategori Kado')

@section('header_actions')
    <a href="{{ route('admin.categories.create') }}" class="text-xs font-bold bg-pink-500 hover:bg-pink-600 text-white px-3 md:px-4 py-2 rounded-xl transition shadow-md shadow-pink-200">+ <span class="hidden sm:inline">Kategori baru</span><span class="sm:hidden">Baru</span></a>
@endsection

@section('content')
@php
    $status = request('status', '');

    $tabs = [
        ['key' => '',         'label' => 'Semua',         'count' => $stats['total'],    'tone' => 'text-slate-800'],
        ['key' => 'aktif',    'label' => 'Tampil',        'count' => $stats['active'],   'tone' => 'text-emerald-600'],
        ['key' => 'nonaktif', 'label' => 'Disembunyikan', 'count' => $stats['inactive'], 'tone' => 'text-slate-500'],
    ];
@endphp

<nav aria-label="Filter status"
     class="-mx-4 sm:-mx-6 md:mx-0 px-4 sm:px-6 md:px-0 mb-4 flex gap-2 overflow-x-auto pb-1 lg:grid lg:grid-cols-3 lg:gap-3 lg:overflow-visible [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
    @foreach($tabs as $tab)
        @php $on = $status === $tab['key']; @endphp
        <a href="{{ route('admin.categories.index', array_filter(['status' => $tab['key'], 'q' => request('q')])) }}"
           @if($on) aria-current="true" @endif
           class="shrink-0 flex items-center gap-2 lg:block rounded-full lg:rounded-2xl border px-4 py-2.5 lg:p-4 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-pink-300
                  {{ $on ? 'border-pink-300 bg-pink-50 ring-2 ring-pink-100' : 'border-slate-200 bg-white hover:border-pink-200 lg:shadow-sm' }}">
            <span class="text-xs font-semibold text-slate-500 whitespace-nowrap">{{ $tab['label'] }}</span>
            <strong class="text-xs lg:text-2xl lg:block lg:mt-1 font-extrabold tabular-nums {{ $tab['tone'] }}">{{ number_format($tab['count']) }}</strong>
        </a>
    @endforeach
</nav>

@if($stats['empty'] > 0)
    <div class="mb-4 p-3.5 bg-amber-50 border border-amber-200 text-amber-800 rounded-2xl text-xs leading-relaxed">
        <strong>{{ $stats['empty'] }}</strong> kategori belum punya templat. Kategori kosong sebaiknya disembunyikan atau dihapus supaya katalog tidak terlihat sepi.
    </div>
@endif

<form method="GET" class="bg-white rounded-2xl border border-slate-100 shadow-sm p-3 sm:p-4 mb-5 grid gap-2 md:grid-cols-[1fr_auto]">
    @if($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif

    <label class="relative block">
        <span class="sr-only">Cari kategori</span>
        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-300 pointer-events-none" aria-hidden="true">🔍</span>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau deskripsi kategori…"
               class="w-full text-sm md:text-xs rounded-xl border border-slate-200 pl-11 pr-4 py-3 md:py-2.5 focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300">
    </label>

    <div class="flex gap-2">
        <button type="submit" class="flex-1 md:flex-none text-sm md:text-xs font-bold bg-pink-500 hover:bg-pink-600 text-white px-6 py-3 md:py-2.5 rounded-xl transition">Cari</button>
        @if(request()->hasAny(['q', 'status']))
            <a href="{{ route('admin.categories.index') }}" class="text-sm md:text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-3 md:py-2.5 rounded-xl transition">Reset</a>
        @endif
    </div>
</form>

@if($categories->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm px-6 py-16 text-center">
        <span class="text-4xl block mb-3" aria-hidden="true">🏷️</span>
        <strong class="text-slate-700 block text-sm">Belum ada kategori yang cocok</strong>
        <span class="text-xs text-slate-400 block mb-4">Ubah filter, atau buat kategori pertama Anda.</span>
        <a href="{{ route('admin.categories.create') }}" class="inline-flex text-xs font-bold bg-pink-500 hover:bg-pink-600 text-white px-5 py-3 rounded-xl transition">+ Kategori baru</a>
    </div>
@else
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach($categories as $c)
            <article class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden flex flex-col {{ $c->is_active ? '' : 'opacity-75' }}">
                <div class="p-4 sm:p-5 flex-1">
                    <div class="flex items-start gap-3">
                        <div class="w-11 h-11 shrink-0 rounded-2xl bg-pink-50 flex items-center justify-center text-xl" aria-hidden="true">{{ $c->icon ?: '🎁' }}</div>
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('admin.categories.edit', $c) }}" class="font-extrabold text-slate-800 hover:text-pink-600 leading-snug block">{{ $c->name }}</a>
                            <span class="text-[11px] text-slate-400 block truncate">{{ $c->slug }}</span>
                        </div>
                        <span class="shrink-0 inline-flex items-center gap-1.5 text-[10px] font-bold px-2.5 py-1 rounded-full {{ $c->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $c->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>{{ $c->is_active ? 'Tampil' : 'Disembunyikan' }}
                        </span>
                    </div>

                    <p class="text-xs text-slate-500 mt-3 line-clamp-2 leading-relaxed">{{ $c->description ?: 'Belum ada deskripsi.' }}</p>

                    <dl class="mt-4 pt-3 border-t border-slate-100 grid grid-cols-2 gap-2 text-center">
                        <div><dt class="text-[11px] text-slate-400">Templat</dt><dd class="text-sm font-extrabold tabular-nums {{ $c->templates_count ? 'text-slate-800' : 'text-amber-600' }}">{{ $c->templates_count }}</dd></div>
                        <div><dt class="text-[11px] text-slate-400">Yang tampil</dt><dd class="text-sm font-extrabold text-slate-800 tabular-nums">{{ $c->active_templates_count }}</dd></div>
                    </dl>
                </div>

                <div class="flex border-t border-slate-100 divide-x divide-slate-100 text-xs font-bold">
                    <a href="{{ route('admin.categories.edit', $c) }}" class="flex-1 py-3.5 text-center text-pink-600 hover:bg-pink-50 transition">Edit</a>
                    @if($c->templates_count > 0 && Route::has('admin.templates.index'))
                        <a href="{{ route('admin.templates.index', ['category_id' => $c->id]) }}" class="flex-1 py-3.5 text-center text-slate-500 hover:bg-slate-50 transition">Templat</a>
                    @endif
                    <form method="POST" action="{{ route('admin.categories.toggle', $c) }}" class="flex-1 flex">
                        @csrf @method('PATCH')
                        <button type="submit" class="flex-1 py-3.5 text-center transition {{ $c->is_active ? 'text-amber-600 hover:bg-amber-50' : 'text-emerald-600 hover:bg-emerald-50' }}">{{ $c->is_active ? 'Sembunyikan' : 'Tampilkan' }}</button>
                    </form>
                </div>
            </article>
        @endforeach
    </div>

    @if($categories->hasPages())
        <div class="mt-6">{{ $categories->links() }}</div>
    @endif
@endif
@endsection