@extends('layouts.admin')

@section('title', 'Pengaturan Pembayaran')
@section('header_title', 'Rekening & Gateway Pembayaran')

@section('header_actions')
    <a href="{{ route('admin.payment-settings.create') }}" class="text-xs font-bold bg-pink-500 hover:bg-pink-600 text-white px-3 md:px-4 py-2 rounded-xl transition shadow-md shadow-pink-200">+ <span class="hidden sm:inline">Metode baru</span><span class="sm:hidden">Baru</span></a>
@endsection

@section('content')
@php $items = $settings ?? collect(); @endphp

@if(session('success'))
    <div role="status" class="mb-4 p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs leading-relaxed">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div role="alert" class="mb-4 p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs leading-relaxed">{{ session('error') }}</div>
@endif

<p class="text-xs text-slate-500 leading-relaxed mb-5">Atur rekening bank atau e-wallet yang menjadi tujuan transfer pelanggan.</p>

@if($items->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm px-6 py-16 text-center">
        <span class="text-4xl block mb-3" aria-hidden="true">💳</span>
        <strong class="text-slate-700 block text-sm">Belum ada metode pembayaran</strong>
        <span class="text-xs text-slate-400 block mb-4">Tambahkan rekening atau e-wallet supaya pelanggan bisa membayar.</span>
        <a href="{{ route('admin.payment-settings.create') }}" class="inline-flex text-xs font-bold bg-pink-500 hover:bg-pink-600 text-white px-5 py-3 rounded-xl transition">+ Metode baru</a>
    </div>
@else
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach($items as $item)
            @php
                $active = (bool) $item->is_active;
                $qr = $item->qr_image_path
                    ? (\Illuminate\Support\Str::startsWith($item->qr_image_path, ['http://', 'https://', '/']) ? $item->qr_image_path : asset('storage/' . $item->qr_image_path))
                    : null;
            @endphp
            <article class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden flex flex-col {{ $active ? '' : 'opacity-75' }}">
                <div class="p-4 sm:p-5 flex-1">
                    <div class="flex items-start gap-3">
                        <div class="w-11 h-11 shrink-0 rounded-2xl bg-pink-50 flex items-center justify-center text-[11px] font-extrabold text-pink-600" aria-hidden="true">{{ strtoupper(mb_substr($item->gateway_code, 0, 3)) }}</div>
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('admin.payment-settings.edit', $item->id) }}" class="font-extrabold text-slate-800 hover:text-pink-600 leading-snug block">{{ $item->name }}</a>
                            <span class="text-[11px] text-slate-400 block truncate">Kode: {{ $item->gateway_code }}</span>
                        </div>
                        <span class="shrink-0 inline-flex items-center gap-1.5 text-[10px] font-bold px-2.5 py-1 rounded-full {{ $active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>{{ $active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-start gap-3">
                        <dl class="min-w-0 flex-1 space-y-2.5 text-xs">
                            <div>
                                <dt class="text-[11px] text-slate-400">Nomor rekening / tujuan</dt>
                                <dd class="text-sm font-extrabold tabular-nums break-all {{ $item->account_number ? 'text-slate-800' : 'text-slate-300' }}">{{ $item->account_number ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] text-slate-400">Atas nama</dt>
                                <dd class="font-semibold {{ $item->account_holder ? 'text-slate-600' : 'text-slate-300' }}">{{ $item->account_holder ?: '—' }}</dd>
                            </div>
                        </dl>
                        @if($qr)
                            <a href="{{ $qr }}" target="_blank" rel="noopener" class="shrink-0" aria-label="Lihat gambar QR {{ $item->name }}">
                                <img src="{{ $qr }}" alt="QR {{ $item->name }}" loading="lazy" class="w-16 h-16 object-contain rounded-xl border border-slate-100 bg-white">
                            </a>
                        @endif
                    </div>
                </div>

                <div class="flex border-t border-slate-100 divide-x divide-slate-100 text-xs font-bold">
                    <a href="{{ route('admin.payment-settings.edit', $item->id) }}" class="flex-1 py-3.5 text-center text-pink-600 hover:bg-pink-50 transition">Edit</a>

                    @if(Route::has('admin.payment-settings.toggle'))
                        <form method="POST" action="{{ route('admin.payment-settings.toggle', $item->id) }}" class="flex-1 flex">
                            @csrf @method('PATCH')
                            <button type="submit" class="flex-1 py-3.5 text-center transition {{ $active ? 'text-amber-600 hover:bg-amber-50' : 'text-emerald-600 hover:bg-emerald-50' }}">{{ $active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('admin.payment-settings.destroy', $item->id) }}" class="flex-1 flex"
                          onsubmit="return confirm('Hapus metode pembayaran {{ e($item->name) }}? Tindakan ini tidak bisa dibatalkan.')">
                        @csrf @method('DELETE')
                        <button type="submit" class="flex-1 py-3.5 text-center text-rose-600 hover:bg-rose-50 transition">Hapus</button>
                    </form>
                </div>
            </article>
        @endforeach
    </div>

    @if($items instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $items->hasPages())
        <div class="mt-6">{{ $items->links() }}</div>
    @endif
@endif
@endsection