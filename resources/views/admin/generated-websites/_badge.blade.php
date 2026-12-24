@php
    $maps = [
        'site' => [
            'published' => ['Aktif', 'bg-emerald-50 text-emerald-700 border-emerald-100', 'bg-emerald-500'],
            'draft'     => ['Draf', 'bg-slate-100 text-slate-600 border-slate-200', 'bg-slate-400'],
            'suspended' => ['Ditangguhkan', 'bg-amber-50 text-amber-700 border-amber-100', 'bg-amber-500'],
            'expired'   => ['Kedaluwarsa', 'bg-rose-50 text-rose-700 border-rose-100', 'bg-rose-500'],
        ],
        'order' => [
            'paid'    => ['Lunas', 'bg-emerald-50 text-emerald-700 border-emerald-100', 'bg-emerald-500'],
            'pending' => ['Menunggu bayar', 'bg-amber-50 text-amber-700 border-amber-100', 'bg-amber-500'],
        ],
    ];
    [$label, $class, $dot] = $maps[$type][$value ?? ''] ?? [ucfirst($value ?? 'Tidak ada'), 'bg-slate-100 text-slate-500 border-slate-200', 'bg-slate-400'];
@endphp
<span class="inline-flex items-center gap-1.5 text-[10px] font-bold px-2.5 py-1 rounded-full border whitespace-nowrap {{ $class }}"><span class="w-1.5 h-1.5 rounded-full {{ $dot }}"></span>{{ $label }}</span>