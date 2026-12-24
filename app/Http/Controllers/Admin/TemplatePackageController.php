<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Template;
use App\Models\TemplatePackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TemplatePackageController extends Controller
{
    public function index(Request $request): View
    {
        $packages = TemplatePackage::query()
            ->with('template:id,title,slug,is_active')
            ->withCount([
                'orders',
                'orders as paid_orders_count' => fn ($q) => $q->where('status', 'paid'),
            ])
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . trim($request->q) . '%'))
            ->when($request->filled('template_id'), fn ($q) => $q->where('template_id', $request->template_id))
            ->when($request->sort === 'termurah', fn ($q) => $q->orderBy('price'))
            ->when($request->sort === 'termahal', fn ($q) => $q->orderByDesc('price'))
            ->when(! in_array($request->sort, ['termurah', 'termahal'], true), fn ($q) => $q->orderBy('template_id')->orderBy('price'))
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'total'            => TemplatePackage::count(),
            'templates_total'  => Template::count(),
            'without_package'  => Template::doesntHave('packages')->count(),
            'min_price'        => TemplatePackage::min('price'),
            'max_price'        => TemplatePackage::max('price'),
        ];

        return view('admin.template-packages.index', [
            'packages'  => $packages,
            'stats'     => $stats,
            'templates' => Template::orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function create(Request $request): View
    {
        $package = new TemplatePackage([
            'template_id'   => $request->integer('template_id') ?: null,
            'duration_days' => 30,
        ]);

        return view('admin.template-packages.form', [
            'package'   => $package,
            'templates' => Template::orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $package = TemplatePackage::create($this->validated($request));

        return redirect()
            ->route('admin.template-packages.index', ['template_id' => $package->template_id])
            ->with('success', "Paket “{$package->name}” berhasil dibuat.");
    }

    public function edit(TemplatePackage $package): View
    {
        $package->loadCount([
            'orders',
            'orders as paid_orders_count' => fn ($q) => $q->where('status', 'paid'),
        ]);

        return view('admin.template-packages.form', [
            'package'   => $package,
            'templates' => Template::orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function update(Request $request, TemplatePackage $package): RedirectResponse
    {
        $package->update($this->validated($request));

        return redirect()
            ->route('admin.template-packages.index', ['template_id' => $package->template_id])
            ->with('success', "Paket “{$package->name}” berhasil diperbarui.");
    }

    public function destroy(TemplatePackage $package): RedirectResponse
    {
        // Di database, orders.template_package_id punya ON DELETE CASCADE.
        // Menghapus paket yang sudah punya pesanan akan ikut MENGHAPUS pesanan
        // (termasuk yang sudah lunas), jadi dicegah di sini.
        if ($package->orders()->exists()) {
            return back()->with('error',
                "Paket “{$package->name}” sudah punya pesanan, jadi tidak bisa dihapus. "
                . 'Ubah harganya, atau buat paket baru dan biarkan paket lama tetap ada.');
        }

        $name = $package->name;
        $package->delete();

        return redirect()
            ->route('admin.template-packages.index')
            ->with('success', "Paket “{$name}” dihapus.");
    }

    // ------------------------------------------------------------------

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'template_id'   => ['required', 'exists:templates,id'],
            'name'          => ['required', 'string', 'max:255'],
            'price'         => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'limits'        => ['nullable', 'array', 'max:20'],
            'limits.*.key'   => ['nullable', 'regex:/^[A-Za-z][A-Za-z0-9_]*$/', 'max:50'],
            'limits.*.value' => ['nullable', 'string', 'max:100'],
        ], [
            'template_id.required'   => 'Pilih templat untuk paket ini.',
            'name.required'          => 'Nama paket wajib diisi.',
            'price.required'         => 'Harga wajib diisi (isi 0 kalau gratis).',
            'price.numeric'          => 'Harga harus berupa angka, tanpa titik atau “Rp”.',
            'duration_days.required' => 'Masa aktif wajib diisi.',
            'duration_days.min'      => 'Masa aktif minimal 1 hari.',
            'limits.*.key.regex'     => 'Nama batasan hanya boleh huruf, angka, dan garis bawah (contoh: max_photos).',
        ]);

        return [
            'template_id'    => $data['template_id'],
            'name'           => trim($data['name']),
            'price'          => $data['price'],
            'duration_days'  => $data['duration_days'],
            'features_limit' => $this->parseLimits($data['limits'] ?? []),
        ];
    }

    /**
     * Baris form (key + value) -> array fitur.
     * Value kosong atau "true" = fitur aktif, "false" = nonaktif,
     * angka disimpan sebagai angka, selain itu sebagai teks.
     */
    private function parseLimits(array $rows): array
    {
        $out = [];

        foreach ($rows as $row) {
            $key = trim($row['key'] ?? '');
            if ($key === '') {
                continue;
            }

            $raw   = trim((string) ($row['value'] ?? ''));
            $lower = strtolower($raw);

            $out[$key] = match (true) {
                $lower === '' || $lower === 'true' => true,
                $lower === 'false'                 => false,
                is_numeric($raw)                   => $raw + 0,
                default                            => $raw,
            };
        }

        return $out;
    }
}