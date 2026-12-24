@extends('layouts.admin')

@section('title', 'Kado Digital Aktif')
@section('header_title', 'Kado Digital Aktif')

@section('content')
@php
    $current = request('status', '');

    $tabs = [
        ['key' => '',          'label' => 'Semua',        'count' => $stats['total'],     'tone' => 'text-slate-800'],
        ['key' => 'published', 'label' => 'Aktif',        'count' => $stats['published'], 'tone' => 'text-emerald-600'],
        ['key' => 'draft',     'label' => 'Draf',         'count' => $stats['draft'],     'tone' => 'text-slate-500'],
        ['key' => 'suspended', 'label' => 'Ditangguhkan', 'count' => $stats['suspended'], 'tone' => 'text-amber-600'],
        ['key' => 'expired',   'label' => 'Kedaluwarsa',  'count' => $stats['expired'],   'tone' => 'text-rose-600'],
    ];

    $avatarTone = [
        'published' => 'from-emerald-400 to-teal-500',
        'draft'     => 'from-slate-300 to-slate-400',
        'suspended' => 'from-amber-400 to-orange-500',
        'expired'   => 'from-rose-400 to-pink-500',
    ];

    // Teks & warna sisa masa aktif
    $expiry = function ($date) {
        if (! $date) {
            return ['Belum dimulai', 'text-slate-400'];
        }
        $left = (int) ceil(($date->timestamp - now()->timestamp) / 86400);
        if ($date->isPast()) {
            $n = abs($left);
            return [$n > 0 ? "Berakhir {$n} hari lalu" : 'Berakhir hari ini', 'text-rose-600'];
        }
        if ($left <= 0) {
            return ['Berakhir hari ini', 'text-amber-600'];
        }
        return ["Sisa {$left} hari", $left <= 3 ? 'text-amber-600' : 'text-emerald-600'];
    };
@endphp

{{-- Filter status: chip yang bisa digeser di HP, kartu besar di layar lebar --}}
<nav aria-label="Filter status"
     class="-mx-4 sm:-mx-6 md:mx-0 px-4 sm:px-6 md:px-0 mb-4 flex gap-2 overflow-x-auto pb-1 lg:grid lg:grid-cols-5 lg:gap-3 lg:overflow-visible [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
    @foreach($tabs as $tab)
        @php $on = $current === $tab['key'] && ! request('expiring'); @endphp
        <a href="{{ route('admin.generated-websites.index', $tab['key'] ? ['status' => $tab['key']] : []) }}"
           @if($on) aria-current="true" @endif
           class="shrink-0 flex items-center gap-2 lg:block rounded-full lg:rounded-2xl border px-4 py-2.5 lg:p-4 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-pink-300
                  {{ $on ? 'border-pink-300 bg-pink-50 ring-2 ring-pink-100' : 'border-slate-200 bg-white hover:border-pink-200 lg:shadow-sm' }}">
            <span class="text-xs font-semibold text-slate-500 whitespace-nowrap">{{ $tab['label'] }}</span>
            <strong class="text-xs lg:text-2xl lg:block lg:mt-1 font-extrabold tabular-nums {{ $tab['tone'] }}">{{ number_format($tab['count']) }}</strong>
        </a>
    @endforeach
</nav>

@if($stats['expiring'] > 0)
    <a href="{{ route('admin.generated-websites.index', ['expiring' => 1]) }}"
       class="mb-4 flex items-center gap-3 p-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-2xl text-xs font-semibold hover:bg-amber-100 transition">
        <span class="text-lg" aria-hidden="true">⏳</span>
        <span class="flex-1 leading-snug">{{ $stats['expiring'] }} kado akan kedaluwarsa dalam 3 hari ke depan.</span>
        <span class="underline shrink-0">Lihat</span>
    </a>
@endif

{{-- Pencarian --}}
<form method="GET" class="bg-white rounded-2xl border border-slate-100 shadow-sm p-3 sm:p-4 mb-4 grid gap-2 md:grid-cols-[1fr_14rem_auto]">
    @if($current !== '')<input type="hidden" name="status" value="{{ $current }}">@endif
    @if(request('expiring'))<input type="hidden" name="expiring" value="1">@endif

    <label class="relative block">
        <span class="sr-only">Cari kado</span>
        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-300 pointer-events-none" aria-hidden="true">🔍</span>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari judul, penerima, atau pelanggan…"
               class="w-full text-sm md:text-xs rounded-xl border border-slate-200 pl-11 pr-4 py-3 md:py-2.5 focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300">
    </label>

    <select name="template_id" aria-label="Filter templat"
            class="text-sm md:text-xs rounded-xl border border-slate-200 px-3 py-3 md:py-2.5 bg-white focus:outline-none focus:ring-2 focus:ring-pink-200">
        <option value="">Semua templat</option>
        @foreach($templates as $template)
            <option value="{{ $template->id }}" @selected((string) request('template_id') === (string) $template->id)>{{ $template->title }}</option>
        @endforeach
    </select>

    <div class="flex gap-2">
        <button type="submit" class="flex-1 md:flex-none text-sm md:text-xs font-bold bg-pink-500 hover:bg-pink-600 text-white px-6 py-3 md:py-2.5 rounded-xl transition">Cari</button>
        @if(request()->hasAny(['q', 'status', 'template_id', 'expiring']))
            <a href="{{ route('admin.generated-websites.index') }}" class="text-sm md:text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-3 md:py-2.5 rounded-xl transition">Reset</a>
        @endif
    </div>
</form>

<p class="text-[11px] text-slate-400 mb-3 px-1">
    @if($websites->total() > 0)
        Menampilkan {{ $websites->firstItem() }}–{{ $websites->lastItem() }} dari {{ $websites->total() }} kado
    @endif
</p>

@if($websites->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm px-6 py-16 text-center">
        <span class="text-4xl block mb-3" aria-hidden="true">🎁</span>
        <strong class="text-slate-700 block text-sm">Tidak ada kado yang cocok</strong>
        <span class="text-xs text-slate-400">Coba ubah kata kunci atau filter status.</span>
    </div>
@else

    {{-- ===== HP & tablet: daftar kartu ===== --}}
    <div class="lg:hidden space-y-3">
        @foreach($websites as $site)
            @php
                $effective = $site->effective_status;
                $p = $site->personalization;
                $initial = mb_strtoupper(mb_substr($p?->recipient_name ?: $site->slug, 0, 1));
                [$expText, $expTone] = $expiry($site->expired_at);
            @endphp
            <article class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <a href="{{ route('admin.generated-websites.show', $site) }}" class="flex items-start gap-3 p-4 focus:outline-none focus-visible:bg-pink-50/50">
                    <div class="w-11 h-11 shrink-0 rounded-2xl bg-gradient-to-br {{ $avatarTone[$effective] ?? $avatarTone['draft'] }} text-white font-extrabold flex items-center justify-center text-base shadow-sm" aria-hidden="true">{{ $initial }}</div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <h4 class="font-extrabold text-slate-800 text-sm leading-snug line-clamp-2">{{ $p?->gift_title ?? 'Tanpa judul' }}</h4>
                            <div class="shrink-0">@include('admin.generated-websites._badge', ['type' => 'site', 'value' => $effective])</div>
                        </div>
                        <p class="text-[11px] text-slate-400 truncate mt-1">{{ $site->template?->title ?? '-' }} · {{ $site->slug }}</p>
                    </div>
                </a>

                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 px-4 pb-4 text-xs">
                    <div class="min-w-0">
                        <dt class="text-[11px] text-slate-400">Untuk</dt>
                        <dd class="font-semibold text-slate-700 truncate">{{ $p?->recipient_name ?? '-' }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[11px] text-slate-400">Pelanggan</dt>
                        <dd class="font-semibold text-slate-700 truncate">{{ $site->user?->name ?? '-' }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[11px] text-slate-400">Masa aktif</dt>
                        <dd class="font-semibold {{ $expTone }}">{{ $expText }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[11px] text-slate-400 mb-0.5">Pembayaran</dt>
                        <dd>
                            @if($site->order)
                                @include('admin.generated-websites._badge', ['type' => 'order', 'value' => $site->order->status])
                            @else
                                <span class="text-slate-300">Tanpa pesanan</span>
                            @endif
                        </dd>
                    </div>
                </dl>

                <div class="flex border-t border-slate-100 divide-x divide-slate-100 text-xs font-bold">
                    @if($effective === 'published')
                        <a href="{{ $site->public_url }}" target="_blank" rel="noopener" class="flex-1 py-3.5 text-center text-slate-500 hover:bg-slate-50 transition">Buka kado</a>
                    @endif
                    <a href="{{ route('admin.generated-websites.show', $site) }}" class="flex-1 py-3.5 text-center text-pink-600 hover:bg-pink-50 transition">Kelola</a>
                </div>
            </article>
        @endforeach
    </div>

    {{-- ===== Layar lebar: tabel ===== --}}
    <div class="hidden lg:block bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50/80 text-slate-400 text-[11px] font-bold">
                <tr>
                    <th scope="col" class="px-5 py-3.5">Kado</th>
                    <th scope="col" class="px-5 py-3.5">Untuk</th>
                    <th scope="col" class="px-5 py-3.5">Status</th>
                    <th scope="col" class="px-5 py-3.5">Masa aktif</th>
                    <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($websites as $site)
                    @php
                        $effective = $site->effective_status;
                        $p = $site->personalization;
                        $initial = mb_strtoupper(mb_substr($p?->recipient_name ?: $site->slug, 0, 1));
                        [$expText, $expTone] = $expiry($site->expired_at);
                    @endphp
                    <tr class="hover:bg-pink-50/30 transition">
                        <td class="px-5 py-4 max-w-[16rem]">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 shrink-0 rounded-xl bg-gradient-to-br {{ $avatarTone[$effective] ?? $avatarTone['draft'] }} text-white font-extrabold flex items-center justify-center shadow-sm" aria-hidden="true">{{ $initial }}</div>
                                <div class="min-w-0">
                                    <a href="{{ route('admin.generated-websites.show', $site) }}" class="font-bold text-slate-800 hover:text-pink-600 block truncate">{{ $p?->gift_title ?? 'Tanpa judul' }}</a>
                                    <span class="text-[11px] text-slate-400 block truncate">{{ $site->template?->title ?? '-' }} · {{ $site->slug }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4 max-w-[12rem]">
                            <span class="font-semibold text-slate-700 block truncate">
                                @if($p) {{ $p->sender_name }} <span class="text-slate-300">→</span> {{ $p->recipient_name }} @else - @endif
                            </span>
                            <span class="text-[11px] text-slate-400 block truncate">{{ $site->user?->name ?? '-' }} · {{ $site->user?->email }}</span>
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex flex-col items-start gap-1.5">
                                @include('admin.generated-websites._badge', ['type' => 'site', 'value' => $effective])
                                @if($site->order)
                                    @include('admin.generated-websites._badge', ['type' => 'order', 'value' => $site->order->status])
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <span class="font-semibold block {{ $expTone }}">{{ $expText }}</span>
                            @if($site->expired_at)
                                <span class="text-[11px] text-slate-400">{{ $site->expired_at->format('d M Y') }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap">
                            @if($effective === 'published')
                                <a href="{{ $site->public_url }}" target="_blank" rel="noopener" class="text-[11px] font-semibold text-slate-500 hover:text-slate-800 mr-3">Buka</a>
                            @endif
                            <a href="{{ route('admin.generated-websites.show', $site) }}" class="text-[11px] font-bold bg-pink-50 hover:bg-pink-100 text-pink-600 px-3.5 py-2 rounded-lg transition">Kelola</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($websites->hasPages())
        <div class="mt-6">{{ $websites->links() }}</div>
    @endif
@endif
@endsection