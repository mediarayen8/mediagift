@extends('layouts.admin')

@section('title', 'Detail Kado Digital')
@section('header_title', $personalization?->gift_title ?? 'Detail Kado Digital')

@section('header_actions')
    <a href="{{ route('admin.generated-websites.index') }}" class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 md:px-4 py-2 rounded-xl transition">← <span class="hidden sm:inline">Kembali</span></a>
@endsection

@section('content')
@php
    $effective = $site->effective_status;
    $order     = $site->order;
    $payment   = $order?->payments?->sortByDesc('id')->first();
    $exp       = $site->expired_at;

    // Sisa masa aktif
    $left = $exp ? (int) ceil(($exp->timestamp - now()->timestamp) / 86400) : null;
    if (! $exp) {
        $leftLabel = 'Belum dimulai'; $leftTone = 'text-slate-400';
    } elseif ($exp->isPast()) {
        $n = abs($left);
        $leftLabel = $n > 0 ? "Berakhir {$n} hari lalu" : 'Berakhir hari ini'; $leftTone = 'text-rose-600';
    } else {
        $leftLabel = $left <= 0 ? 'Berakhir hari ini' : "Sisa {$left} hari"; $leftTone = $left <= 3 ? 'text-amber-600' : 'text-emerald-600';
    }

    // Metadata field (tipe & pilihan) dari snapshot, cadangannya skema templat
    $schema = is_array($site->form_snapshot) ? $site->form_snapshot : [];
    if (! $schema) {
        $tpl = $site->template?->form_schema;
        $schema = is_array($tpl) ? $tpl : (json_decode((string) $tpl, true) ?: []);
    }
    $meta = collect($schema)->filter(fn ($f) => is_array($f) && isset($f['field']))->keyBy('field');

    $card      = 'bg-white rounded-2xl border border-slate-100 shadow-sm p-5 sm:p-6';
    $cardTitle = 'text-sm font-extrabold text-slate-800 mb-4';
    $dt        = 'text-[11px] font-semibold text-slate-400';
    $btn       = 'inline-flex items-center justify-center gap-2 text-xs font-bold rounded-xl px-4 py-3 min-h-[44px] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-pink-300';
@endphp

{{-- ================= HERO ================= --}}
<section class="relative overflow-hidden rounded-3xl border border-pink-100 bg-gradient-to-br from-pink-50 via-white to-indigo-50 p-5 sm:p-7 mb-6">
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            @include('admin.generated-websites._badge', ['type' => 'site', 'value' => $effective])
            <h1 class="mt-3 text-xl sm:text-2xl font-extrabold text-slate-800 leading-tight break-words">{{ $personalization?->gift_title ?? 'Kado tanpa judul' }}</h1>
            @if($personalization)
                <p class="mt-1.5 text-sm text-slate-500">{{ $personalization->sender_name }} <span class="text-pink-400">→</span> {{ $personalization->recipient_name }}</p>
            @endif
        </div>
        <div class="text-4xl sm:text-5xl leading-none select-none" aria-hidden="true">🎁</div>
    </div>

    <dl class="mt-5 grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-3">
        <div class="bg-white/80 backdrop-blur rounded-2xl border border-white p-3.5">
            <dt class="{{ $dt }}">Masa aktif</dt>
            <dd class="mt-0.5 text-sm font-extrabold {{ $leftTone }}">{{ $leftLabel }}</dd>
            @if($exp)<dd class="text-[11px] text-slate-400">{{ $exp->format('d M Y, H:i') }}</dd>@endif
        </div>
        <div class="bg-white/80 backdrop-blur rounded-2xl border border-white p-3.5">
            <dt class="{{ $dt }}">Pembayaran</dt>
            <dd class="mt-1">@if($order) @include('admin.generated-websites._badge', ['type' => 'order', 'value' => $order->status]) @else <span class="text-xs text-slate-300">Tanpa pesanan</span> @endif</dd>
        </div>
        <div class="bg-white/80 backdrop-blur rounded-2xl border border-white p-3.5">
            <dt class="{{ $dt }}">Total</dt>
            <dd class="mt-0.5 text-sm font-extrabold text-slate-800 tabular-nums">{{ $order ? 'Rp ' . number_format($order->total_amount, 0, ',', '.') : '-' }}</dd>
        </div>
        <div class="bg-white/80 backdrop-blur rounded-2xl border border-white p-3.5">
            <dt class="{{ $dt }}">Templat</dt>
            <dd class="mt-0.5 text-sm font-extrabold text-slate-800 truncate">{{ $site->template?->title ?? '-' }}</dd>
        </div>
    </dl>

    <div class="mt-4 flex flex-col sm:flex-row gap-2">
        <input id="publicUrl" type="text" readonly value="{{ $site->public_url }}" aria-label="Tautan kado"
               class="flex-1 min-w-0 text-xs rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-600 focus:outline-none focus:ring-2 focus:ring-pink-200">
        <div class="grid grid-cols-2 sm:flex gap-2">
            <button type="button" id="copyUrl" class="{{ $btn }} bg-white border border-slate-200 text-slate-700 hover:bg-slate-50">Salin tautan</button>
            <a href="{{ $site->public_url }}" target="_blank" rel="noopener" class="{{ $btn }} bg-pink-500 hover:bg-pink-600 text-white shadow-md shadow-pink-200">Buka kado</a>
        </div>
    </div>
    @if($effective !== 'published')
        <p class="text-[11px] text-slate-400 mt-2">Kado ini tidak berstatus aktif, jadi penerima mungkin tidak bisa membukanya.</p>
    @endif
    <a href="#kelola" class="lg:hidden mt-3 {{ $btn }} w-full bg-slate-800 text-white hover:bg-slate-900">Perpanjang / ubah status ↓</a>
</section>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

    {{-- ================= Kolom kiri: isi kado ================= --}}
    <div class="lg:col-span-2 space-y-6 min-w-0">

        <section class="{{ $card }}">
            <h3 class="{{ $cardTitle }}">Pesan untuk penerima</h3>
            @if($personalization && $personalization->message_content)
                <blockquote class="bg-pink-50/70 border-l-4 border-pink-300 rounded-r-2xl px-4 py-3.5 text-sm text-slate-700 leading-relaxed whitespace-pre-line break-words">{{ $personalization->message_content }}</blockquote>
            @else
                <p class="text-xs text-slate-400">{{ $personalization ? 'Pelanggan tidak menulis pesan.' : 'Pelanggan belum mengisi personalisasi.' }}</p>
            @endif

            @if($whatsapp || $songUrl)
                <dl class="mt-4 grid sm:grid-cols-2 gap-3 text-xs">
                    @if($whatsapp)
                        <div class="bg-slate-50 rounded-xl px-4 py-3">
                            <dt class="{{ $dt }}">WhatsApp balasan</dt>
                            <dd class="font-semibold text-slate-700 mt-0.5">{{ $whatsapp }}</dd>
                        </div>
                    @endif
                    @if($songUrl)
                        <div class="bg-slate-50 rounded-xl px-4 py-3 min-w-0">
                            <dt class="{{ $dt }}">Lagu</dt>
                            <dd class="mt-0.5 truncate">
                                @if(preg_match('/^https?:\/\//i', $songUrl))
                                    <a href="{{ $songUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-pink-600 hover:underline">{{ $songUrl }}</a>
                                @else
                                    <span class="font-semibold text-slate-700">{{ $songUrl }}</span>
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>
            @endif
        </section>

        @if(count($customFields))
            <section class="{{ $card }}">
                <h3 class="{{ $cardTitle }}">Isian khusus templat</h3>
                <dl class="divide-y divide-slate-100">
                    @foreach($customFields as $field => $value)
                        @php
                            $m     = $meta[$field] ?? [];
                            $type  = $m['type'] ?? null;
                            $opts  = is_array($m['options'] ?? null) ? $m['options'] : [];
                            $label = $labels[$field] ?? \Illuminate\Support\Str::headline($field);
                            $items = is_array($value) ? array_values(array_filter($value, fn ($v) => is_scalar($v) && $v !== '')) : null;
                        @endphp
                        <div class="py-3.5 first:pt-0 last:pb-0">
                            <dt class="{{ $dt }} mb-1.5">{{ $label }}</dt>
                            <dd class="text-xs text-slate-700 break-words">
                                @if($items !== null)
                                    @if(! count($items))
                                        <span class="text-slate-300">-</span>
                                    @elseif($type === 'repeater')
                                        <ol class="list-decimal list-inside space-y-1 marker:text-pink-400 marker:font-bold">
                                            @foreach($items as $it)<li>{{ $it }}</li>@endforeach
                                        </ol>
                                    @else
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($items as $it)
                                                <span class="px-2.5 py-1 rounded-full bg-pink-50 text-pink-700 font-semibold border border-pink-100">{{ $opts[$it] ?? $it }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                @elseif(is_bool($value))
                                    {{ $value ? 'Ya' : 'Tidak' }}
                                @elseif($type === 'color' && preg_match('/^#[0-9a-f]{3,8}$/i', (string) $value))
                                    <span class="inline-flex items-center gap-2">
                                        <span class="w-5 h-5 rounded-full border border-slate-200" style="background: {{ $value }}"></span>
                                        <span class="font-semibold tabular-nums">{{ $value }}</span>
                                    </span>
                                @elseif($type === 'url' && preg_match('/^https?:\/\//i', (string) $value))
                                    <a href="{{ $value }}" target="_blank" rel="noopener noreferrer" class="text-pink-600 hover:underline break-all">{{ $value }}</a>
                                @elseif($value === null || $value === '')
                                    <span class="text-slate-300">-</span>
                                @else
                                    <span class="whitespace-pre-line">{{ $opts[(string) $value] ?? $value }}</span>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        <section class="{{ $card }}">
            <h3 class="{{ $cardTitle }}">Foto kenangan <span class="text-slate-300 font-semibold">({{ count($gallery) }})</span></h3>
            @if(count($gallery))
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 sm:gap-3">
                    @foreach($gallery as $url)
                        <button type="button" data-lightbox="{{ $url }}" aria-label="Perbesar foto {{ $loop->iteration }}"
                                class="block aspect-square rounded-2xl overflow-hidden bg-slate-100 border border-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-pink-300">
                            <img src="{{ $url }}" alt="Foto kenangan {{ $loop->iteration }}" loading="lazy" class="w-full h-full object-cover hover:scale-105 transition duration-300">
                        </button>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-slate-400">Tidak ada foto yang diunggah.</p>
            @endif
        </section>
    </div>

    {{-- ================= Kolom kanan: kelola ================= --}}
    <aside id="kelola" class="space-y-6 min-w-0 scroll-mt-24 lg:sticky lg:top-24">

        <section class="{{ $card }}">
            <h3 class="{{ $cardTitle }}">Perpanjang masa aktif</h3>
            <form method="POST" action="{{ route('admin.generated-websites.extend', $site) }}">
                @csrf @method('PATCH')
                <div class="flex gap-2 mb-3" role="group" aria-label="Pilihan cepat">
                    @foreach([7, 14, 30] as $d)
                        <button type="button" data-days="{{ $d }}" class="flex-1 text-xs font-bold rounded-xl border border-slate-200 bg-white hover:border-pink-300 hover:bg-pink-50 text-slate-600 py-2.5 transition">+{{ $d }} hari</button>
                    @endforeach
                </div>
                <div class="flex gap-2">
                    <div class="relative flex-1">
                        <input id="days" type="number" name="days" min="1" max="365" value="{{ old('days', 7) }}" required inputmode="numeric" aria-label="Jumlah hari perpanjangan"
                               class="w-full text-sm rounded-xl border border-slate-200 pl-4 pr-14 py-3 focus:outline-none focus:ring-2 focus:ring-pink-200 focus:border-pink-300">
                        <span class="absolute right-4 top-1/2 -translate-y-1/2 text-[11px] text-slate-400 pointer-events-none">hari</span>
                    </div>
                    <button type="submit" class="{{ $btn }} bg-pink-500 hover:bg-pink-600 text-white shadow-md shadow-pink-200">Perpanjang</button>
                </div>
            </form>
        </section>

        <section class="{{ $card }}">
            <h3 class="{{ $cardTitle }}">Status kado</h3>
            @if($effective === 'published')
                <form method="POST" action="{{ route('admin.generated-websites.status', $site) }}"
                      onsubmit="return confirm('Tangguhkan kado ini? Penerima tidak akan bisa membukanya.')">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="suspended">
                    <button type="submit" class="{{ $btn }} w-full bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200">Tangguhkan kado</button>
                </form>
                <p class="text-[11px] text-slate-400 mt-2">Penerima tidak bisa membuka kado sampai diaktifkan lagi.</p>
            @else
                <form method="POST" action="{{ route('admin.generated-websites.status', $site) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="published">
                    <button type="submit" class="{{ $btn }} w-full bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200">Aktifkan kado</button>
                </form>
                <p class="text-[11px] text-slate-400 mt-2">Butuh pesanan lunas dan masa aktif yang belum habis.</p>
            @endif
        </section>

        <section class="{{ $card }}">
            <h3 class="{{ $cardTitle }}">Pelanggan &amp; pesanan</h3>
            <dl class="space-y-3 text-xs">
                @php
                    $rows = [
                        'Pelanggan' => $site->user?->name ?? '-',
                        'Email'     => $site->user?->email ?? '-',
                        'Paket'     => $order?->package?->name ?? '-',
                        'Pesanan'   => $order?->order_number ?? 'Tanpa pesanan',
                        'Metode'    => $payment ? strtoupper($payment->payment_method) : '-',
                        'Dibuat'    => $site->created_at?->format('d M Y, H:i') ?? '-',
                    ];
                @endphp
                @foreach($rows as $k => $v)
                    <div class="flex items-baseline justify-between gap-4">
                        <dt class="text-slate-400 shrink-0">{{ $k }}</dt>
                        <dd class="font-semibold text-slate-700 text-right break-all">{{ $v }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <details class="bg-white rounded-2xl border border-rose-100 shadow-sm group">
            <summary class="cursor-pointer list-none flex items-center justify-between gap-3 p-5 sm:px-6 text-sm font-extrabold text-rose-600 select-none">
                Hapus kado
                <span class="text-rose-300 transition group-open:rotate-180" aria-hidden="true">▾</span>
            </summary>
            <div class="px-5 sm:px-6 pb-5">
                @if($canDelete)
                    <p class="text-[11px] text-slate-500 mb-3 leading-relaxed">Menghapus kado juga menghapus isi personalisasi dan semua fotonya. Tindakan ini tidak bisa dibatalkan.</p>
                    <form method="POST" action="{{ route('admin.generated-websites.destroy', $site) }}"
                          onsubmit="return confirm('Hapus kado ini beserta semua fotonya secara permanen?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="{{ $btn }} w-full bg-white hover:bg-rose-50 text-rose-600 border border-rose-200">Hapus permanen</button>
                    </form>
                @else
                    <p class="text-[11px] text-slate-500 leading-relaxed">Kado dengan pesanan lunas tidak bisa dihapus. Gunakan “Tangguhkan kado” bila perlu menonaktifkannya.</p>
                @endif
            </div>
        </details>
    </aside>
</div>

{{-- Lightbox foto --}}
<div id="lightbox" class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-900/85 p-4" role="dialog" aria-modal="true" aria-label="Pratinjau foto">
    <button type="button" id="lightboxClose" class="absolute top-4 right-4 w-11 h-11 rounded-full bg-white/10 hover:bg-white/20 text-white text-xl" aria-label="Tutup">✕</button>
    <img id="lightboxImg" src="" alt="" class="max-h-[88vh] max-w-full rounded-2xl shadow-2xl object-contain">
</div>
@endsection

@push('scripts')
<script>
    (function () {
        // Salin tautan
        var copyBtn = document.getElementById('copyUrl');
        var urlInput = document.getElementById('publicUrl');
        if (copyBtn && urlInput) {
            copyBtn.addEventListener('click', function () {
                var done = function () {
                    var old = copyBtn.textContent;
                    copyBtn.textContent = 'Tersalin ✓';
                    setTimeout(function () { copyBtn.textContent = old; }, 1800);
                };
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(urlInput.value).then(done);
                } else {
                    urlInput.select();
                    document.execCommand('copy');
                    done();
                }
            });
        }

        // Pilihan cepat hari perpanjangan
        var days = document.getElementById('days');
        document.querySelectorAll('[data-days]').forEach(function (b) {
            b.addEventListener('click', function () { if (days) days.value = b.getAttribute('data-days'); });
        });

        // Lightbox
        var box = document.getElementById('lightbox');
        var img = document.getElementById('lightboxImg');
        function setBox(src) {
            if (src) { img.src = src; box.classList.remove('hidden'); box.classList.add('flex'); document.body.style.overflow = 'hidden'; }
            else { box.classList.add('hidden'); box.classList.remove('flex'); img.src = ''; document.body.style.overflow = ''; }
        }
        document.querySelectorAll('[data-lightbox]').forEach(function (b) {
            b.addEventListener('click', function () { setBox(b.getAttribute('data-lightbox')); });
        });
        box.addEventListener('click', function (e) { if (e.target !== img) setBox(null); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setBox(null); });
    })();
</script>
@endpush