{{--
    Satu baris "batasan paket" (nama + nilai).
    Dipakai dua kali oleh form.blade.php:
      1. di-loop untuk baris yang sudah ada,
      2. di dalam <template> sebagai cetakan baris baru (dengan $i = '__I__').
    Variabel: $i (indeks), $key, $value
--}}
<div class="flex items-center gap-2" data-limit-row>
    <input type="text" name="limits[{{ $i }}][key]" value="{{ $key }}" placeholder="nama_batasan" aria-label="Nama batasan"
           class="flex-1 min-w-0 text-xs font-mono rounded-xl border border-slate-200 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-pink-200">
    <input type="text" name="limits[{{ $i }}][value]" value="{{ $value }}" placeholder="nilai (opsional)" aria-label="Nilai"
           class="w-28 sm:w-36 text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-pink-200">
    <button type="button" data-remove-row class="shrink-0 text-slate-300 hover:text-red-500 px-2 py-2 text-sm" aria-label="Hapus baris">✕</button>
</div>