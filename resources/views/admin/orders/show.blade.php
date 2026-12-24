@extends('layouts.admin')

@section('title', 'Detail Pesanan ' . $order->order_number)
@section('header_title', 'Detail Pesanan')

@section('header_actions')
    <a href="{{ route('admin.orders.index') }}"
       class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 md:px-4 py-2 rounded-xl transition flex items-center gap-2">
        <span>←</span> <span class="hidden sm:inline">Semua Pesanan</span>
    </a>
@endsection

@section('content')
@php
    $rp    = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $local = fn ($v) => \Carbon\Carbon::parse($v, $dbTz)->setTimezone($tz)->locale('id');
    $fmt   = fn ($v) => $v ? $local($v)->translatedFormat('d F Y, H:i') : '-';
    $methodLabel = ['qris' => 'QRIS', 'bca' => 'BCA', 'mandiri' => 'Mandiri', 'dana' => 'DANA / GoPay'];
    $siteStatus = ['published' => 'Terbit', 'draft' => 'Draft', 'suspended' => 'Ditangguhkan', 'expired' => 'Kedaluwarsa'];
    $isImage = fn ($path) => preg_match('/\.(png|jpe?g|webp|gif)$/i', (string) $path);
    $needsReview = $order->status === 'waiting_approval';
@endphp

{{-- Kepala pesanan --}}
<div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-5 md:p-6 mb-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Invoice</span>
        <h1 class="text-lg md:text-xl font-extrabold text-slate-800">{{ $order->order_number }}</h1>
        <p class="text-[11px] text-slate-400 mt-0.5">Dibuat {{ $fmt($order->created_at) }}</p>
    </div>
    <div class="flex items-center gap-3">
        @include('admin.orders._status-badge', ['status' => $order->status])
        <strong class="text-xl text-slate-800">{{ $rp($order->total_amount) }}</strong>
    </div>
</div>

<div class="grid gap-4 lg:grid-cols-3">

    {{-- ===== Kolom kiri ===== --}}
    <div class="lg:col-span-2 space-y-4">

        {{-- Rincian --}}
        <section class="bg-white rounded-3xl border border-slate-100 shadow-sm p-5 md:p-6">
            <h2 class="text-sm font-extrabold text-slate-800 mb-4">Rincian Pesanan</h2>
            <dl class="text-xs divide-y divide-slate-50">
                <div class="flex justify-between py-2.5"><dt class="text-slate-500">Templat</dt><dd class="font-semibold text-slate-800 text-right">{{ $order->template }}</dd></div>
                <div class="flex justify-between py-2.5"><dt class="text-slate-500">Paket</dt><dd class="font-semibold text-slate-800 text-right">{{ $order->package ?? '-' }}@if($order->duration_days) <span class="text-slate-400 font-normal">· {{ $order->duration_days }} hari</span>@endif</dd></div>
                <div class="flex justify-between py-2.5"><dt class="text-slate-500">Subtotal</dt><dd class="text-slate-800">{{ $rp($order->subtotal) }}</dd></div>
                <div class="flex justify-between py-2.5"><dt class="text-slate-500">Diskon</dt><dd class="text-emerald-600">− {{ $rp($order->discount) }}</dd></div>
                <div class="flex justify-between py-3"><dt class="font-bold text-slate-800">Total</dt><dd class="font-extrabold text-slate-800 text-sm">{{ $rp($order->total_amount) }}</dd></div>
            </dl>
        </section>

        {{-- Pembayaran --}}
        <section class="bg-white rounded-3xl border border-slate-100 shadow-sm p-5 md:p-6">
            <h2 class="text-sm font-extrabold text-slate-800 mb-4">Pembayaran</h2>

            @forelse($payments as $p)
                <div class="rounded-2xl border border-slate-100 p-4 {{ $loop->last ? '' : 'mb-3' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="font-bold text-slate-800">{{ $methodLabel[$p->payment_method] ?? strtoupper($p->payment_method) }}</span>
                        <span class="text-[11px] text-slate-400">Status: <strong class="text-slate-600">{{ $p->status }}</strong> · {{ $p->payment_status }}</span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">Dibuat {{ $fmt($p->created_at) }} · Dibayar {{ $fmt($p->paid_at) }}</p>

                    @if($p->payment_proof)
                        <div class="mt-3">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-2">Bukti Pembayaran</span>
                            @if($isImage($p->payment_proof))
                                <a href="{{ asset('storage/' . $p->payment_proof) }}" target="_blank" rel="noopener">
                                    <img src="{{ asset('storage/' . $p->payment_proof) }}" alt="Bukti pembayaran" loading="lazy"
                                         class="max-h-72 rounded-xl border border-slate-100 object-contain bg-slate-50">
                                </a>
                            @else
                                <a href="{{ asset('storage/' . $p->payment_proof) }}" target="_blank" rel="noopener" class="text-xs font-bold text-pink-600 hover:text-pink-700">Buka berkas bukti →</a>
                            @endif
                        </div>
                    @else
                        <p class="mt-3 text-[11px] text-amber-700 bg-amber-50 rounded-xl px-3 py-2">Belum ada bukti pembayaran yang diunggah.</p>
                    @endif
                </div>
            @empty
                <p class="text-xs text-slate-400 py-4 text-center">Belum ada data pembayaran untuk pesanan ini.</p>
            @endforelse
        </section>

        {{-- Personalisasi --}}
        @if($personalization)
            <section class="bg-white rounded-3xl border border-slate-100 shadow-sm p-5 md:p-6">
                <h2 class="text-sm font-extrabold text-slate-800 mb-4">Isi Kado</h2>
                <dl class="text-xs divide-y divide-slate-50">
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Judul</dt><dd class="font-semibold text-slate-800 text-right">{{ $personalization->gift_title }}</dd></div>
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Pengirim</dt><dd class="text-slate-800 text-right">{{ $personalization->sender_name }}</dd></div>
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Penerima</dt><dd class="text-slate-800 text-right">{{ $personalization->recipient_name }}</dd></div>
                    @if(!empty($config['whatsapp_number']))
                        <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">WhatsApp</dt><dd class="text-slate-800 text-right">{{ $config['whatsapp_number'] }}</dd></div>
                    @endif
                </dl>
                @if($personalization->message_content)
                    <div class="mt-3 text-xs text-slate-600 bg-slate-50 rounded-2xl p-4 whitespace-pre-line">{{ $personalization->message_content }}</div>
                @endif
            </section>
        @endif
    </div>

    {{-- ===== Kolom kanan ===== --}}
    <div class="space-y-4">

        {{-- Tindakan --}}
        <section class="bg-white rounded-3xl border {{ $needsReview ? 'border-amber-200' : 'border-slate-100' }} shadow-sm p-5">
            <h2 class="text-sm font-extrabold text-slate-800 mb-3">Tindakan</h2>
            @if($needsReview && Route::has('admin.order.approve'))
                <p class="text-[11px] text-slate-500 mb-3">Pelanggan sudah mengirim bukti bayar. Periksa bukti, lalu putuskan.</p>
                <div class="grid grid-cols-2 gap-2">
                    <form method="POST" action="{{ route('admin.order.approve', $order->id) }}"
                          onsubmit="return confirm('Setujui pembayaran {{ $order->order_number }} sebesar {{ $rp($order->total_amount) }}?')">
                        @csrf
                        <button type="submit" class="w-full text-xs font-bold text-white bg-emerald-500 hover:bg-emerald-600 rounded-xl py-2.5 transition">✓ Setujui</button>
                    </form>
                    <form method="POST" action="{{ route('admin.order.reject', $order->id) }}"
                          onsubmit="return confirm('Tolak pembayaran {{ $order->order_number }}?')">
                        @csrf
                        <button type="submit" class="w-full text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-xl py-2.5 transition">✕ Tolak</button>
                    </form>
                </div>
            @elseif($order->status === 'paid')
                <p class="text-xs text-emerald-700 bg-emerald-50 rounded-xl px-3 py-2.5">✓ Pesanan sudah lunas. Tidak ada tindakan yang diperlukan.</p>
            @elseif($order->status === 'pending')
                <p class="text-xs text-slate-500 bg-slate-50 rounded-xl px-3 py-2.5">⏳ Menunggu pelanggan membayar dan mengunggah bukti.</p>
            @else
                <p class="text-xs text-slate-500 bg-slate-50 rounded-xl px-3 py-2.5">Tidak ada tindakan untuk status ini.</p>
            @endif
        </section>

        {{-- Pelanggan --}}
        <section class="bg-white rounded-3xl border border-slate-100 shadow-sm p-5">
            <h2 class="text-sm font-extrabold text-slate-800 mb-3">Pelanggan</h2>
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-pink-100 text-pink-700 font-bold flex items-center justify-center text-sm">{{ mb_strtoupper(mb_substr($order->customer, 0, 1)) }}</div>
                <div class="min-w-0">
                    <strong class="text-xs text-slate-800 block truncate">{{ $order->customer }}</strong>
                    <span class="text-[11px] text-slate-400 block truncate">{{ $order->customer_email }}</span>
                </div>
            </div>
            @if(Route::has('admin.users.edit'))
                <a href="{{ route('admin.users.edit', $order->user_id) }}" class="mt-3 block text-center text-[11px] font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl py-2 transition">Lihat pelanggan</a>
            @endif
        </section>

        {{-- Website --}}
        <section class="bg-white rounded-3xl border border-slate-100 shadow-sm p-5">
            <h2 class="text-sm font-extrabold text-slate-800 mb-3">Website Kado</h2>
            @if($website)
                <dl class="text-xs divide-y divide-slate-50">
                    <div class="flex justify-between gap-3 py-2"><dt class="text-slate-500">Alamat</dt><dd class="font-semibold text-slate-800 truncate">{{ $website->slug }}</dd></div>
                    <div class="flex justify-between gap-3 py-2"><dt class="text-slate-500">Status</dt><dd class="font-semibold text-slate-800">{{ $siteStatus[$website->status] ?? $website->status }}</dd></div>
                    <div class="flex justify-between gap-3 py-2"><dt class="text-slate-500">Berakhir</dt><dd class="text-slate-800 text-right">{{ $fmt($website->expired_at) }}</dd></div>
                </dl>
                <div class="mt-3 grid gap-2">
                    @if(Route::has('gift.show'))
                        <a href="{{ route('gift.show', $website->slug) }}" target="_blank" rel="noopener" class="text-center text-[11px] font-bold text-pink-600 bg-pink-50 hover:bg-pink-100 rounded-xl py-2 transition">Buka website ↗</a>
                    @endif
                    @if(Route::has('admin.generated-websites.edit'))
                        <a href="{{ route('admin.generated-websites.edit', $website->id) }}" class="text-center text-[11px] font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl py-2 transition">Kelola website</a>
                    @endif
                </div>
            @else
                <p class="text-xs text-slate-400">Belum ada website yang terhubung dengan pesanan ini.</p>
            @endif
        </section>

        {{-- Riwayat --}}
        <section class="bg-white rounded-3xl border border-slate-100 shadow-sm p-5">
            <h2 class="text-sm font-extrabold text-slate-800 mb-3">Riwayat</h2>
            <ol class="text-xs space-y-3 border-l-2 border-slate-100 pl-4">
                <li class="relative"><span class="absolute -left-[1.4rem] top-1 w-2.5 h-2.5 rounded-full bg-slate-300"></span><strong class="text-slate-700 block">Pesanan dibuat</strong><span class="text-[11px] text-slate-400">{{ $fmt($order->created_at) }}</span></li>
                <li class="relative"><span class="absolute -left-[1.4rem] top-1 w-2.5 h-2.5 rounded-full bg-pink-400"></span><strong class="text-slate-700 block">Terakhir diperbarui</strong><span class="text-[11px] text-slate-400">{{ $fmt($order->updated_at) }}</span></li>
            </ol>
        </section>
    </div>
</div>
@endsection