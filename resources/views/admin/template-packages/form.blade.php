@extends('layouts.admin')

@php
    $isEdit = $package->exists;

    // Membuka lapisan JSON sampai ketemu array (paket lama id 2, 3, 12 tersimpan sebagai JSON di dalam string).
    $decodeLimits = function ($v) {
        for ($i = 0; $i < 3 && is_string($v); $i++) {
            $d = json_decode($v, true);
            if (json_last_error() !== JSON_ERROR_NONE) return [];
            $v = $d;
        }
        return is_array($v) ? $v : [];
    };

    // Nilai batasan untuk kolom input: boolean -> true/false, array -> JSON (mis. ["lucu"]), lainnya -> teks.
    $limitToString = function ($v) {
        if (is_bool($v)) return $v ? 'true' : 'false';
        if (is_array($v)) return json_encode($v, JSON_UNESCAPED_UNICODE);
        if ($v === null) return '';
        return (string) $v;
    };

    // Baris batasan: dari input lama (kalau validasi gagal) atau dari data paket.
    $rows = old('limits');
    if ($rows === null) {
        $rows = [];
        foreach ($decodeLimits($package->features_limit) as $k => $v) {
            $rows[] = ['key' => $k, 'value' => $limitToString($v)];
        }
    }
    $rows = array_values($rows);
    if (! $rows) {
        $rows = [['key' => 'max_photos', 'value' => '']];
    }

    $suggestions = [
        'max_photos'           => 'Jumlah foto maksimal (angka)',
        'max_gallery_photos'   => 'Jumlah foto galeri maksimal (angka)',
        'max_bouquet_items'    => 'Jumlah bunga di buket (angka)',
        'slap_game_tones'      => 'Gaya yang boleh memakai game tabok, contoh ["lucu"]',
        'certificate_download' => 'Boleh mengunduh sertifikat',
        'music'                => 'Boleh memakai musik',
        'include_letter'       => 'Surat pribadi',
        'quiz'                 => 'Kuis interaktif',
        'counter'              => 'Penghitung hari',
        'clues'                => 'Petunjuk bertahap',
        'blackout_candle'      => 'Tiup lilin layar gelap',
    ];
    $durationPresets = [7 => '7 hari', 14 => '14 hari', 30 => '30 hari', 90 => '90 hari', 365 => '1 tahun'];
@endphp

@section('title', $isEdit ? 'Edit Paket' : 'Paket Baru')
@section('header_title', $isEdit ? 'Edit Paket' : 'Paket Baru')

@section('header_actions')
    <a href="{{ route('admin.template-packages.index', array_filter(['template_id' => $package->template_id])) }}" class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 md:px-4 py-2 rounded-xl transition">← Kembali</a>
@endsection

@section('content')
    @if($isEdit && ($package->orders_count ?? 0) > 0)
        <div class="mb-5 p-4 bg-sky-50 border border-sky-200 text-sky-800 rounded-2xl text-xs leading-relaxed">
            Paket ini sudah dipakai di <strong>{{ $package->orders_count }}</strong> pesanan ({{ $package->paid_orders_count }} lunas).
            Mengubah harga <strong>tidak mengubah</strong> pesanan lama, karena nominalnya sudah tercatat di tiap pesanan. Harga baru hanya berlaku untuk pesanan berikutnya.
        </div>
    @endif

    <form method="POST" action="{{ $isEdit ? route('admin.template-packages.update', $package) : route('admin.template-packages.store') }}">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="grid gap-5 lg:grid-cols-[1fr_20rem] items-start">

            {{-- KIRI: isian utama --}}
            <div class="space-y-5">
                <section class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 space-y-4">
                    <div>
                        <label for="template_id" class="text-xs font-bold text-slate-700 block mb-1.5">Templat</label>
                        <select id="template_id" name="template_id" required
                                class="w-full text-sm rounded-xl border border-slate-200 px-3 py-3 bg-white focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300">
                            <option value="">Pilih templat…</option>
                            @foreach($templates as $tpl)
                                <option value="{{ $tpl->id }}" @selected((string) old('template_id', $package->template_id) === (string) $tpl->id)>{{ $tpl->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="name" class="text-xs font-bold text-slate-700 block mb-1.5">Nama paket</label>
                        <input id="name" type="text" name="name" required maxlength="255" value="{{ old('name', $package->name) }}"
                               placeholder="Contoh: Paket Ultimate Ulang Tahun"
                               class="w-full text-sm rounded-xl border border-slate-200 px-4 py-3 focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300">
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="price" class="text-xs font-bold text-slate-700 block mb-1.5">Harga</label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm font-semibold text-slate-400 pointer-events-none">Rp</span>
                                <input id="price" type="number" name="price" required min="0" step="1000" inputmode="numeric"
                                       value="{{ old('price', $package->price !== null ? (int) $package->price : '') }}"
                                       placeholder="45000"
                                       class="w-full text-sm rounded-xl border border-slate-200 pl-11 pr-4 py-3 tabular-nums focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300">
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1.5">Isi angka saja, tanpa titik. Isi 0 untuk gratis.</p>
                        </div>

                        <div>
                            <label for="duration_days" class="text-xs font-bold text-slate-700 block mb-1.5">Masa aktif kado</label>
                            <div class="relative">
                                <input id="duration_days" type="number" name="duration_days" required min="1" max="3650" inputmode="numeric"
                                       value="{{ old('duration_days', $package->duration_days ?? 30) }}"
                                       class="w-full text-sm rounded-xl border border-slate-200 pl-4 pr-14 py-3 tabular-nums focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300">
                                <span class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-semibold text-slate-400 pointer-events-none">hari</span>
                            </div>
                            <div class="flex flex-wrap gap-1.5 mt-2">
                                @foreach($durationPresets as $d => $label)
                                    <button type="button" data-days="{{ $d }}" class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-slate-100 hover:bg-pink-50 hover:text-pink-700 text-slate-600 transition">{{ $label }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </section>

                <section class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
                    <div class="mb-3">
                        <h4 class="text-sm font-extrabold text-slate-800">Isi & batasan paket</h4>
                        <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">
                            Satu baris per batasan. Isi nilai dengan angka (misal <code class="bg-slate-100 px-1 rounded">6</code>), atau kosongkan kalau fitur itu cukup “ada”.
                            Tulis <code class="bg-slate-100 px-1 rounded">false</code> untuk mematikan.
                            Untuk daftar pilihan, tulis dalam kurung siku, misal <code class="bg-slate-100 px-1 rounded">["lucu","hangat"]</code>.
                        </p>
                    </div>

                    <div id="limitRows" class="space-y-2">
                        @foreach($rows as $i => $row)
                            @include('admin.template-packages._field-row', ['i' => $i, 'key' => $row['key'] ?? '', 'value' => $row['value'] ?? ''])
                        @endforeach
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <button type="button" id="addLimit" class="text-xs font-bold text-pink-600 bg-pink-50 hover:bg-pink-100 px-3 py-2 rounded-xl transition">+ Tambah baris</button>
                        <span class="text-[11px] text-slate-400">atau tambah cepat:</span>
                        @foreach($suggestions as $key => $hint)
                            <button type="button" data-suggest="{{ $key }}" title="{{ $hint }}" class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-slate-100 hover:bg-pink-50 hover:text-pink-700 text-slate-600 transition">{{ $key }}</button>
                        @endforeach
                    </div>

                    {{-- Cetakan baris baru --}}
                    <template id="limitRowTpl">
                        @include('admin.template-packages._field-row', ['i' => '__I__', 'key' => '', 'value' => ''])
                    </template>
                </section>
            </div>

            {{-- KANAN: pratinjau + simpan --}}
            <aside class="space-y-4 lg:sticky lg:top-24">
                <section class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
                    <span class="text-[11px] font-semibold text-slate-400 block mb-2">Pratinjau di halaman pembelian</span>
                    <strong id="pvName" class="text-sm font-extrabold text-slate-800 block leading-snug">Nama paket</strong>
                    <span id="pvPrice" class="text-xl font-extrabold text-pink-600 tabular-nums block mt-1">Rp 0</span>
                    <span id="pvDuration" class="text-xs text-slate-500 block">Aktif 30 hari</span>
                    <div id="pvChips" class="flex flex-wrap gap-1 mt-3"></div>
                </section>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 text-sm font-bold bg-pink-500 hover:bg-pink-600 text-white px-6 py-3.5 rounded-xl transition shadow-md shadow-pink-200">{{ $isEdit ? 'Simpan perubahan' : 'Simpan paket' }}</button>
                    <a href="{{ route('admin.template-packages.index') }}" class="text-sm font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-5 py-3.5 rounded-xl transition">Batal</a>
                </div>
            </aside>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(function () {
    var labels = {
        max_photos: 'Maks. foto', max_gallery_photos: 'Maks. foto galeri', max_bouquet_items: 'Maks. bunga buket',
        slap_game_tones: 'Gaya game tabok', certificate_download: 'Unduh sertifikat', music: 'Musik',
        include_letter: 'Surat', counter: 'Penghitung hari',
        clues: 'Petunjuk bertahap', quiz: 'Kuis interaktif', blackout_candle: 'Tiup lilin'
    };

    var wrap   = document.getElementById('limitRows');
    var tpl    = document.getElementById('limitRowTpl');
    var nameEl = document.getElementById('name');
    var priceEl = document.getElementById('price');
    var daysEl = document.getElementById('duration_days');
    var nextIndex = wrap.querySelectorAll('[data-limit-row]').length + 100; // jauh dari indeks server, anti bentrok

    function rows() { return wrap.querySelectorAll('[data-limit-row]'); }

    function addRow(key, value) {
        var holder = document.createElement('div');
        holder.innerHTML = tpl.innerHTML.replace(/__I__/g, nextIndex++);
        var row = holder.firstElementChild;
        var inputs = row.querySelectorAll('input');
        inputs[0].value = key || '';
        inputs[1].value = value || '';
        wrap.appendChild(row);
        return row;
    }

    function currentRows() {
        var out = [];
        rows().forEach(function (row) {
            var inputs = row.querySelectorAll('input');
            var k = inputs[0].value.trim();
            if (k) out.push([k, inputs[1].value.trim()]);
        });
        return out;
    }

    // Nilai berbentuk daftar ["a","b"] ditampilkan sebagai "a, b" di pratinjau.
    function pretty(v) {
        if (v.charAt(0) === '[') {
            try {
                var arr = JSON.parse(v);
                if (Array.isArray(arr)) return arr.join(', ');
            } catch (e) {}
        }
        return v;
    }

    function preview() {
        document.getElementById('pvName').textContent = nameEl.value.trim() || 'Nama paket';
        var price = parseInt(priceEl.value, 10);
        document.getElementById('pvPrice').textContent = isNaN(price) ? 'Rp 0'
            : (price === 0 ? 'Gratis' : 'Rp ' + price.toLocaleString('id-ID'));
        var d = parseInt(daysEl.value, 10);
        document.getElementById('pvDuration').textContent = 'Aktif ' + (isNaN(d) ? '—' : d) + ' hari';

        var chips = document.getElementById('pvChips');
        chips.innerHTML = '';
        currentRows().forEach(function (r) {
            var v = r[1].toLowerCase();
            if (v === 'false') return;
            var label = labels[r[0]] || (r[0].charAt(0).toUpperCase() + r[0].slice(1).replace(/_/g, ' '));
            var s = document.createElement('span');
            s.className = 'text-[10px] font-semibold px-2 py-1 rounded-full bg-pink-50 text-pink-700';
            s.textContent = (v === '' || v === 'true') ? label : label + ': ' + pretty(r[1]);
            chips.appendChild(s);
        });
    }

    wrap.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-remove-row]');
        if (btn) { btn.closest('[data-limit-row]').remove(); preview(); }
    });
    wrap.addEventListener('input', preview);

    document.getElementById('addLimit').addEventListener('click', function () { addRow('', '').querySelector('input').focus(); });
    document.querySelectorAll('[data-suggest]').forEach(function (b) {
        b.addEventListener('click', function () {
            var key = b.getAttribute('data-suggest');
            if (!currentRows().some(function (r) { return r[0] === key; })) { addRow(key, ''); preview(); }
        });
    });
    document.querySelectorAll('[data-days]').forEach(function (b) {
        b.addEventListener('click', function () { daysEl.value = b.getAttribute('data-days'); preview(); });
    });
    [nameEl, priceEl, daysEl].forEach(function (el) { el.addEventListener('input', preview); });
    preview();
})();
</script>
@endpush