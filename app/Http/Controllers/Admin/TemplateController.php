<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Template;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TemplateController extends Controller
{
    /** Folder penyimpanan gambar yang diunggah lewat admin (disk public). */
    private const PREVIEW_DIR = 'template-previews';

    /** Batas diskon persen, supaya tidak ada pesanan Rp0 yang tetap meminta bukti bayar. */
    private const MAX_DISCOUNT_PERCENT = 90;

    /** Tipe isian yang bisa dipakai di form pelanggan. */
    public const TYPES = [
        'text'     => 'Teks pendek',
        'textarea' => 'Teks panjang',
        'number'   => 'Angka',
        'date'     => 'Tanggal',
        'url'      => 'Tautan (URL)',
        'select'   => 'Pilihan tunggal',
        'checkbox' => 'Pilihan ganda (centang)',
        'color'    => 'Warna',
        'file'     => 'Unggah file',
        'repeater' => 'Daftar isian berulang',
    ];

    public function index(Request $request)
    {
        $status     = $request->query('status');
        $search     = trim((string) $request->query('q'));
        $categoryId = $request->query('category_id');
        $paid       = fn ($q) => $q->where('orders.status', 'paid');

        $templates = Template::query()
            ->with('category:id,name')
            ->withCount([
                'packages',
                'generatedWebsites',
                'orders as paid_orders_count' => $paid,
            ])
            ->withMin('packages as min_price', 'price')
            ->withMax('packages as max_price', 'price')
            ->when($status === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($status === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $q->where(fn ($q) => $q->where('title', 'like', $like)
                    ->orWhere('slug', 'like', $like)
                    ->orWhere('description', 'like', $like));
            })
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'total'    => Template::count(),
            'active'   => Template::where('is_active', true)->count(),
            'inactive' => Template::where('is_active', false)->count(),
        ];

        $categories = Category::orderBy('name')->get(['id', 'name']);

        return view('admin.templates.index', compact('templates', 'stats', 'categories'));
    }

    public function create()
    {
        return view('admin.templates.form', $this->formData(new Template(['is_active' => true])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['demo_url'] = $data['demo_url'] ?: '/gift/demo/' . $data['slug'];

        if ($request->hasFile('preview_image')) {
            $data['preview_image'] = $request->file('preview_image')->store(self::PREVIEW_DIR, 'public');
        }

        $template = Template::create($data);

        return redirect()->route('admin.templates.edit', $template)
            ->with('success', 'Templat dibuat. Sekarang atur paket & harganya di menu Paket & Harga.');
    }

    public function edit(Template $template)
    {
        return view('admin.templates.form', $this->formData($template));
    }

    public function update(Request $request, Template $template)
    {
        $data = $this->validated($request, $template);
        $data['demo_url'] = $data['demo_url'] ?: '/gift/demo/' . $template->slug;

        $oldPath       = $template->preview_image;
        $deleteOldFile = false;

        if ($request->hasFile('preview_image')) {
            $data['preview_image'] = $request->file('preview_image')->store(self::PREVIEW_DIR, 'public');
            $deleteOldFile = true;
        } elseif ($request->boolean('remove_preview')) {
            $data['preview_image'] = null;
            $deleteOldFile = true;
        }

        try {
            $template->update($data);
        } catch (\Throwable $e) {
            // Update gagal: buang file baru yang sudah terlanjur diunggah, biarkan yang lama.
            if (isset($data['preview_image']) && $data['preview_image'] !== $oldPath) {
                $this->deleteFile($data['preview_image']);
            }
            throw $e;
        }

        // Hapus file lama hanya setelah data berhasil tersimpan.
        if ($deleteOldFile) {
            $this->deleteFile($oldPath);
        }

        return redirect()->route('admin.templates.edit', $template)
            ->with('success', 'Perubahan templat disimpan. Kado yang sudah dibuat tidak berubah karena memakai salinan formnya sendiri.');
    }

    public function toggle(Template $template)
    {
        $template->update(['is_active' => ! $template->is_active]);

        return back()->with('success', $template->is_active
            ? "Templat “{$template->title}” ditampilkan di katalog."
            : "Templat “{$template->title}” disembunyikan dari katalog.");
    }

    public function destroy(Template $template)
    {
        $orders = $template->orders()->count();
        $sites  = $template->generatedWebsites()->count();

        // Relasi ke pesanan & kado memakai ON DELETE CASCADE, jadi hapus hanya boleh kalau benar-benar belum dipakai.
        if ($orders > 0 || $sites > 0) {
            return back()->with('error', "Templat sudah dipakai ({$orders} pesanan, {$sites} kado) dan tidak bisa dihapus. Nonaktifkan saja.");
        }

        $path = $template->preview_image;
        $template->delete();
        $this->deleteFile($path);

        return redirect()->route('admin.templates.index')->with('success', 'Templat dihapus.');
    }

    // ------------------------------------------------------------------

    private function formData(Template $template): array
    {
        if ($template->exists) {
            $template->loadCount(['orders', 'generatedWebsites']);
        }

        $features = collect($template->features ?: [])->filter(fn ($f) => is_string($f))->values()->all();

        return [
            'template'   => $template,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'types'      => self::TYPES,
            'rows'       => array_values(array_filter((array) ($template->form_schema ?: []), 'is_array')),
            'features'   => $features ?: [''],
            // Harga termurah paket, untuk petunjuk di bagian diskon pada form
            'minPrice'   => $template->exists ? $template->packages()->min('price') : null,
        ];
    }

    private function validated(Request $request, ?Template $template = null): array
    {
        $rules = [
            'title'          => ['required', 'string', 'max:255'],
            'category_id'    => ['required', 'exists:categories,id'],
            'description'    => ['nullable', 'string', 'max:1000'],
            'demo_url'       => ['nullable', 'string', 'max:255'],
            'preview_image'  => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active'      => ['boolean'],
            'features'       => ['nullable', 'array', 'max:12'],
            'features.*'     => ['nullable', 'string', 'max:200'],
            'schema'         => ['nullable', 'array', 'max:40'],
            'schema.*.field' => ['required', 'regex:/^[a-z][a-z0-9_]{0,48}$/', 'distinct'],
            'schema.*.label' => ['required', 'string', 'max:150'],
            'schema.*.type'  => ['required', 'in:' . implode(',', array_keys(self::TYPES))],
            'schema.*.required'    => ['nullable', 'boolean'],
            'schema.*.min'         => ['nullable', 'integer', 'min:0', 'max:100000'],
            'schema.*.max'         => ['nullable', 'integer', 'min:0', 'max:100000'],
            'schema.*.placeholder' => ['nullable', 'string', 'max:200'],
            'schema.*.help'        => ['nullable', 'string', 'max:300'],
            'schema.*.default'     => ['nullable', 'string', 'max:200'],
            'schema.*.options'     => ['nullable', 'string', 'max:2000'],

            // Diskon (opsional): kosongkan "jenis diskon" untuk meniadakan diskon.
            'discount_type'      => ['nullable', 'in:percent,fixed'],
            'discount_value'     => [
                'required_with:discount_type', 'nullable', 'integer', 'min:1', 'max:100000000',
                Rule::when($request->input('discount_type') === 'percent', 'max:' . self::MAX_DISCOUNT_PERCENT),
            ],
            'discount_starts_at' => ['nullable', 'date'],
            'discount_ends_at'   => [
                'nullable', 'date',
                Rule::when($request->filled('discount_starts_at'), ['after:discount_starts_at']),
            ],
        ];

        if (! $template) {
            $rules['slug'] = ['required', 'alpha_dash:ascii', 'max:150', 'unique:templates,slug'];
        }

        $v = $request->validate($rules, [
            'schema.*.field.regex'    => 'Nama field harus huruf kecil/angka/garis bawah dan diawali huruf (contoh: nama_panggilan).',
            'schema.*.field.distinct' => 'Nama field tidak boleh kembar.',
            'schema.*.field.required' => 'Setiap field harus punya nama field.',
            'schema.*.label.required' => 'Setiap field harus punya label.',
            'discount_value.required_with' => 'Isi besar diskon, atau kosongkan jenis diskon bila tidak ingin memakai diskon.',
            'discount_value.max'           => 'Diskon persen maksimal ' . self::MAX_DISCOUNT_PERCENT . '%.',
            'discount_value.min'           => 'Besar diskon minimal 1.',
            'discount_ends_at.after'       => 'Tanggal berakhir harus setelah tanggal mulai.',
        ]);

        $hasDiscount = filled($v['discount_type'] ?? null);

        // Diskon nominal tidak boleh sama dengan atau melebihi harga paket termurah.
        if ($hasDiscount && $v['discount_type'] === 'fixed' && $template) {
            $minPrice = $template->packages()->min('price');

            if ($minPrice !== null && (int) $v['discount_value'] >= (float) $minPrice) {
                throw ValidationException::withMessages([
                    'discount_value' => 'Diskon nominal harus lebih kecil dari harga paket termurah (Rp ' . number_format($minPrice, 0, ',', '.') . ').',
                ]);
            }
        }

        $data = [
            'category_id' => $v['category_id'],
            'title'       => trim($v['title']),
            'description' => $v['description'] ?? null,
            'demo_url'    => filled($v['demo_url'] ?? null) ? trim($v['demo_url']) : null,
            'is_active'   => $request->boolean('is_active'),
            'features'    => array_values(array_filter(array_map(fn ($f) => trim((string) $f), $v['features'] ?? []), fn ($f) => $f !== '')),
            'form_schema' => $this->buildSchema($v['schema'] ?? []),

            'discount_type'      => $hasDiscount ? $v['discount_type'] : null,
            'discount_value'     => $hasDiscount ? (int) $v['discount_value'] : 0,
            'discount_starts_at' => $hasDiscount ? ($v['discount_starts_at'] ?? null) : null,
            'discount_ends_at'   => $hasDiscount ? ($v['discount_ends_at'] ?? null) : null,
        ];

        if (! $template) {
            $data['slug'] = $v['slug'];
        }

        return $data;
    }

    private function buildSchema(array $rows): array
    {
        $out = [];

        foreach (array_values($rows) as $i => $r) {
            $type = $r['type'];
            $f = [
                'field'    => $r['field'],
                'label'    => trim($r['label']),
                'type'     => $type,
                'required' => (bool) ($r['required'] ?? false),
            ];

            $min = ($r['min'] ?? '') !== '' ? (int) $r['min'] : null;
            $max = ($r['max'] ?? '') !== '' ? (int) $r['max'] : null;

            if ($min !== null && $max !== null && $min > $max) {
                throw ValidationException::withMessages(["schema.$i.min" => "Field “{$f['label']}”: nilai minimum tidak boleh lebih besar dari maksimum."]);
            }
            if ($min !== null) { $f['min'] = $min; }
            if ($max !== null) { $f['max'] = $max; }

            foreach (['placeholder', 'help', 'default'] as $k) {
                if (filled($r[$k] ?? null)) {
                    $f[$k] = trim($r[$k]);
                }
            }

            if (in_array($type, ['select', 'checkbox'], true)) {
                $opts = $this->parseOptions($r['options'] ?? '');
                if (! $opts) {
                    throw ValidationException::withMessages(["schema.$i.options" => "Field “{$f['label']}” butuh minimal satu pilihan."]);
                }
                $f['options'] = $opts;
            }

            $out[] = $f;
        }

        return $out;
    }

    /** "kunci=Label" per baris; tanpa "=" kuncinya dibuat dari label. */
    private function parseOptions(string $text): array
    {
        $opts = [];

        foreach (preg_split('/\R/', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (str_contains($line, '=')) {
                [$key, $label] = array_map('trim', explode('=', $line, 2));
                $key = Str::slug($key, '_');
            } else {
                $label = $line;
                $key   = Str::slug($line, '_');
            }
            if ($label === '') {
                continue;
            }
            $opts[$key !== '' ? $key : substr(md5($label), 0, 8)] = $label;
        }

        return $opts;
    }

    /**
     * Hapus file hanya jika berada di folder upload admin (template-previews/).
     * Gambar bawaan di public/images dan URL eksternal tidak pernah disentuh.
     */
    private function deleteFile(?string $path): void
    {
        if ($path && Str::startsWith($path, self::PREVIEW_DIR . '/')) {
            Storage::disk('public')->delete($path);
        }
    }
}