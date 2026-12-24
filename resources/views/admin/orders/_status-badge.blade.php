{{-- Lencana status pesanan. Pakai: @include('admin.orders._status-badge', ['status' => $o->status]) --}}
@php
    $badgeMap = [
        'paid'             => ['Lunas',       'bg-emerald-50 text-emerald-700 ring-emerald-200', '✓'],
        'waiting_approval' => ['Perlu Dicek', 'bg-amber-50 text-amber-700 ring-amber-200',       '🔎'],
        'pending'          => ['Belum Bayar', 'bg-slate-50 text-slate-600 ring-slate-200',       '⏳'],
        'rejected'         => ['Ditolak',     'bg-rose-50 text-rose-700 ring-rose-200',          '✕'],
        'cancelled'        => ['Dibatalkan',  'bg-rose-50 text-rose-700 ring-rose-200',          '✕'],
        'failed'           => ['Gagal',       'bg-rose-50 text-rose-700 ring-rose-200',          '✕'],
    ];
    $badge = $badgeMap[$status] ?? [ucwords(str_replace('_', ' ', $status)), 'bg-slate-50 text-slate-600 ring-slate-200', '•'];
@endphp
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold ring-1 ring-inset whitespace-nowrap {{ $badge[1] }}">
    <span>{{ $badge[2] }}</span>{{ $badge[0] }}
</span>