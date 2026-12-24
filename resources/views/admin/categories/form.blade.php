@extends('layouts.admin')

@php
    $isEdit = $category->exists;
    $iconPresets = ['🎂', '💌', '💞', '💘', '🌹', '🥺', '🎓', '🎉', '👶', '🤝', '🌙', '🎁'];
@endphp

@section('title', $isEdit ? 'Edit Kategori' : 'Kategori Baru')
@section('header_title', $isEdit ? 'Edit Kategori' : 'Kategori Baru')

@section('header_actions')
    <a href="{{ route('admin.categories.index') }}" class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 md:px-4 py-2 rounded-xl transition">← Kembali</a>
@endsection

@section('content')
    <form method="POST" action="{{ $isEdit ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="grid gap-5 lg:grid-cols-[1fr_20rem] items-start">

            <div class="space-y-5">
                <section class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 space-y-4">
                    <div>
                        <label for="name" class="text-xs font-bold text-slate-700 block mb-1.5">Nama kategori</label>
                        <input id="name" type="text" name="name" required maxlength="255" value="{{ old('name', $category->name) }}"
                               placeholder="Contoh: Ulang Tahun"
                               class="w-full text-sm rounded-xl border border-slate-200 px-4 py-3 focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300">
                    </div>

                    <div>
                        <label for="slug" class="text-xs font-bold text-slate-700 block mb-1.5">Slug</label>
                        <input id="slug" type="text" name="slug" maxlength="255" value="{{ old('slug', $category->slug) }}"
                               placeholder="terisi otomatis dari nama"
                               class="w-full text-sm font-mono rounded-xl border border-slate-200 px-4 py-3 focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300">
                        <p class="text-[11px] text-slate-400 mt-1.5">
                            Dipakai di alamat web kategori.
                            @if($isEdit)<strong class="text-amber-600">Mengubah slug bisa memutus tautan lama yang sudah dibagikan.</strong>@else Boleh dibiarkan kosong.@endif
                        </p>
                    </div>

                    <div>
                        <label for="description" class="text-xs font-bold text-slate-700 block mb-1.5">Deskripsi</label>
                        <textarea id="description" name="description" rows="3" maxlength="1000"
                                  placeholder="Satu kalimat singkat yang menjelaskan kategori ini ke pelanggan."
                                  class="w-full text-sm rounded-xl border border-slate-200 px-4 py-3 leading-relaxed focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300">{{ old('description', $category->description) }}</textarea>
                    </div>

                    <div>
                        <label for="icon" class="text-xs font-bold text-slate-700 block mb-1.5">Ikon (emoji)</label>
                        <input id="icon" type="text" name="icon" maxlength="16" value="{{ old('icon', $category->icon) }}" placeholder="🎂"
                               class="w-24 text-xl text-center rounded-xl border border-slate-200 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300">
                        <div class="flex flex-wrap gap-1.5 mt-2">
                            @foreach($iconPresets as $emoji)
                                <button type="button" data-icon="{{ $emoji }}" class="w-9 h-9 text-lg rounded-xl bg-slate-50 hover:bg-pink-50 transition" aria-label="Pakai ikon {{ $emoji }}">{{ $emoji }}</button>
                            @endforeach
                        </div>
                    </div>
                </section>
            </div>

            <aside class="space-y-4 lg:sticky lg:top-24">
                <section class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
                    <span class="text-[11px] font-semibold text-slate-400 block mb-3">Pratinjau</span>
                    <div class="flex items-center gap-3">
                        <div id="pvIcon" class="w-11 h-11 shrink-0 rounded-2xl bg-pink-50 flex items-center justify-center text-xl">🎁</div>
                        <div class="min-w-0">
                            <strong id="pvName" class="text-sm font-extrabold text-slate-800 block leading-snug truncate">Nama kategori</strong>
                            <span id="pvSlug" class="text-[11px] text-slate-400 block truncate">slug-kategori</span>
                        </div>
                    </div>
                    <p id="pvDesc" class="text-xs text-slate-500 mt-3 leading-relaxed">Belum ada deskripsi.</p>
                </section>

                <section class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
                    <input type="hidden" name="is_active" value="0">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" class="mt-0.5 w-4 h-4 rounded border-slate-300 text-pink-500 focus:ring-pink-300" @checked(old('is_active', $category->is_active))>
                        <span class="text-xs text-slate-600 leading-relaxed">
                            <strong class="text-slate-800 block">Tampilkan di katalog</strong>
                            Matikan untuk menyembunyikan kategori dari pelanggan.
                        </span>
                    </label>
                </section>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 text-sm font-bold bg-pink-500 hover:bg-pink-600 text-white px-6 py-3.5 rounded-xl transition shadow-md shadow-pink-200">{{ $isEdit ? 'Simpan perubahan' : 'Simpan kategori' }}</button>
                    <a href="{{ route('admin.categories.index') }}" class="text-sm font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-5 py-3.5 rounded-xl transition">Batal</a>
                </div>
            </aside>
        </div>
    </form>

    {{-- Hapus (di luar form utama, karena form tidak boleh bersarang) --}}
    @if($isEdit)
        <section class="mt-6 bg-white rounded-2xl border border-rose-100 shadow-sm p-5 max-w-3xl">
            <h4 class="text-sm font-extrabold text-slate-800">Hapus kategori</h4>
            @if(($category->templates_count ?? 0) > 0)
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    Kategori ini masih punya <strong>{{ $category->templates_count }}</strong> templat, jadi tidak bisa dihapus.
                    Pindahkan templatnya ke kategori lain dulu, atau cukup matikan “Tampilkan di katalog”.
                </p>
            @else
                <p class="text-xs text-slate-500 mt-1 leading-relaxed mb-3">Kategori kosong ini bisa dihapus. Tindakan ini tidak bisa dibatalkan.</p>
                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori “{{ e($category->name) }}”?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-xs font-bold text-red-600 bg-red-50 hover:bg-red-100 px-4 py-2.5 rounded-xl transition">Hapus kategori</button>
                </form>
            @endif
        </section>
    @endif
@endsection

@push('scripts')
<script>
(function () {
    var nameEl = document.getElementById('name');
    var slugEl = document.getElementById('slug');
    var descEl = document.getElementById('description');
    var iconEl = document.getElementById('icon');
    var isEdit = @json($isEdit);
    var slugTouched = isEdit || slugEl.value.trim() !== '';

    function slugify(s) {
        return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
                .replace(/&/g, ' dan ').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    }
    function preview() {
        document.getElementById('pvName').textContent = nameEl.value.trim() || 'Nama kategori';
        document.getElementById('pvSlug').textContent = slugEl.value.trim() || slugify(nameEl.value) || 'slug-kategori';
        document.getElementById('pvDesc').textContent = descEl.value.trim() || 'Belum ada deskripsi.';
        document.getElementById('pvIcon').textContent = iconEl.value.trim() || '🎁';
    }

    nameEl.addEventListener('input', function () {
        if (!slugTouched) slugEl.value = slugify(nameEl.value);
        preview();
    });
    slugEl.addEventListener('input', function () { slugTouched = true; preview(); });
    descEl.addEventListener('input', preview);
    iconEl.addEventListener('input', preview);

    document.querySelectorAll('[data-icon]').forEach(function (b) {
        b.addEventListener('click', function () { iconEl.value = b.getAttribute('data-icon'); preview(); });
    });
    preview();
})();
</script>
@endpush