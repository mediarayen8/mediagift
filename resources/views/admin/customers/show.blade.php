@extends('layouts.admin')

@section('title', 'Detail Pelanggan')
@section('header_title', $user->name)

@section('header_actions')
    <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 md:px-4 py-2 rounded-xl transition">← <span class="hidden sm:inline">Kembali</span></a>
@endsection

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $avatars = ['from-pink-400 to-rose-500', 'from-indigo-400 to-violet-500', 'from-emerald-400 to-teal-500', 'from-amber-400 to-orange-500', 'from-sky-400 to-blue-500'];
    $card      = 'bg-white rounded-2xl border border-slate-100 shadow-sm p-5 sm:p-6';
    $cardTitle = 'text-sm font-extrabold text-slate-800 mb-4';
    $dt        = 'text-[11px] font-semibold text-slate-400';
    $btn       = 'inline-flex items-center justify-center gap-2 text-xs font-bold rounded-xl px-4 py-3 min-h-[44px] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-pink-300';
@endphp

{{-- ================= HERO ================= --}}
<section class="rounded-3xl border border-pink-100 bg-gradient-to-br from-pink-50 via-white to-indigo-50 p-5 sm:p-7 mb-6">
    <div class="flex items-center gap-4">
        <div class="w-16 h-16 sm:w-20 sm:h-20 shrink-0 rounded-3xl bg-gradient-to-br {{ $avatars[$user->id % count($avatars)] }} text-white text-2xl sm:text-3xl font-extrabold flex items-center justify-center shadow-md" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</div>
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 leading-tight break-words">{{ $user->name }}</h1>
            <p class="text-sm text-slate-500 break-all">{{ $user->email }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Bergabung {{ $user->created_at?->format('d M Y') }}</p>
        </div>
    </div>

    <dl class="mt-5 grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-3">
        <div class="bg-white/80 backdrop-blur rounded-2xl border border-white p-3.5">
            <dt class="{{ $dt }}">Total belanja</dt>
            <dd class="mt-0.5 text-sm font-extrabold text-slate-800 tabular-nums">{{ $stats['spent'] ? $rp($stats['spent']) : '-' }}</dd>
        </div>
        <div class="bg-white/80 backdrop-blur rounded-2xl border border-white p-3.5">
            <dt class="{{ $dt }}">Pesanan lunas</dt>
            <dd class="mt-0.5 text-sm font-extrabold text-slate-800 tabular-nums">{{ $stats['paid_orders'] }} <span class="text-[11px] font-semibold text-slate-300">dari {{ $stats['orders'] }}</span></dd>
        </div>
        <div class="bg-white/80 backdrop-blur rounded-2xl border border-white p-3.5">
            <dt class="{{ $dt }}">Kado aktif</dt>
            <dd class="mt-0.5 text-sm font-extrabold text-emerald-600 tabular-nums">{{ $stats['active_sites'] }} <span class="text-[11px] font-semibold text-slate-300">dari {{ $stats['sites'] }}</span></dd>
        </div>
        <div class="bg-white/80 backdrop-blur rounded-2xl border border-white p-3.5">
            <dt class="{{ $dt }}">Pesanan terakhir</dt>
            <dd class="mt-0.5 text-sm font-extrabold text-slate-800">{{ $stats['last_order']?->format('d M Y') ?? '-' }}</dd>
            @if($stats['last_order'])<dd class="text-[11px] text-slate-400">{{ $stats['last_order']->diffForHumans() }}</dd>@endif
        </div>
    </dl>

    <div class="mt-4 grid grid-cols-2 sm:flex gap-2">
        <a href="mailto:{{ $user->email }}" class="{{ $btn }} bg-pink-500 hover:bg-pink-600 text-white shadow-md shadow-pink-200">Kirim email</a>
        @if(Route::has('admin.generated-websites.index'))
            <a href="{{ route('admin.generated-websites.index', ['q' => $user->email]) }}" class="{{ $btn }} bg-white border border-slate-200 text-slate-700 hover:bg-slate-50">Semua kado</a>
        @endif
    </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

    <div class="lg:col-span-2 space-y-6 min-w-0">

        {{-- Kado milik pelanggan --}}
        <section class="{{ $card }}">
            <h3 class="{{ $cardTitle }}">Kado digital <span class="text-slate-300 font-semibold">({{ $stats['sites'] }})</span></h3>
            @if($sites->isEmpty())
                <div class="text-center py-8">
                    <span class="text-3xl block mb-2" aria-hidden="true">🎁</span>
                    <p class="text-xs text-slate-400">Pelanggan ini belum membuat kado.</p>
                </div>
            @else
                <ul class="divide-y divide-slate-100 -my-1">
                    @foreach($sites as $site)
                        @php $eff = $site->effective_status; @endphp
                        <li>
                            <a href="{{ route('admin.generated-websites.show', $site) }}" class="flex items-center gap-3 py-3.5 hover:bg-pink-50/40 -mx-2 px-2 rounded-xl transition focus:outline-none focus-visible:ring-2 focus-visible:ring-pink-300">
                                <div class="min-w-0 flex-1">
                                    <strong class="block text-sm text-slate-800 truncate">{{ $site->personalization?->gift_title ?? 'Tanpa judul' }}</strong>
                                    <span class="block text-[11px] text-slate-400 truncate">
                                        {{ $site->template?->title ?? '-' }}
                                        @if($site->personalization?->recipient_name) · untuk {{ $site->personalization->recipient_name }} @endif
                                    </span>
                                    @if($site->expired_at)
                                        <span class="block text-[11px] mt-0.5 {{ $site->expired_at->isPast() ? 'text-rose-500' : 'text-slate-400' }}">
                                            {{ $site->expired_at->isPast() ? 'Berakhir' : 'Aktif sampai' }} {{ $site->expired_at->format('d M Y') }}
                                        </span>
                                    @endif
                                </div>
                                <div class="shrink-0">@include('admin.generated-websites._badge', ['type' => 'site', 'value' => $eff])</div>
                            </a>
                        </li>
                    @endforeach
                </ul>
                @if($stats['sites'] > $sites->count())
                    <p class="text-[11px] text-slate-400 mt-3">Menampilkan {{ $sites->count() }} kado terbaru dari {{ $stats['sites'] }}.</p>
                @endif
            @endif
        </section>

        {{-- Riwayat pesanan --}}
        <section class="{{ $card }}">
            <h3 class="{{ $cardTitle }}">Riwayat pesanan <span class="text-slate-300 font-semibold">({{ $stats['orders'] }})</span></h3>
            @if($orders->isEmpty())
                <div class="text-center py-8">
                    <span class="text-3xl block mb-2" aria-hidden="true">🧾</span>
                    <p class="text-xs text-slate-400">Belum ada pesanan.</p>
                </div>
            @else
                <ul class="divide-y divide-slate-100 -my-1">
                    @foreach($orders as $order)
                        <li class="flex items-center gap-3 py-3.5">
                            <div class="min-w-0 flex-1">
                                <strong class="block text-xs text-slate-800 truncate">{{ $order->order_number }}</strong>
                                <span class="block text-[11px] text-slate-400 truncate">{{ $order->package?->name ?? 'Paket tidak diketahui' }} · {{ $order->created_at?->format('d M Y, H:i') }}</span>
                            </div>
                            <div class="shrink-0 text-right">
                                <strong class="block text-xs text-slate-800 tabular-nums mb-1">{{ $rp($order->total_amount) }}</strong>
                                @include('admin.generated-websites._badge', ['type' => 'order', 'value' => $order->status])
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if($stats['orders'] > $orders->count())
                    <p class="text-[11px] text-slate-400 mt-3">Menampilkan {{ $orders->count() }} pesanan terbaru dari {{ $stats['orders'] }}.</p>
                @endif
            @endif
        </section>
    </div>

    <aside class="space-y-6 min-w-0 lg:sticky lg:top-24">
        <section class="{{ $card }}">
            <h3 class="{{ $cardTitle }}">Informasi akun</h3>
            <dl class="space-y-3 text-xs">
                @php
                    $rows = [
                        'ID'         => '#' . $user->id,
                        'Nama'       => $user->name,
                        'Email'      => $user->email,
                        'Verifikasi' => $user->email_verified_at ? 'Terverifikasi ' . $user->email_verified_at->format('d M Y') : 'Belum diverifikasi',
                        'Bergabung'  => $user->created_at?->format('d M Y, H:i') ?? '-',
                    ];
                @endphp
                @foreach($rows as $k => $v)
                    <div class="flex items-baseline justify-between gap-4">
                        <dt class="text-slate-400 shrink-0">{{ $k }}</dt>
                        <dd class="font-semibold text-slate-700 text-right break-all">{{ $v }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    </aside>
</div>
@endsection