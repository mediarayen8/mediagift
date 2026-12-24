@extends('layouts.admin')

@section('title', 'Edit Metode Pembayaran')
@section('header_title', 'Edit Metode Pembayaran')

@section('header_actions')
    <a href="{{ route('admin.payment-settings.index') }}" class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 md:px-4 py-2 rounded-xl transition">← Kembali</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.payment-settings.update', $setting->id) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.payment-settings._form', ['isEdit' => true, 's' => $setting])
    </form>

    {{-- Hapus (di luar form utama, karena form tidak boleh bersarang) --}}
    <section class="mt-6 bg-white rounded-2xl border border-rose-100 shadow-sm p-5 max-w-3xl">
        <h4 class="text-sm font-extrabold text-slate-800">Hapus metode pembayaran</h4>
        <p class="text-xs text-slate-500 mt-1 leading-relaxed mb-3">Pelanggan tidak akan lagi melihat metode ini saat membayar. Tindakan ini tidak bisa dibatalkan.</p>
        <form method="POST" action="{{ route('admin.payment-settings.destroy', $setting->id) }}"
              onsubmit="return confirm('Hapus metode pembayaran “{{ e($setting->name) }}”?')">
            @csrf @method('DELETE')
            <button type="submit" class="text-xs font-bold text-red-600 bg-red-50 hover:bg-red-100 px-4 py-2.5 rounded-xl transition">Hapus metode</button>
        </form>
    </section>
@endsection