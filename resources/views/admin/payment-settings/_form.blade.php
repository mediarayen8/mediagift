{{-- Dipakai create & edit. Butuh: $isEdit (bool), $s (model atau null). --}}
@php
    $inputBase = 'w-full text-sm rounded-xl border px-4 py-3 focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300';
    $qrPath = $s?->qr_image_path;
    $qrUrl  = $qrPath
        ? (\Illuminate\Support\Str::startsWith($qrPath, ['http://', 'https://', '/']) ? $qrPath : asset('storage/' . $qrPath))
        : null;
@endphp

<div class="grid gap-5 lg:grid-cols-[1fr_20rem] items-start">

    <div class="space-y-5">
        <section class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 space-y-4">
            <div>
                <label for="name" class="text-xs font-bold text-slate-700 block mb-1.5">Nama bank / layanan</label>
                <input id="name" type="text" name="name" required maxlength="255" autocomplete="off"
                       value="{{ old('name', $s?->name) }}" placeholder="Contoh: Bank BCA atau QRIS"
                       class="{{ $inputBase }} @error('name') border-rose-300 @else border-slate-200 @enderror">
                @error('name')<p class="text-[11px] text-rose-600 mt-1.5">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="gateway_code" class="text-xs font-bold text-slate-700 block mb-1.5">Kode bank / gateway</label>
                <input id="gateway_code" type="text" name="gateway_code" required maxlength="255" autocomplete="off"
                       value="{{ old('gateway_code', $s?->gateway_code) }}" placeholder="Contoh: bca, qris, mandiri, dana"
                       class="{{ $inputBase }} font-mono @error('gateway_code') border-rose-300 @else border-slate-200 @enderror">
                @error('gateway_code')
                    <p class="text-[11px] text-rose-600 mt-1.5">{{ $message }}</p>
                @else
                    <p class="text-[11px] text-slate-400 mt-1.5">Pengenal singkat untuk sistem. Pakai huruf kecil tanpa spasi.</p>
                @enderror
            </div>

            <div>
                <label for="account_number" class="text-xs font-bold text-slate-700 block mb-1.5">Nomor rekening / akun / ID merchant</label>
                <input id="account_number" type="text" name="account_number" maxlength="255" autocomplete="off"
                       value="{{ old('account_number', $s?->account_number) }}" placeholder="Contoh: 1234567890"
                       class="{{ $inputBase }} tabular-nums @error('account_number') border-rose-300 @else border-slate-200 @enderror">
                @error('account_number')
                    <p class="text-[11px] text-rose-600 mt-1.5">{{ $message }}</p>
                @else
                    <p class="text-[11px] text-slate-400 mt-1.5">Boleh kosong kalau metode ini hanya memakai gambar QR.</p>
                @enderror
            </div>

            <div>
                <label for="account_holder" class="text-xs font-bold text-slate-700 block mb-1.5">Atas nama</label>
                <input id="account_holder" type="text" name="account_holder" maxlength="255" autocomplete="off"
                       value="{{ old('account_holder', $s?->account_holder) }}" placeholder="Contoh: PT GiftSaaS Indonesia"
                       class="{{ $inputBase }} @error('account_holder') border-rose-300 @else border-slate-200 @enderror">
                @error('account_holder')
                    <p class="text-[11px] text-rose-600 mt-1.5">{{ $message }}</p>
                @else
                    <p class="text-[11px] text-slate-400 mt-1.5">Tulis persis seperti nama di buku rekening supaya pelanggan tidak ragu saat transfer.</p>
                @enderror
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
            <label for="qr_image" class="text-xs font-bold text-slate-700 block mb-1.5">Gambar QR</label>
            <div class="flex items-start gap-4">
                <div class="w-28 h-28 shrink-0 rounded-2xl border border-dashed border-slate-200 bg-slate-50 flex items-center justify-center overflow-hidden">
                    <img id="qrPreview" @if($qrUrl) src="{{ $qrUrl }}" @endif alt="Pratinjau gambar QR" class="{{ $qrUrl ? '' : 'hidden' }} w-full h-full object-contain">
                    <span id="qrEmpty" class="{{ $qrUrl ? 'hidden' : '' }} text-[11px] text-slate-400 text-center px-2 leading-snug">Belum ada gambar</span>
                </div>
                <div class="min-w-0 flex-1">
                    <input id="qr_image" type="file" name="qr_image" accept="image/png,image/jpeg,image/webp"
                           class="block w-full text-xs text-slate-500 file:mr-3 file:rounded-xl file:border-0 file:bg-pink-50 file:px-4 file:py-2.5 file:text-xs file:font-bold file:text-pink-600 hover:file:bg-pink-100">
                    @error('qr_image')
                        <p class="text-[11px] text-rose-600 mt-1.5">{{ $message }}</p>
                    @else
                        <p class="text-[11px] text-slate-400 mt-1.5 leading-relaxed">Opsional. Cocok untuk QRIS atau e-wallet. Format PNG, JPG, atau WebP, maksimal 2 MB.</p>
                    @enderror

                    @if($qrUrl)
                        <label class="mt-3 flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remove_qr_image" value="1" class="w-4 h-4 rounded border-slate-300 text-rose-500 focus:ring-rose-300" @checked(old('remove_qr_image'))>
                            Hapus gambar saat ini
                        </label>
                    @endif
                </div>
            </div>
        </section>
    </div>

    <aside class="space-y-4 lg:sticky lg:top-24">
        <section class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
            <span class="text-[11px] font-semibold text-slate-400 block mb-3">Pratinjau</span>
            <div class="flex items-center gap-3">
                <div id="pvIcon" class="w-11 h-11 shrink-0 rounded-2xl bg-pink-50 flex items-center justify-center text-[11px] font-extrabold text-pink-600">BNK</div>
                <div class="min-w-0">
                    <strong id="pvName" class="text-sm font-extrabold text-slate-800 block leading-snug truncate">Nama bank / layanan</strong>
                    <span id="pvCode" class="text-[11px] text-slate-400 block truncate">Kode: kode</span>
                </div>
            </div>
            <dl class="mt-4 pt-3 border-t border-slate-100 space-y-2.5 text-xs">
                <div>
                    <dt class="text-[11px] text-slate-400">Nomor rekening / tujuan</dt>
                    <dd id="pvNumber" class="text-sm font-extrabold text-slate-800 tabular-nums break-all">—</dd>
                </div>
                <div>
                    <dt class="text-[11px] text-slate-400">Atas nama</dt>
                    <dd id="pvHolder" class="font-semibold text-slate-600">—</dd>
                </div>
            </dl>
            <img id="pvQr" alt="" class="hidden mt-3 w-24 h-24 object-contain rounded-xl border border-slate-100 bg-white">
        </section>

        <section class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
            <input type="hidden" name="is_active" value="0">
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" class="mt-0.5 w-4 h-4 rounded border-slate-300 text-pink-500 focus:ring-pink-300" @checked(old('is_active', $s->is_active ?? true))>
                <span class="text-xs text-slate-600 leading-relaxed">
                    <strong class="text-slate-800 block">Tampilkan saat pembayaran</strong>
                    Matikan untuk menyembunyikan metode ini dari pelanggan tanpa menghapusnya.
                </span>
            </label>
        </section>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 text-sm font-bold bg-pink-500 hover:bg-pink-600 text-white px-6 py-3.5 rounded-xl transition shadow-md shadow-pink-200">{{ $isEdit ? 'Simpan perubahan' : 'Simpan metode' }}</button>
            <a href="{{ route('admin.payment-settings.index') }}" class="text-sm font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-5 py-3.5 rounded-xl transition">Batal</a>
        </div>
    </aside>
</div>

@push('scripts')
<script>
(function () {
    var el = function (id) { return document.getElementById(id); };
    var nameEl = el('name'), codeEl = el('gateway_code'), numEl = el('account_number'), holderEl = el('account_holder'), qrEl = el('qr_image');

    function setQr(src) {
        var has = !!src;
        var big = el('qrPreview'), pv = el('pvQr');
        if (has) { big.src = src; pv.src = src; }
        big.classList.toggle('hidden', !has);
        el('qrEmpty').classList.toggle('hidden', has);
        pv.classList.toggle('hidden', !has);
    }

    function preview() {
        var code = codeEl.value.trim();
        el('pvName').textContent   = nameEl.value.trim()   || 'Nama bank / layanan';
        el('pvCode').textContent   = 'Kode: ' + (code || 'kode');
        el('pvNumber').textContent = numEl.value.trim()    || '—';
        el('pvHolder').textContent = holderEl.value.trim() || '—';
        el('pvIcon').textContent   = code ? code.substring(0, 3).toUpperCase() : 'BNK';
    }

    // Kode gateway: otomatis huruf kecil tanpa spasi
    codeEl.addEventListener('input', function () {
        codeEl.value = codeEl.value.toLowerCase().replace(/\s+/g, '-');
    });

    // Pratinjau gambar QR yang baru dipilih
    qrEl.addEventListener('change', function () {
        var f = qrEl.files && qrEl.files[0];
        if (!f) return;
        var reader = new FileReader();
        reader.onload = function (e) { setQr(e.target.result); };
        reader.readAsDataURL(f);
    });

    [nameEl, codeEl, numEl, holderEl].forEach(function (i) { i.addEventListener('input', preview); });
    preview();
    setQr(el('qrPreview').getAttribute('src') || '');
})();
</script>
@endpush