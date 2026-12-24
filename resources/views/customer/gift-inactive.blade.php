@extends('layouts.customer')

@section('title', 'Kado Belum Aktif | GiftSaaS')

@section('content')
<div class="mx-auto w-full max-w-xl px-5 pb-10 pt-8 sm:px-6 sm:pt-12">

    <div class="rounded-3xl bg-white p-5 ring-1 ring-lilac-100 sm:p-8 text-center shadow-sm space-y-6">
        
        <!-- Icon / Ilustrasi Status Pending -->
        <div class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-amber-50 text-amber-600 text-3xl mb-4 ring-1 ring-amber-100">
            ⏳
        </div>

        <div class="space-y-1">
            <h1 class="font-display text-2xl font-semibold tracking-tight text-ink sm:text-3xl">Kado Ini Belum Aktif!</h1>
            <p class="text-xs text-muted leading-relaxed max-w-sm mx-auto">
                Pembuat kado telah membuat tautan ini, namun pembayaran pesanan sedang dalam proses verifikasi oleh admin. Silakan cek kembali beberapa saat lagi ya! ✨
            </p>
        </div>

        <!-- Tombol Aksi -->
        <div class="pt-2">
            <a href="{{ route('home') }}" 
               class="min-h-[48px] flex items-center justify-center w-full rounded-full bg-ink px-6 text-sm font-semibold text-white shadow-lift transition hover:bg-ink/90">
                Buat Kado Digital Sendiri 🎁
            </a>
        </div>

    </div>
</div>
@endsection