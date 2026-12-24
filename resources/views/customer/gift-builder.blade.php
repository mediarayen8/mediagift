@extends('layouts.customer')

@section('title', 'Buat Kado: ' . $template->title . ' | GiftSaaS')

@section('content')
@php
    $maxPhotos  = 6;
    $maxPhotoMb = 2;
    $minPrice   = $template->packages->min('price');

    // Diskon: harga akhir paket termurah (sama dengan yang ditagih di checkout)
    $hasDisc  = $minPrice !== null && $template->hasActiveDiscount();
    $finalMin = $minPrice !== null
                    ? (float) $minPrice - $template->discountFor((float) $minPrice)
                    : null;

    $aiRoute    = \Illuminate\Support\Facades\Route::has('gift.ai.message') ? route('gift.ai.message') : null;

    // Batas unggahan server (PHP). Dipakai browser untuk memperingatkan sebelum file hilang diam-diam.
    $toBytes = function ($v) {
        $v = trim((string) $v); $n = (float) $v;
        switch (strtolower(substr($v, -1))) { case 'g': $n *= 1024; case 'm': $n *= 1024; case 'k': $n *= 1024; }
        return (int) $n;
    };
    $phpMaxUploads = (int) ini_get('max_file_uploads') ?: 20;
    $phpPostMax    = $toBytes(ini_get('post_max_size'));

    // Satu sumber kelas agar semua input konsisten dengan katalog
    $input = fn (bool $err = false) =>
        'w-full rounded-2xl border-0 bg-white px-4 py-3 text-base text-ink placeholder:text-muted/70 '
        . ($err ? 'ring-2 ring-red-500 focus:ring-2 focus:ring-red-500' : 'ring-1 ring-lilac-200 focus:ring-2 focus:ring-blush-600');

    $labelCls = 'mb-1.5 block text-sm font-semibold text-ink';
    $helpCls  = 'mt-1.5 text-xs leading-relaxed text-muted';
    $errCls   = 'mt-1.5 text-xs font-medium text-red-600';
@endphp

<div class="mx-auto w-full max-w-2xl px-5 pb-10 pt-8 sm:px-6 sm:pt-12">

    {{-- Langkah: memberi gambaran sisa pekerjaan --}}
    <ol class="mb-6 flex items-center gap-2 text-xs font-semibold" aria-label="Langkah pembuatan kado">
        <li class="flex items-center gap-2 text-ink" aria-current="step">
            <span class="grid h-6 w-6 place-items-center rounded-full bg-ink text-white" aria-hidden="true">1</span> Isi cerita
        </li>
        <li class="h-px flex-1 bg-lilac-200" aria-hidden="true"></li>
        <li class="flex items-center gap-2 text-muted">
            <span class="grid h-6 w-6 place-items-center rounded-full bg-lilac-100" aria-hidden="true">2</span> Pratinjau
        </li>
        <li class="h-px flex-1 bg-lilac-200" aria-hidden="true"></li>
        <li class="flex items-center gap-2 text-muted">
            <span class="grid h-6 w-6 place-items-center rounded-full bg-lilac-100" aria-hidden="true">3</span> Bayar
        </li>
        <li class="h-px flex-1 bg-lilac-200" aria-hidden="true"></li>
        <li class="flex items-center gap-2 text-muted">
            <span class="grid h-6 w-6 place-items-center rounded-full bg-lilac-100" aria-hidden="true">4</span> Bagikan
        </li>
    </ol>

    <h1 class="font-display text-2xl font-semibold tracking-tight sm:text-3xl">{{ $template->title }}</h1>
    <p class="mt-2 text-sm leading-relaxed text-muted">{{ $template->description }}</p>
    <p class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
        @if ($minPrice !== null)
            <span class="rounded-full bg-blush-100 px-3 py-1 text-xs font-semibold text-blush-700">Mulai Rp {{ number_format($finalMin, 0, ',', '.') }}</span>
            @if ($hasDisc)
                <span class="text-xs text-muted"><span class="sr-only">Harga normal </span><del>Rp {{ number_format($minPrice, 0, ',', '.') }}</del></span>
                <span class="rounded-full bg-blush-600 px-2.5 py-1 text-[11px] font-bold text-white">Diskon {{ $template->discount_label }}</span>
            @endif
        @endif
        @if (Route::has('gift.demo'))
            <a href="{{ route('gift.demo', $template->slug) }}" target="_blank" rel="noopener"
               class="text-xs font-semibold text-blush-700 underline underline-offset-2">Lihat demo template ini</a>
        @endif
    </p>

    @if ($errors->any())
        <div id="error-summary" tabindex="-1" role="alert"
             class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-semibold">Ada {{ $errors->count() }} isian yang perlu diperbaiki.</p>
            <p class="mt-0.5 text-xs">Kolom yang bermasalah ditandai merah dan pesannya ada di bawah kolomnya.</p>
        </div>
    @endif

    <p id="draft-note" class="mt-6 hidden rounded-2xl bg-mint-100 px-4 py-3 text-xs text-emerald-900" role="status">
        Draf isianmu dipulihkan dari perangkat ini. Foto perlu dipilih ulang.
        <button type="button" id="draft-clear" class="ml-1 font-semibold underline underline-offset-2">Hapus draf</button>
    </p>

    <form id="gift-form" method="POST" action="{{ route('gift.store', $template->slug) }}" enctype="multipart/form-data"
          class="mt-6" data-draft-key="giftdraft:{{ $template->slug }}" data-has-errors="{{ $errors->any() ? '1' : '0' }}"
          data-max-uploads="{{ $phpMaxUploads }}" data-post-max="{{ $phpPostMax }}">
        @csrf

        {{-- ===================== DATA UMUM ===================== --}}
        <section class="mb-5 rounded-3xl bg-white p-5 ring-1 ring-lilac-100 sm:p-6" aria-labelledby="h-umum">
            <h2 id="h-umum" class="mb-4 font-display text-lg font-semibold">Data kado</h2>

            <div class="space-y-5">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label class="{{ $labelCls }}" for="recipient_name">Nama penerima <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input type="text" id="recipient_name" name="recipient_name" value="{{ old('recipient_name') }}"
                               maxlength="100" autocomplete="off" required
                               @error('recipient_name') aria-invalid="true" aria-describedby="recipient_name-err" @enderror
                               class="{{ $input($errors->has('recipient_name')) }}">
                        @error('recipient_name') <p id="recipient_name-err" class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $labelCls }}" for="sender_name">Nama pengirim <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input type="text" id="sender_name" name="sender_name" value="{{ old('sender_name', auth()->user()->name ?? '') }}"
                               maxlength="100" autocomplete="name" required
                               @error('sender_name') aria-invalid="true" aria-describedby="sender_name-err" @enderror
                               class="{{ $input($errors->has('sender_name')) }}">
                        @error('sender_name') <p id="sender_name-err" class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="{{ $labelCls }}" for="gift_title">Judul kado</label>
                    <input type="text" id="gift_title" name="gift_title" value="{{ old('gift_title') }}"
                           maxlength="255" placeholder="Special Gift For You"
                           @error('gift_title') aria-invalid="true" aria-describedby="gift_title-err" @enderror
                           class="{{ $input($errors->has('gift_title')) }}">
                    @error('gift_title') <p id="gift_title-err" class="{{ $errCls }}">{{ $message }}</p> @else <p class="{{ $helpCls }}">Boleh dikosongkan, nanti dipakai judul bawaan.</p> @enderror
                </div>

                <div>
                    <div class="flex items-end justify-between gap-3">
                        <label class="{{ $labelCls }} !mb-0" for="message_content">Isi pesan <span class="text-red-600" aria-hidden="true">*</span></label>
                        <span id="msg-count" class="text-xs text-muted" aria-live="polite">0 / 5000</span>
                    </div>
                    <textarea id="message_content" name="message_content" rows="6" maxlength="5000" required
                              placeholder="Tulis dari hati. Ceritakan kenangan yang paling kamu ingat."
                              @error('message_content') aria-invalid="true" aria-describedby="message_content-err" @enderror
                              class="mt-1.5 {{ $input($errors->has('message_content')) }}">{{ old('message_content') }}</textarea>
                    @error('message_content') <p id="message_content-err" class="{{ $errCls }}">{{ $message }}</p> @enderror

                    @if ($aiRoute)
                        <div class="mt-3 rounded-2xl bg-lilac-50 p-4 ring-1 ring-lilac-100">
                            <button type="button" id="ai-toggle" aria-expanded="false" aria-controls="ai-panel"
                                    class="min-h-[44px] text-sm font-semibold text-blush-700">✨ Bingung mau menulis apa? Minta contoh pesan</button>
                            <div id="ai-panel" class="mt-2 hidden space-y-3">
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <label class="block text-xs font-semibold">Nuansa
                                        <select id="ai-tone" class="mt-1 {{ $input() }} !py-2.5 !text-sm font-normal">
                                            <option value="romantis">Romantis</option>
                                            <option value="lucu">Lucu</option>
                                            <option value="haru">Haru</option>
                                            <option value="sopan">Sopan dan hangat</option>
                                        </select>
                                    </label>
                                    <label class="block text-xs font-semibold">2 atau 3 kata kunci kenangan
                                        <input id="ai-keywords" type="text" maxlength="120" placeholder="mis. nonton bareng, hujan, kopi"
                                               class="mt-1 {{ $input() }} !py-2.5 !text-sm font-normal">
                                    </label>
                                </div>
                                <button type="button" id="ai-run"
                                        class="min-h-[44px] rounded-full bg-ink px-5 text-xs font-semibold text-white transition hover:bg-ink/90 disabled:opacity-60">Buatkan 3 pilihan</button>
                                <div id="ai-results" class="space-y-2" aria-live="polite"></div>
                                <p class="text-xs text-muted">Pilihan ini hanya contoh. Kamu bebas mengubahnya sebelum lanjut.</p>
                            </div>
                        </div>
                    @endif
                </div>

                <div>
                    <label class="{{ $labelCls }}" for="whatsapp_number">Nomor WhatsApp untuk balasan <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input type="tel" id="whatsapp_number" name="whatsapp_number" value="{{ old('whatsapp_number') }}"
                           inputmode="tel" autocomplete="tel" placeholder="081234567890" required
                           aria-describedby="{{ $errors->has('whatsapp_number') ? 'whatsapp_number-err' : 'whatsapp_number-help' }}"
                           @error('whatsapp_number') aria-invalid="true" @enderror
                           class="{{ $input($errors->has('whatsapp_number')) }}">
                    @error('whatsapp_number')
                        <p id="whatsapp_number-err" class="{{ $errCls }}">{{ $message }}</p>
                    @else
                        <p id="whatsapp_number-help" class="{{ $helpCls }}">Boleh diawali 08 atau 62. Dipakai penerima untuk membalas kadomu.</p>
                    @enderror
                </div>

                @php $photoErr = $errors->first('photos') ?: $errors->first('photos.*'); @endphp
                <div>
                    <label class="{{ $labelCls }}" for="photos">Foto kenangan <span class="font-normal text-muted">(maks. {{ $maxPhotos }}, masing-masing {{ $maxPhotoMb }} MB)</span></label>
                    <input type="file" id="photos" name="photos[]" accept="image/*" multiple
                           data-max-files="{{ $maxPhotos }}" data-max-mb="{{ $maxPhotoMb }}"
                           data-msg="photos-msg" data-previews="photo-previews"
                           aria-describedby="photos-msg"
                           @if ($photoErr) aria-invalid="true" @endif
                           class="{{ $input((bool) $photoErr) }} file:mr-3 file:rounded-full file:border-0 file:bg-blush-100 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-blush-700">
                    <p id="photos-msg" class="{{ $photoErr ? $errCls : $helpCls }}" aria-live="polite">{{ $photoErr }}</p>
                    <div id="photo-previews" class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-6"></div>
                </div>
            </div>
        </section>

        {{-- ===================== FIELD KHUSUS TEMPLATE ===================== --}}
        @if (count($fields))
            <section class="mb-5 rounded-3xl bg-white p-5 ring-1 ring-lilac-100 sm:p-6" aria-labelledby="h-khusus">
                <h2 id="h-khusus" class="mb-4 font-display text-lg font-semibold">Detail khusus template ini</h2>

                <div class="space-y-5">
                @foreach ($fields as $f)
                    @php
                        $value  = old($f['key'], $f['default']);
                        $errMsg = $errors->first($f['key']) ?: $errors->first($f['key'] . '.*');
                        $id     = 'cf_' . $f['field'];
                        $has    = (bool) $errMsg;
                        $desc   = $has ? $id . '-err' : ($f['help'] ? $id . '-help' : null);
                        $reqStar = $f['required'] ? '<span class="text-red-600" aria-hidden="true">*</span>' : '';
                        $isGroup = in_array($f['type'], ['radio', 'checkbox', 'repeater'], true);
                    @endphp

                    <div>
                        {{-- Radio, checkbox, dan repeater tidak punya satu input tunggal, jadi memakai fieldset --}}
                        @if ($isGroup)
                            <fieldset @if ($desc) aria-describedby="{{ $desc }}" @endif>
                                <legend class="{{ $labelCls }}">{{ $f['label'] }} {!! $reqStar !!}</legend>
                        @else
                            <label class="{{ $labelCls }}" for="{{ $id }}">{{ $f['label'] }} {!! $reqStar !!}</label>
                        @endif

                        @switch($f['type'])
                            @case('textarea')
                                <textarea id="{{ $id }}" name="{{ $f['name'] }}" rows="5" placeholder="{{ $f['placeholder'] }}"
                                          @if ($desc) aria-describedby="{{ $desc }}" @endif @if ($has) aria-invalid="true" @endif
                                          class="{{ $input($has) }}" @required($f['required'])>{{ $value }}</textarea>
                                @break

                            @case('select')
                                <select id="{{ $id }}" name="{{ $f['name'] }}"
                                        @if ($desc) aria-describedby="{{ $desc }}" @endif @if ($has) aria-invalid="true" @endif
                                        class="{{ $input($has) }}" @required($f['required'])>
                                    <option value="">Pilih salah satu</option>
                                    @foreach ($f['options'] as $optValue => $optLabel)
                                        <option value="{{ $optValue }}" @selected((string) $value === (string) $optValue)>{{ $optLabel }}</option>
                                    @endforeach
                                </select>
                                @break

                            @case('radio')
                                <div class="flex flex-wrap gap-x-5 gap-y-1">
                                @foreach ($f['options'] as $optValue => $optLabel)
                                    <label class="flex min-h-[44px] items-center gap-2 text-sm">
                                        <input type="radio" name="{{ $f['name'] }}" value="{{ $optValue }}"
                                               class="h-4 w-4 text-blush-600 focus:ring-blush-600"
                                               @checked((string) $value === (string) $optValue) @required($f['required'])>
                                        {{ $optLabel }}
                                    </label>
                                @endforeach
                                </div>
                                @break

                            @case('checkbox')
                                <div class="flex flex-wrap gap-x-5 gap-y-1">
                                @foreach ($f['options'] as $optValue => $optLabel)
                                    <label class="flex min-h-[44px] items-center gap-2 text-sm">
                                        <input type="checkbox" name="{{ $f['name'] }}" value="{{ $optValue }}"
                                               class="h-4 w-4 rounded text-blush-600 focus:ring-blush-600"
                                               @checked(in_array((string) $optValue, array_map('strval', (array) $value), true))>
                                        {{ $optLabel }}
                                    </label>
                                @endforeach
                                </div>
                                @break

                            @case('file')
                                @php
                                    // Field foto jamak ditentukan controller dari schema (multiple dan max_files)
                                    $multi    = !empty($f['multiple']);
                                    $maxFiles = $multi ? (int) ($f['max_files'] ?? $maxPhotos) : 1;
                                    $fileMb   = round(((int) ($f['max'] ?? 0)) / 1024, 1) ?: $maxPhotoMb;
                                    $describe = trim(($desc ? $desc . ' ' : '') . $id . '-msg');
                                @endphp
                                <input id="{{ $id }}" type="file" name="{{ $f['name'] }}{{ $multi ? '[]' : '' }}" accept="image/*"
                                       @if ($multi) multiple @endif
                                       data-max-files="{{ $maxFiles }}" data-max-mb="{{ $fileMb }}"
                                       data-msg="{{ $id }}-msg" data-previews="{{ $id }}-prev"
                                       aria-describedby="{{ $describe }}" @if ($has) aria-invalid="true" @endif
                                       class="{{ $input($has) }} file:mr-3 file:rounded-full file:border-0 file:bg-blush-100 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-blush-700"
                                       @required($f['required'])>
                                <p id="{{ $id }}-msg" class="{{ $helpCls }}" aria-live="polite">@if ($multi)Pilih sampai {{ $maxFiles }} foto sekaligus (di HP, ketuk beberapa foto di galeri; di komputer, tahan Ctrl atau Shift). Maks. {{ $fileMb }} MB per foto.@else Maks. {{ $fileMb }} MB.@endif</p>
                                <div id="{{ $id }}-prev" class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-6"></div>
                                @break

                            @case('repeater')
                                @php
                                    $items = array_values((array) $value);
                                    $min   = max((int) ($f['min'] ?? 1), 1);
                                    $count = max(count($items), $min);
                                    $isCrossword = ($f['field'] === 'crossword');
                                @endphp
                                <div data-repeater data-max="{{ $f['max'] ?? 10 }}" data-min="{{ $min }}" data-label="{{ $f['label'] }}" data-is-crossword="{{ $isCrossword ? 'true' : 'false' }}">
                                    <div data-items class="space-y-3">
                                        @for ($i = 0; $i < $count; $i++)
                                            @if ($isCrossword)
                                                @php
                                                    $itemVal = is_array($items[$i] ?? null) ? $items[$i] : ['clue' => '', 'answer' => ''];
                                                @endphp
                                                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-2 rounded-2xl bg-lilac-50/50 p-3 ring-1 ring-lilac-100" data-row>
                                                    <div class="flex-1 w-full space-y-2">
                                                        <input type="text" name="custom_fields[{{ $f['field'] }}][{{ $i }}][clue]" value="{{ $itemVal['clue'] ?? '' }}" maxlength="255"
                                                               placeholder="Pertanyaan / Petunjuk (Clue)" aria-label="Pertanyaan nomor {{ $i + 1 }}"
                                                               @if ($has) aria-invalid="true" @endif class="{{ $input($has) }} !py-2.5 !text-sm" data-name-template="custom_fields[{{ $f['field'] }}][__INDEX__][clue]">
                                                        <input type="text" name="custom_fields[{{ $f['field'] }}][{{ $i }}][answer]" value="{{ $itemVal['answer'] ?? '' }}" maxlength="50"
                                                               placeholder="Jawaban (Huruf Kapital Tanpa Spasi)" aria-label="Jawaban nomor {{ $i + 1 }}"
                                                               @if ($has) aria-invalid="true" @endif class="{{ $input($has) }} !py-2.5 !text-sm font-mono uppercase" data-name-template="custom_fields[{{ $f['field'] }}][__INDEX__][answer]"
                                                               oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '')">
                                                    </div>
                                                    <button type="button" data-remove aria-label="Hapus soal nomor {{ $i + 1 }}"
                                                            class="grid h-10 w-10 shrink-0 place-items-center rounded-full text-muted ring-1 ring-lilac-200 hover:text-red-600 self-center">×</button>
                                                </div>
                                            @else
                                                <div class="flex items-center gap-2" data-row>
                                                    <input type="text" name="{{ $f['name'] }}" value="{{ $items[$i] ?? '' }}" maxlength="255"
                                                           placeholder="{{ $f['placeholder'] }}" aria-label="{{ $f['label'] }} nomor {{ $i + 1 }}"
                                                           @if ($has) aria-invalid="true" @endif class="{{ $input($has) }}" data-name-template="{{ $f['name'] }}">
                                                    <button type="button" data-remove aria-label="Hapus isian nomor {{ $i + 1 }}"
                                                            class="grid h-11 w-11 shrink-0 place-items-center rounded-full text-muted ring-1 ring-lilac-200 hover:text-red-600">×</button>
                                                </div>
                                            @endif
                                        @endfor
                                    </div>
                                    <button type="button" data-add class="mt-3 min-h-[44px] text-sm font-semibold text-blush-700">+ Tambah {{ $isCrossword ? 'soal' : 'isian' }}</button>
                                    <span data-limit class="ml-2 hidden text-xs text-muted">Sudah mencapai batas.</span>
                                </div>
                                @break

                            @case('color')
                                <input id="{{ $id }}" type="color" name="{{ $f['name'] }}" value="{{ $value ?: '#ff7aa2' }}"
                                       class="h-11 w-20 rounded-xl border-0 bg-white p-1 ring-1 ring-lilac-200">
                                @break

                            @default {{-- text, number, date, url, email --}}
                                <input id="{{ $id }}" type="{{ $f['type'] }}" name="{{ $f['name'] }}" value="{{ $value }}"
                                       placeholder="{{ $f['placeholder'] }}"
                                       @if ($desc) aria-describedby="{{ $desc }}" @endif @if ($has) aria-invalid="true" @endif
                                       @if ($f['type'] === 'number' && $f['min'] !== null) min="{{ $f['min'] }}" @endif
                                       @if ($f['type'] === 'number' && $f['max'] !== null) max="{{ $f['max'] }}" @endif
                                       class="{{ $input($has) }}" @required($f['required'])>
                        @endswitch

                        @if ($isGroup) </fieldset> @endif

                        @if ($has)
                            <p id="{{ $id }}-err" class="{{ $errCls }}">{{ $errMsg }}</p>
                        @elseif ($f['help'])
                            <p id="{{ $id }}-help" class="{{ $helpCls }}">{{ $f['help'] }}</p>
                        @endif
                    </div>
                @endforeach
                </div>
            </section>
        @endif

        {{-- Bilah kirim menempel di bawah layar agar selalu terjangkau di HP --}}
        <div class="sticky bottom-0 -mx-5 border-t border-lilac-100 bg-white/95 px-5 py-3 backdrop-blur sm:mx-0 sm:rounded-3xl sm:border sm:px-6"
             style="padding-bottom:max(.75rem, env(safe-area-inset-bottom))">
            <p id="upload-limit-msg" role="alert" class="mb-2 hidden rounded-2xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-800"></p>
            <button type="submit" id="submit-btn"
                    class="min-h-[48px] w-full rounded-full bg-ink px-6 text-sm font-semibold text-white shadow-lift transition hover:bg-ink/90 disabled:cursor-wait disabled:opacity-70">
                Lihat pratinjau kado
            </button>
            <p class="mt-2 text-center text-xs text-muted">Kamu bisa memeriksa hasilnya dulu. Belum ada pembayaran di langkah ini.</p>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('gift-form');
    if (!form) return;
    var KEY = form.dataset.draftKey;

    /* ---------- Fokus ke isian bermasalah setelah validasi server ---------- */
    if (form.dataset.hasErrors === '1') {
        var bad = form.querySelector('[aria-invalid="true"]');
        var summary = document.getElementById('error-summary');
        if (summary) summary.scrollIntoView({ block: 'center' });
        if (bad) setTimeout(function () { bad.focus({ preventScroll: false }); }, 150);
    }

    /* ---------- Penghitung karakter pesan ---------- */
    var msg = document.getElementById('message_content');
    var cnt = document.getElementById('msg-count');
    function count() { cnt.textContent = msg.value.length + ' / ' + (msg.maxLength || 5000); }
    if (msg && cnt) { msg.addEventListener('input', count); count(); }

    /* ---------- Rapikan nomor WhatsApp (spasi dan strip dibuang) ---------- */
    var wa = document.getElementById('whatsapp_number');
    if (wa) wa.addEventListener('blur', function () { wa.value = wa.value.replace(/[\s\-().]/g, ''); });

    /* ---------- Foto: validasi jumlah dan ukuran di browser, plus pratinjau (semua input foto) ---------- */
    var HELP = 'mt-1.5 text-xs leading-relaxed text-muted';
    var ERR  = 'mt-1.5 text-xs font-medium text-red-600';

    function bindPhotos(input) {
        var msgEl = document.getElementById(input.dataset.msg);
        var prevEl = document.getElementById(input.dataset.previews);
        if (!msgEl || !prevEl) return;
        var urls = [];
        var hint = input.getAttribute('aria-invalid') ? '' : msgEl.textContent;

        input.addEventListener('change', function () {
            urls.forEach(function (u) { URL.revokeObjectURL(u); }); urls = []; prevEl.innerHTML = '';
            var maxFiles = +input.dataset.maxFiles, maxBytes = +input.dataset.maxMb * 1048576;
            var files = Array.prototype.slice.call(input.files);
            var problem = '';

            if (files.length > maxFiles) {
                problem = 'Maksimal ' + maxFiles + ' foto. Pilih ulang.';
            } else {
                var big = files.filter(function (f) { return f.size > maxBytes; });
                if (big.length) problem = big[0].name + ' lebih dari ' + input.dataset.maxMb + ' MB. Pilih foto yang lebih kecil.';
            }
            if (problem) {
                input.value = '';
                msgEl.textContent = problem; msgEl.className = ERR;
                input.setAttribute('aria-invalid', 'true');
                return;
            }

            input.removeAttribute('aria-invalid');
            msgEl.className = HELP;
            msgEl.textContent = files.length > 1 ? files.length + ' foto dipilih.' : (files.length === 1 ? '1 foto dipilih.' : hint);

            files.forEach(function (f) {
                var u = URL.createObjectURL(f); urls.push(u);
                var img = document.createElement('img');
                img.src = u; img.alt = ''; img.className = 'aspect-square w-full rounded-xl object-cover ring-1 ring-lilac-100';
                prevEl.appendChild(img);
            });
        });
    }
    form.querySelectorAll('input[type=file][data-max-files]').forEach(bindPhotos);

    /* ---------- Repeater: tambah dan hapus (Mendukung Crossword / TTS & Teks Biasa) ---------- */
    function refreshRepeater(box) {
        var rows = box.querySelectorAll('[data-row]');
        var min = +box.dataset.min, max = +box.dataset.max;
        var isCrossword = box.dataset.isCrossword === 'true';

        rows.forEach(function (row, i) {
            if (isCrossword) {
                var clueInput = row.querySelector('input[data-name-template*="[clue]"]');
                var ansInput = row.querySelector('input[data-name-template*="[answer]"]');
                if (clueInput) {
                    clueInput.name = clueInput.dataset.nameTemplate.replace('__INDEX__', i);
                    clueInput.setAttribute('aria-label', 'Pertanyaan nomor ' + (i + 1));
                }
                if (ansInput) {
                    ansInput.name = ansInput.dataset.nameTemplate.replace('__INDEX__', i);
                    ansInput.setAttribute('aria-label', 'Jawaban nomor ' + (i + 1));
                }
                var rm = row.querySelector('[data-remove]');
                if (rm) {
                    rm.setAttribute('aria-label', 'Hapus soal nomor ' + (i + 1));
                    rm.classList.toggle('invisible', rows.length <= min);
                }
            } else {
                var input = row.querySelector('input'), rm = row.querySelector('[data-remove]');
                if (input && input.dataset.nameTemplate) {
                    input.name = input.dataset.nameTemplate;
                }
                if (input) input.setAttribute('aria-label', box.dataset.label + ' nomor ' + (i + 1));
                if (rm) {
                    rm.setAttribute('aria-label', 'Hapus isian nomor ' + (i + 1));
                    rm.classList.toggle('invisible', rows.length <= min);
                }
            }
        });
        var addBtn = box.querySelector('[data-add]');
        var limitSpan = box.querySelector('[data-limit]');
        if (addBtn) addBtn.classList.toggle('hidden', rows.length >= max);
        if (limitSpan) limitSpan.classList.toggle('hidden', rows.length < max);
    }
    document.querySelectorAll('[data-repeater]').forEach(refreshRepeater);

    form.addEventListener('click', function (e) {
        var add = e.target.closest('[data-add]'), rm = e.target.closest('[data-remove]');
        if (add) {
            var box = add.closest('[data-repeater]'), items = box.querySelector('[data-items]');
            if (items.children.length >= +box.dataset.max) return;
            var clone = items.firstElementChild.cloneNode(true);
            var inputs = clone.querySelectorAll('input');
            inputs.forEach(function (input) {
                input.value = '';
                input.removeAttribute('aria-invalid');
                input.classList.remove('ring-2', 'ring-red-500');
                input.classList.add('ring-1', 'ring-lilac-200');
            });
            items.appendChild(clone);
            refreshRepeater(box);
            if (inputs.length) inputs[0].focus();
        } else if (rm) {
            var b = rm.closest('[data-repeater]');
            if (b.querySelectorAll('[data-row]').length <= +b.dataset.min) return;
            rm.closest('[data-row]').remove();
            refreshRepeater(b);
        }
    });

    /* ---------- Draf otomatis (teks saja; foto dan pilihan ganda tidak disimpan) ---------- */
    var fields = Array.prototype.slice.call(form.querySelectorAll(
        'input[type=text],input[type=tel],input[type=number],input[type=date],input[type=url],input[type=email],textarea,select'
    )).filter(function (el) { return el.id && !el.closest('[data-repeater]') && el.id.indexOf('ai-') !== 0; });

    function loadDraft() {
        try { return JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (e) { return null; }
    }
    function saveDraft() {
        try {
            var data = {};
            fields.forEach(function (el) { if (el.value) data[el.id] = el.value; });
            if (Object.keys(data).length) localStorage.setItem(KEY, JSON.stringify(data));
            else localStorage.removeItem(KEY);
        } catch (e) {}
    }
    var note = document.getElementById('draft-note');
    if (form.dataset.hasErrors !== '1') {
        var draft = loadDraft(), restored = false;
        if (draft) fields.forEach(function (el) {
            if (draft[el.id] && !el.value) { el.value = draft[el.id]; restored = true; }
        });
        if (restored) { note.classList.remove('hidden'); if (msg) count(); }
    }
    var t; form.addEventListener('input', function () { clearTimeout(t); t = setTimeout(saveDraft, 400); });
    var clear = document.getElementById('draft-clear');
    if (clear) clear.addEventListener('click', function () {
        try { localStorage.removeItem(KEY); } catch (e) {}
        fields.forEach(function (el) { if (el.tagName === 'SELECT') el.selectedIndex = 0; else el.value = ''; });
        note.classList.add('hidden'); if (msg) count();
    });

    /* ---------- Kirim: cek batas unggahan server, lalu cegah kirim ganda ----------
       Draf teks SENGAJA tidak dihapus di sini: kalau customer kembali dari
       halaman pratinjau untuk memperbaiki isian, teksnya terisi lagi. */
    var btn = document.getElementById('submit-btn');
    var limitMsg = document.getElementById('upload-limit-msg');
    form.addEventListener('submit', function (e) {
        var totalFiles = 0, totalBytes = 0;
        form.querySelectorAll('input[type=file]').forEach(function (inp) {
            Array.prototype.forEach.call(inp.files, function (f) { totalFiles++; totalBytes += f.size; });
        });
        var maxUploads = +form.dataset.maxUploads || 0, postMax = +form.dataset.postMax || 0, problem = '';

        if (maxUploads && totalFiles > maxUploads) {
            problem = 'Total foto yang dipilih (' + totalFiles + ') melebihi batas server (' + maxUploads + ' file per kiriman). Kurangi sebagian foto.';
        } else if (postMax && totalBytes > postMax * 0.95) {
            problem = 'Total ukuran foto (' + (totalBytes / 1048576).toFixed(1) + ' MB) terlalu besar untuk satu kiriman. Kurangi jumlah atau perkecil fotonya.';
        }
        if (problem) {
            e.preventDefault();
            limitMsg.textContent = problem; limitMsg.classList.remove('hidden');
            limitMsg.scrollIntoView({ block: 'center', behavior: 'smooth' });
            return;
        }
        limitMsg.classList.add('hidden');

        btn.disabled = true; btn.textContent = 'Memproses…';
    });
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) { btn.disabled = false; btn.textContent = 'Lihat pratinjau kado'; }
    });

    /* ---------- Contoh pesan (opsional, aktif jika route gift.ai.message ada) ---------- */
    var aiToggle = document.getElementById('ai-toggle');
    if (aiToggle) {
        var panel = document.getElementById('ai-panel'), run = document.getElementById('ai-run'),
            out = document.getElementById('ai-results');
        aiToggle.addEventListener('click', function () {
            var open = aiToggle.getAttribute('aria-expanded') !== 'true';
            aiToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            panel.classList.toggle('hidden', !open);
        });

        // Cadangan statis jika layanan gagal, supaya pengguna tidak buntu
        function fallback(to, from, tone) {
            var n = to || 'kamu', s = from || 'aku';
            var base = {
                romantis: ['Untuk ' + n + ', terima kasih sudah jadi tempat paling nyaman untuk pulang. Semoga hari ini sehangat kamu. Dari ' + s + '.',
                           n + ', ada banyak hal yang belum sempat kuucapkan. Hari ini kuucapkan satu: aku bersyukur ada kamu.'],
                lucu:     ['Hai ' + n + '! Ini kado digital tanpa bungkus dan tanpa antre kasir. Isinya cuma satu: ' + s + ' sayang sama kamu.',
                           n + ', anggap ini kado yang tidak bisa kamu tukar tambah. Dari ' + s + '.'],
                haru:     ['Untuk ' + n + '. Terima kasih sudah selalu ada, bahkan di hari-hari yang tidak mudah. Dari ' + s + '.',
                           n + ', kalau bisa kuulang, aku tetap memilih jalan yang sama untuk bertemu kamu.'],
                sopan:    ['Halo ' + n + ', ada kado kecil dari ' + s + '. Semoga harimu menyenangkan dan penuh hal baik.',
                           'Untuk ' + n + ', terima kasih atas semuanya. Semoga kado sederhana ini membuatmu tersenyum. Salam, ' + s + '.']
            };
            return base[tone] || base.sopan;
        }

        function show(list) {
            out.innerHTML = '';
            list.slice(0, 3).forEach(function (text, i) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'block w-full rounded-2xl bg-white p-3 text-left text-sm leading-relaxed ring-1 ring-lilac-100 hover:ring-blush-600';
                b.textContent = text;
                b.setAttribute('aria-label', 'Pakai pilihan ' + (i + 1) + ': ' + text);
                b.addEventListener('click', function () {
                    if (msg.value.trim() && !confirm('Ganti isi pesan yang sudah kamu tulis?')) return;
                    msg.value = text; count(); msg.dispatchEvent(new Event('input', { bubbles: true })); msg.focus();
                });
                out.appendChild(b);
            });
        }

        run.addEventListener('click', function () {
            var to = document.getElementById('recipient_name').value.trim();
            var from = document.getElementById('sender_name').value.trim();
            var tone = document.getElementById('ai-tone').value;
            var kw = document.getElementById('ai-keywords').value.trim();
            run.disabled = true; run.textContent = 'Sedang menulis…';

            var token = document.querySelector('input[name=_token]').value;
            fetch(@json($aiRoute), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ template: @json($template->slug), recipient: to, sender: from, tone: tone, keywords: kw })
            })
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(function (d) {
                if (!d.suggestions || !d.suggestions.length) throw new Error('empty');
                show(d.suggestions);
            })
            .catch(function () { show(fallback(to, from, tone)); })
            .finally(function () { run.disabled = false; run.textContent = 'Buatkan 3 pilihan'; });
        });
    }
})();
</script>
@endpush