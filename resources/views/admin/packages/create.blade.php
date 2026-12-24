@extends('admin.layouts.app')

@section('title', 'Tambah Paket & Harga')

@section('content')
<div class="max-w-2xl mx-auto">
    
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-8 md:p-10">
        <div class="mb-8 border-b border-slate-100 pb-6 flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-rose-500 bg-rose-50 px-3 py-1 rounded-full border border-rose-100">Master Data</span>
                <h1 class="text-2xl font-bold text-slate-900 mt-3">Tambah Paket Harga Baru</h1>
            </div>
            <a href="{{ route('admin.packages.index') }}" class="text-sm text-slate-500 hover:text-slate-800 font-medium">← Kembali</a>
        </div>

        <form action="{{ route('admin.packages.store') }}" method="POST" class="space-y-6">
            @csrf

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-2">Pilih Template Kado</label>
                <select name="template_id" required class="w-full border border-slate-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-rose-500 focus:outline-none bg-white">
                    @foreach($templates ?? [] as $t)
                        <option value="{{ $t->id }}">{{ $t->title }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-2">Nama Paket</label>
                <input type="text" name="name" required placeholder="Contoh: Paket Spesial 30 Hari" class="w-full border border-slate-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-rose-500 focus:outline-none">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Durasi Aktif (Hari)</label>
                    <input type="number" name="duration_days" value="30" required class="w-full border border-slate-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-rose-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Harga (Rp)</label>
                    <input type="number" name="price" value="49000" required class="w-full border border-slate-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-rose-500 focus:outline-none">
                </div>
            </div>

            <div class="pt-6 border-t border-slate-100 flex justify-end gap-3">
                <a href="{{ route('admin.packages.index') }}" class="px-6 py-3 rounded-2xl text-sm font-medium text-slate-500 hover:bg-slate-50">Batal</a>
                <button type="submit" class="bg-rose-500 hover:bg-rose-600 text-white font-semibold px-8 py-3 rounded-2xl shadow-sm shadow-rose-500/20">Simpan Paket ✨</button>
            </div>
        </form>
    </div>

</div>
@endsection