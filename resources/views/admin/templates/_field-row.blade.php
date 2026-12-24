@php
    $type  = $f['type'] ?? 'text';
    $opts  = $f['options'] ?? '';
    if (is_array($opts)) {
        $opts = collect($opts)->map(fn ($label, $key) => $key . '=' . $label)->implode("\n");
    }
    $label = (string) ($f['label'] ?? '');
    $input = 'w-full text-sm rounded-xl border border-slate-200 bg-white px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300';
    $lbl   = 'block text-[11px] font-semibold text-slate-500 mb-1';
    $iconBtn = 'w-9 h-9 shrink-0 rounded-lg border border-slate-200 bg-white text-slate-500 hover:bg-slate-100 text-sm transition';
@endphp
<div class="rounded-2xl border border-slate-200 bg-slate-50/50" data-field-row data-autokey="{{ filled($f['field'] ?? null) ? '' : '1' }}">
    <div class="flex items-center gap-2 p-3">
        <button type="button" data-action="toggle" aria-expanded="true" class="flex-1 min-w-0 flex items-center gap-2 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-pink-300 rounded-lg">
            <span data-title class="font-bold text-sm text-slate-800 truncate">{{ $label !== '' ? $label : 'Field baru' }}</span>
            <span data-type-badge class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full bg-white border border-slate-200 text-slate-500">{{ $types[$type] ?? $type }}</span>
        </button>
        <button type="button" data-action="up" class="{{ $iconBtn }}" aria-label="Pindah ke atas">↑</button>
        <button type="button" data-action="down" class="{{ $iconBtn }}" aria-label="Pindah ke bawah">↓</button>
        <button type="button" data-action="remove" class="{{ $iconBtn }} hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200" aria-label="Hapus field">✕</button>
    </div>

    <div data-body class="px-3 pb-3 pt-3 border-t border-slate-200 grid sm:grid-cols-2 gap-3">
        <div>
            <label class="{{ $lbl }}">Label (yang dilihat pelanggan)</label>
            <input type="text" name="schema[{{ $i }}][label]" value="{{ $label }}" data-input="label" maxlength="150" class="{{ $input }}" placeholder="Contoh: Nama Panggilan">
        </div>
        <div>
            <label class="{{ $lbl }}">Nama field (kunci sistem)</label>
            <input type="text" name="schema[{{ $i }}][field]" value="{{ $f['field'] ?? '' }}" data-input="key" maxlength="49" pattern="[a-z][a-z0-9_]*" class="{{ $input }} font-mono text-xs" placeholder="nama_panggilan">
        </div>
        <div>
            <label class="{{ $lbl }}">Jenis isian</label>
            <select name="schema[{{ $i }}][type]" data-input="type" class="{{ $input }}">
                @foreach($types as $value => $name)
                    <option value="{{ $value }}" @selected($type === $value)>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end">
            <label class="flex items-center gap-2.5 py-2.5 cursor-pointer select-none">
                <input type="hidden" name="schema[{{ $i }}][required]" value="0">
                <input type="checkbox" name="schema[{{ $i }}][required]" value="1" @checked(! empty($f['required'])) class="w-5 h-5 rounded border-slate-300 text-pink-500 focus:ring-pink-300">
                <span class="text-sm font-semibold text-slate-700">Wajib diisi</span>
            </label>
        </div>

        <div data-options-wrap class="sm:col-span-2 {{ in_array($type, ['select', 'checkbox'], true) ? '' : 'hidden' }}">
            <label class="{{ $lbl }}">Pilihan jawaban</label>
            <textarea name="schema[{{ $i }}][options]" rows="3" class="{{ $input }} font-mono text-xs" placeholder="romantic=Romantis&#10;playful=Ceria&#10;calm=Tenang">{{ $opts }}</textarea>
            <p class="text-[11px] text-slate-400 mt-1">Satu pilihan per baris, format <code>kunci=Label</code>. Tanpa tanda “=” kunci dibuat otomatis dari label.</p>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:col-span-2">
            <div>
                <label class="{{ $lbl }}">Minimum <span class="font-normal text-slate-400">(jumlah/panjang)</span></label>
                <input type="number" min="0" name="schema[{{ $i }}][min]" value="{{ $f['min'] ?? '' }}" inputmode="numeric" class="{{ $input }}">
            </div>
            <div>
                <label class="{{ $lbl }}">Maksimum</label>
                <input type="number" min="0" name="schema[{{ $i }}][max]" value="{{ $f['max'] ?? '' }}" inputmode="numeric" class="{{ $input }}">
            </div>
        </div>

        <div>
            <label class="{{ $lbl }}">Contoh isian (placeholder)</label>
            <input type="text" name="schema[{{ $i }}][placeholder]" value="{{ $f['placeholder'] ?? '' }}" maxlength="200" class="{{ $input }}">
        </div>
        <div>
            <label class="{{ $lbl }}">Nilai awal</label>
            <input type="text" name="schema[{{ $i }}][default]" value="{{ $f['default'] ?? '' }}" maxlength="200" class="{{ $input }}">
        </div>
        <div class="sm:col-span-2">
            <label class="{{ $lbl }}">Teks bantuan</label>
            <input type="text" name="schema[{{ $i }}][help]" value="{{ $f['help'] ?? '' }}" maxlength="300" class="{{ $input }}" placeholder="Petunjuk singkat di bawah kolom isian">
        </div>
    </div>
</div>