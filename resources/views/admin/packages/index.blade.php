@extends('admin.layouts.app')

@section('title', 'Master Paket & Harga')

@section('content')
<div class="max-w-6xl mx-auto">
    
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Master Paket & Harga</h1>
            <p class="text-xs text-slate-400 mt-1">Kelola durasi masa aktif dan nominal harga untuk setiap template kado.</p>
        </div>
        <a href="{{ route('admin.packages.create') }}" class="bg-rose-500 hover:bg-rose-600 text-white text-sm font-semibold px-5 py-3 rounded-2xl shadow-sm shadow-rose-500/20 transition flex items-center gap-2">
            <span>+ Tambah Paket Baru</span>
        </a>
    </div>

    @if(session('success'))
        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 text-emerald-700 text-sm rounded-2xl">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-100 text-slate-400 font-semibold text-xs uppercase tracking-wider">
                        <th class="py-4 px-6">Nama Paket</th>
                        <th class="py-4 px-6">Template Terkait</th>
                        <th class="py-4 px-6">Durasi Aktif</th>
                        <th class="py-4 px-6">Harga</th>
                        <th class="py-4 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($packages ?? [] as $pkg)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-4 px-6 font-bold text-slate-900">{{ $pkg->name }}</td>
                        <td class="py-4 px-6 text-slate-600">{{ $pkg->template->title ?? '-' }}</td>
                        <td class="py-4 px-6 text-slate-500">{{ $pkg->duration_days }} Hari</td>
                        <td class="py-4 px-6 font-bold text-slate-900">Rp {{ number_format($pkg->price, 0, ',', '.') }}</td>
                        <td class="py-4 px-6 text-right"><span class="text-xs text-slate-400 italic">Kelola</span></td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-12 text-center text-slate-400">Belum ada data paket harga.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection