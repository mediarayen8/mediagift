@extends('layouts.admin')

@php
    $isEdit   = $template->exists;
    $rows     = old('schema', $rows);
    $features = old('features', $features);
    $card      = 'bg-white rounded-2xl border border-slate-100 shadow-sm p-5 sm:p-6';
    $cardTitle = 'text-sm font-extrabold text-slate-800';
    $input     = 'w-full text-sm rounded-xl border border-slate-200 bg-white px-3.5 py-3 focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300';
    $lbl       = 'block text-[11px] font-semibold text-slate-500 mb-1.5';
    $btn       = 'inline-flex items-center justify-center gap-2 text-xs font-bold rounded-xl px-4 py-3 min-h-[44px] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-pink-300';

    // Diskon
    $dType  = old('discount_type', $template->discount_type);
    $dValue = old('discount_value', $template->discount_value ?: '');
    $dStart = old('discount_starts_at', optional($template->discount_starts_at)->format('Y-m-d\TH:i'));
    $dEnd   = old('discount_ends_at', optional($template->discount_ends_at)->format('Y-m-d\TH:i'));
@endphp

@section('title', $isEdit ? 'Edit Templat' : 'Templat Baru')
@section('header_title', $isEdit ? 'Edit: ' . $template->title : 'Templat Baru')

@section('header_actions')
    <a href="{{ route('admin.templates.index') }}" class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 md:px-4 py-2 rounded-xl transition">← <span class="hidden sm:inline">Kembali</span></a>
@endsection

@section('content')
<form method="POST" enctype="multipart/form-data"
      action="{{ $isEdit ? route('admin.templates.update', $template) : route('admin.templates.store') }}"
      class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    @csrf
    @if($isEdit) @method('PUT') @endif

    {{-- ================= Kolom kiri ================= --}}
    <div class="lg:col-span-2 space-y-6 min-w-0">

        {{-- Informasi dasar --}}
        <section class="{{ $card }}">
            <h3 class="{{ $cardTitle }} mb-4">Informasi dasar</h3>
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label for="title" class="{{ $lbl }}">Nama templat</label>
                    <input id="title" type="text" name="title" value="{{ old('title', $template->title) }}" required maxlength="255" class="{{ $input }}" placeholder="Contoh: Birthday Surprise Ultimate">
                </div>

                <div>
                    <label for="slug" class="{{ $lbl }}">Slug</label>
                    @if($isEdit)
                        <input id="slug" type="text" value="{{ $template->slug }}" disabled class="{{ $input }} bg-slate-50 text-slate-500 font-mono text-xs">
                        <p class="text-[11px] text-slate-400 mt-1">Dipakai sistem untuk memuat tampilan kado, jadi tidak bisa diubah.</p>
                    @else
                        <input id="slug" type="text" name="slug" value="{{ old('slug') }}" required maxlength="150" pattern="[A-Za-z0-9_\-]+" class="{{ $input }} font-mono text-xs" placeholder="birthday-surprise">
                        <p class="text-[11px] text-slate-400 mt-1">Dibuat otomatis dari nama. Tidak bisa diubah setelah disimpan.</p>
                    @endif
                </div>

                <div>
                    <label for="category_id" class="{{ $lbl }}">Kategori</label>
                    <select id="category_id" name="category_id" required class="{{ $input }}">
                        <option value="">Pilih kategori…</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((string) old('category_id', $template->category_id) === (string) $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="description" class="{{ $lbl }}">Deskripsi singkat</label>
                    <textarea id="description" name="description" rows="3" maxlength="1000" class="{{ $input }}" placeholder="Tampil di katalog untuk membantu pelanggan memilih.">{{ old('description', $template->description) }}</textarea>
                </div>

                <div class="sm:col-span-2">
                    <label for="demo_url" class="{{ $lbl }}">Tautan demo</label>
                    <input id="demo_url" type="text" name="demo_url" value="{{ old('demo_url', $template->demo_url) }}" maxlength="255" class="{{ $input }} font-mono text-xs" placeholder="Kosongkan untuk otomatis: /gift/demo/slug">
                </div>
            </div>
        </section>

        {{-- Diskon --}}
        <section class="{{ $card }}">
            <div class="flex items-center justify-between gap-3 mb-1">
                <h3 class="{{ $cardTitle }}">Diskon</h3>
                @if($template->hasActiveDiscount())
                    <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-100 rounded-full px-2.5 py-1">Aktif sekarang: {{ $template->discount_label }}</span>
                @endif
            </div>
            <p class="text-[11px] text-slate-400 mb-4 leading-relaxed">
                Berlaku untuk semua paket templat ini. Pilih “Tanpa diskon” untuk meniadakannya.
                @if(!empty($minPrice))
                    Harga paket termurah saat ini: <strong>Rp {{ number_format($minPrice, 0, ',', '.') }}</strong>.
                @endif
            </p>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="discount_type" class="{{ $lbl }}">Jenis diskon</label>
                    <select id="discount_type" name="discount_type" class="{{ $input }}">
                        <option value="">Tanpa diskon</option>
                        <option value="percent" @selected($dType === 'percent')>Persen (%)</option>
                        <option value="fixed" @selected($dType === 'fixed')>Nominal (Rp)</option>
                    </select>
                    @error('discount_type') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="discount_value" class="{{ $lbl }}">Besar diskon</label>
                    <input id="discount_value" type="number" name="discount_value" min="1" step="1" value="{{ $dValue }}" class="{{ $input }}" placeholder="Contoh: 20">
                    <p id="discountHint" class="text-[11px] text-slate-400 mt-1"></p>
                    @error('discount_value') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="discount_starts_at" class="{{ $lbl }}">Mulai (opsional)</label>
                    <input id="discount_starts_at" type="datetime-local" name="discount_starts_at" value="{{ $dStart }}" class="{{ $input }}">
                    @error('discount_starts_at') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="discount_ends_at" class="{{ $lbl }}">Berakhir (opsional)</label>
                    <input id="discount_ends_at" type="datetime-local" name="discount_ends_at" value="{{ $dEnd }}" class="{{ $input }}">
                    @error('discount_ends_at') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-3 leading-relaxed">Kosongkan tanggal bila diskon berlaku terus. Pesanan yang sudah dibuat tidak berubah harganya.</p>
        </section>

        {{-- Gambar pratinjau --}}
        <section class="{{ $card }}">
            <h3 class="{{ $cardTitle }} mb-4">Gambar pratinjau</h3>
            <div class="flex flex-col sm:flex-row gap-4">
                <div class="relative w-full sm:w-56 shrink-0 aspect-[16/10] rounded-2xl overflow-hidden bg-gradient-to-br from-pink-100 via-rose-50 to-indigo-100 border border-slate-100">
                    @if($template->preview_url)
                        <img id="previewImg" src="{{ $template->preview_url }}" alt="Pratinjau saat ini" class="absolute inset-0 w-full h-full object-cover">
                    @else
                        <img id="previewImg" src="" alt="" class="absolute inset-0 w-full h-full object-cover hidden">
                        <span id="previewEmpty" class="absolute inset-0 flex items-center justify-center text-4xl select-none" aria-hidden="true">🎁</span>
                    @endif
                </div>
                <div class="flex-1 min-w-0">
                    <label for="preview_image" class="{{ $lbl }}">Unggah gambar baru</label>
                    <input id="preview_image" type="file" name="preview_image" accept="image/jpeg,image/png,image/webp"
                           class="block w-full text-xs text-slate-500 file:mr-3 file:rounded-xl file:border-0 file:bg-pink-50 file:px-4 file:py-2.5 file:text-xs file:font-bold file:text-pink-600 hover:file:bg-pink-100">
                    <p class="text-[11px] text-slate-400 mt-2 leading-relaxed">JPG, PNG, atau WebP, maksimal 2 MB. Rasio 16:10 paling pas (contoh 1280×800).</p>
                    @if($isEdit && $template->preview_image)
                        <label class="mt-3 inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remove_preview" value="1" class="w-4 h-4 rounded border-slate-300 text-pink-500 focus:ring-pink-300">
                            Hapus gambar saat ini
                        </label>
                    @endif
                </div>
            </div>
        </section>

        {{-- Fitur unggulan --}}
        <section class="{{ $card }}">
            <div class="flex items-center justify-between gap-3 mb-1">
                <h3 class="{{ $cardTitle }}">Fitur unggulan</h3>
                <button type="button" id="addFeature" class="text-xs font-bold text-pink-600 hover:text-pink-700 px-3 py-2 rounded-lg hover:bg-pink-50 transition">+ Tambah</button>
            </div>
            <p class="text-[11px] text-slate-400 mb-4">Daftar poin yang tampil di halaman detail templat (maksimal 12).</p>
            <div id="featureList" class="space-y-2">
                @foreach($features as $feat)
                    <div class="flex gap-2" data-feature-row>
                        <input type="text" name="features[]" value="{{ $feat }}" maxlength="200" class="{{ $input }}" placeholder="Contoh: Pemutar musik piringan hitam interaktif">
                        <button type="button" data-action="remove-feature" class="w-11 shrink-0 rounded-xl border border-slate-200 text-slate-400 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200 transition" aria-label="Hapus fitur">✕</button>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Form untuk pelanggan --}}
        <section class="{{ $card }}">
            <div class="flex items-center justify-between gap-3 mb-1">
                <h3 class="{{ $cardTitle }}">Isian untuk pelanggan</h3>
                <button type="button" id="addField" class="text-xs font-bold text-pink-600 hover:text-pink-700 px-3 py-2 rounded-lg hover:bg-pink-50 transition">+ Tambah field</button>
            </div>
            <p class="text-[11px] text-slate-400 mb-3">Pertanyaan yang diisi pelanggan saat membuat kado. Urutannya mengikuti daftar di bawah.</p>

            @if($isEdit && $template->generated_websites_count > 0)
                <div class="mb-4 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-800 leading-relaxed">
                    <strong>Hati-hati.</strong> “Nama field” dibaca oleh tampilan kado. Mengubah atau menghapus field yang sudah dipakai bisa membuat bagian kado tampil kosong. Kado lama tetap aman karena menyimpan salinan form-nya sendiri.
                </div>
            @endif

            <div id="fieldList" class="space-y-3">
                @foreach($rows as $i => $f)
                    @include('admin.templates._field-row', ['i' => 'r' . $i, 'f' => $f, 'types' => $types])
                @endforeach
            </div>

            <div id="fieldEmpty" class="{{ count($rows) ? 'hidden' : '' }} text-center py-8 rounded-2xl border border-dashed border-slate-200">
                <p class="text-xs text-slate-400 mb-3">Belum ada isian. Templat tanpa isian hanya memakai nama, pesan, dan foto.</p>
                <button type="button" data-add-field class="{{ $btn }} bg-pink-50 text-pink-600 hover:bg-pink-100">+ Tambah field pertama</button>
            </div>
        </section>
    </div>

    {{-- ================= Kolom kanan ================= --}}
    <aside class="space-y-6 min-w-0 lg:sticky lg:top-24">
        <section class="{{ $card }}">
            <label class="flex items-center justify-between gap-4 cursor-pointer">
                <span class="min-w-0">
                    <strong class="block text-sm text-slate-800">Tampil di katalog</strong>
                    <span class="text-[11px] text-slate-400 leading-snug block">Templat yang disembunyikan tidak bisa dipesan pelanggan.</span>
                </span>
                <input type="hidden" name="is_active" value="0">
                <span class="relative inline-flex shrink-0">
                    <input type="checkbox" name="is_active" value="1" class="peer sr-only" @checked(old('is_active', $template->is_active ?? true))>
                    <span class="w-12 h-7 rounded-full bg-slate-200 peer-checked:bg-pink-500 peer-focus-visible:ring-2 peer-focus-visible:ring-pink-300 transition"></span>
                    <span class="absolute left-1 top-1 w-5 h-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                </span>
            </label>
        </section>

        <section class="{{ $card }} space-y-2">
            <button type="submit" class="{{ $btn }} w-full bg-pink-500 hover:bg-pink-600 text-white shadow-md shadow-pink-200">{{ $isEdit ? 'Simpan perubahan' : 'Buat templat' }}</button>
            <a href="{{ route('admin.templates.index') }}" class="{{ $btn }} w-full bg-slate-100 hover:bg-slate-200 text-slate-600">Batal</a>
            @unless($isEdit)
                <p class="text-[11px] text-slate-400 leading-relaxed pt-1">Setelah dibuat, atur harga di menu <strong>Paket &amp; Harga</strong> agar templat bisa dipesan.</p>
            @endunless
        </section>

        @if($isEdit)
            <section class="{{ $card }}">
                <h3 class="{{ $cardTitle }} mb-3">Pemakaian</h3>
                <dl class="grid grid-cols-2 gap-3 text-center">
                    <div class="bg-slate-50 rounded-xl py-3"><dt class="text-[11px] text-slate-400">Pesanan</dt><dd class="text-lg font-extrabold text-slate-800 tabular-nums">{{ $template->orders_count }}</dd></div>
                    <div class="bg-slate-50 rounded-xl py-3"><dt class="text-[11px] text-slate-400">Kado</dt><dd class="text-lg font-extrabold text-slate-800 tabular-nums">{{ $template->generated_websites_count }}</dd></div>
                </dl>
            </section>
        @endif
    </aside>
</form>

{{-- Hapus (di luar form utama supaya tidak bersarang) --}}
@if($isEdit)
    <details class="mt-6 bg-white rounded-2xl border border-rose-100 shadow-sm group max-w-xl">
        <summary class="cursor-pointer list-none flex items-center justify-between gap-3 p-5 text-sm font-extrabold text-rose-600 select-none">
            Hapus templat
            <span class="text-rose-300 transition group-open:rotate-180" aria-hidden="true">▾</span>
        </summary>
        <div class="px-5 pb-5">
            @if($template->orders_count > 0 || $template->generated_websites_count > 0)
                <p class="text-[11px] text-slate-500 leading-relaxed">Templat ini sudah dipakai ({{ $template->orders_count }} pesanan, {{ $template->generated_websites_count }} kado), jadi tidak bisa dihapus. Gunakan tombol “Tampil di katalog” untuk menyembunyikannya.</p>
            @else
                <p class="text-[11px] text-slate-500 mb-3 leading-relaxed">Templat beserta paket harganya akan dihapus permanen. Tindakan ini tidak bisa dibatalkan.</p>
                <form method="POST" action="{{ route('admin.templates.destroy', $template) }}" onsubmit="return confirm('Hapus templat ini secara permanen?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="{{ $btn }} bg-white hover:bg-rose-50 text-rose-600 border border-rose-200">Hapus permanen</button>
                </form>
            @endif
        </div>
    </details>
@endif

{{-- Cetakan baris (dipakai JS) --}}
<template id="fieldTpl">
    @include('admin.templates._field-row', ['i' => '__i__', 'f' => [], 'types' => $types])
</template>
<template id="featureTpl">
    <div class="flex gap-2" data-feature-row>
        <input type="text" name="features[]" value="" maxlength="200" class="{{ $input }}" placeholder="Contoh: Pemutar musik piringan hitam interaktif">
        <button type="button" data-action="remove-feature" class="w-11 shrink-0 rounded-xl border border-slate-200 text-slate-400 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200 transition" aria-label="Hapus fitur">✕</button>
    </div>
</template>
@endsection

@push('scripts')
<script>
(function () {
    var typeNames = @json($types);
    var list = document.getElementById('fieldList');
    var empty = document.getElementById('fieldEmpty');
    var tpl = document.getElementById('fieldTpl');
    var counter = 1000;

    function slugKey(text) {
        return text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').replace(/^[0-9_]+/, '').slice(0, 40);
    }

    function syncEmpty() {
        empty.classList.toggle('hidden', list.children.length > 0);
    }

    function syncType(row) {
        var sel = row.querySelector('[data-input="type"]');
        var wrap = row.querySelector('[data-options-wrap]');
        var badge = row.querySelector('[data-type-badge]');
        var needs = sel.value === 'select' || sel.value === 'checkbox';
        wrap.classList.toggle('hidden', !needs);
        badge.textContent = typeNames[sel.value] || sel.value;
    }

    function addField() {
        var html = tpl.innerHTML.replace(/__i__/g, 'n' + (counter++));
        list.insertAdjacentHTML('beforeend', html);
        var row = list.lastElementChild;
        syncEmpty();
        var label = row.querySelector('[data-input="label"]');
        if (label) label.focus();
        row.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    document.getElementById('addField').addEventListener('click', addField);
    document.querySelectorAll('[data-add-field]').forEach(function (b) { b.addEventListener('click', addField); });

    list.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-action]');
        if (!btn) return;
        var row = btn.closest('[data-field-row]');
        var action = btn.getAttribute('data-action');

        if (action === 'remove') {
            if (confirm('Hapus field ini?')) { row.remove(); syncEmpty(); }
        } else if (action === 'up' && row.previousElementSibling) {
            list.insertBefore(row, row.previousElementSibling);
        } else if (action === 'down' && row.nextElementSibling) {
            list.insertBefore(row.nextElementSibling, row);
        } else if (action === 'toggle') {
            var body = row.querySelector('[data-body]');
            var hide = !body.classList.contains('hidden');
            body.classList.toggle('hidden', hide);
            btn.setAttribute('aria-expanded', hide ? 'false' : 'true');
        }
    });

    list.addEventListener('input', function (e) {
        var row = e.target.closest('[data-field-row]');
        if (!row) return;
        var kind = e.target.getAttribute('data-input');

        if (kind === 'label') {
            row.querySelector('[data-title]').textContent = e.target.value.trim() || 'Field baru';
            if (row.dataset.autokey === '1') {
                row.querySelector('[data-input="key"]').value = slugKey(e.target.value);
            }
        } else if (kind === 'key') {
            row.dataset.autokey = '';
        }
    });

    list.addEventListener('change', function (e) {
        if (e.target.getAttribute('data-input') === 'type') syncType(e.target.closest('[data-field-row]'));
    });

    // Fitur unggulan
    var fList = document.getElementById('featureList');
    var fTpl = document.getElementById('featureTpl');
    document.getElementById('addFeature').addEventListener('click', function () {
        if (fList.children.length >= 12) { alert('Maksimal 12 fitur.'); return; }
        fList.insertAdjacentHTML('beforeend', fTpl.innerHTML);
        fList.lastElementChild.querySelector('input').focus();
    });
    fList.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-action="remove-feature"]');
        if (btn) btn.closest('[data-feature-row]').remove();
    });

    // Slug otomatis (hanya saat membuat baru)
    var title = document.getElementById('title');
    var slug = document.getElementById('slug');
    if (title && slug && !slug.disabled) {
        var touched = slug.value !== '';
        slug.addEventListener('input', function () { touched = true; });
        title.addEventListener('input', function () {
            if (!touched) slug.value = slugKey(title.value).replace(/_/g, '-');
        });
    }

    // Pratinjau gambar terpilih
    var file = document.getElementById('preview_image');
    var img = document.getElementById('previewImg');
    var emptyIcon = document.getElementById('previewEmpty');
    if (file && img) {
        file.addEventListener('change', function () {
            var f = file.files && file.files[0];
            if (!f) return;
            img.src = URL.createObjectURL(f);
            img.classList.remove('hidden');
            if (emptyIcon) emptyIcon.classList.add('hidden');
        });
    }

    // Diskon: aktif/nonaktifkan isian dan ubah petunjuk sesuai jenis diskon
    var dType  = document.getElementById('discount_type');
    var dValue = document.getElementById('discount_value');
    var dStart = document.getElementById('discount_starts_at');
    var dEnd   = document.getElementById('discount_ends_at');
    var dHint  = document.getElementById('discountHint');

    function syncDiscount() {
        var type = dType.value;
        var on = type !== '';

        [dValue, dStart, dEnd].forEach(function (el) {
            el.disabled = !on;
            el.classList.toggle('opacity-50', !on);
        });

        if (type === 'percent') {
            dValue.max = 90;
            dValue.placeholder = 'Contoh: 20';
            dHint.textContent = 'Dalam persen, 1 sampai 90.';
        } else if (type === 'fixed') {
            dValue.removeAttribute('max');
            dValue.placeholder = 'Contoh: 5000';
            dHint.textContent = 'Dalam rupiah, harus lebih kecil dari harga paket termurah.';
        } else {
            dValue.removeAttribute('max');
            dValue.placeholder = '';
            dHint.textContent = '';
        }
    }

    if (dType) {
        dType.addEventListener('change', syncDiscount);
        syncDiscount();
    }
})();
</script>
@endpush