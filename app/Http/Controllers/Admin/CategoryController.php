<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', '');

        $categories = Category::query()
            ->withCount([
                'templates',
                'templates as active_templates_count' => fn ($q) => $q->where('is_active', true),
            ])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = trim($request->q);
                $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%"));
            })
            ->when($status === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($status === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'total'    => Category::count(),
            'active'   => Category::where('is_active', true)->count(),
            'inactive' => Category::where('is_active', false)->count(),
            'empty'    => Category::doesntHave('templates')->count(),
        ];

        return view('admin.categories.index', compact('categories', 'stats'));
    }

    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => new Category(['is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $data['slug'] ?: $this->uniqueSlug($data['name']);

        $category = Category::create($data);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Kategori “{$category->name}” berhasil dibuat.");
    }

    public function edit(Category $category): View
    {
        $category->loadCount('templates');

        return view('admin.categories.form', compact('category'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validated($request, $category);
        $data['slug'] = $data['slug'] ?: $category->slug;

        $category->update($data);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Kategori “{$category->name}” berhasil diperbarui.");
    }

    public function toggle(Category $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', $category->is_active
            ? "Kategori “{$category->name}” ditampilkan."
            : "Kategori “{$category->name}” disembunyikan.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        // Di database, templates.category_id memakai ON DELETE CASCADE.
        // Menghapus kategori yang masih punya templat akan ikut MENGHAPUS templat itu
        // beserta paket, pesanan, dan kado di bawahnya. Jadi dicegah di sini.
        $count = $category->templates()->count();

        if ($count > 0) {
            return back()->with('error',
                "Kategori “{$category->name}” masih punya {$count} templat, jadi tidak bisa dihapus. "
                . 'Pindahkan templatnya ke kategori lain dulu, atau sembunyikan kategori ini.');
        }

        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Kategori “{$name}” dihapus.");
    }

    // ------------------------------------------------------------------

    private function validated(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'slug'        => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                              Rule::unique('categories', 'slug')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon'        => ['nullable', 'string', 'max:16'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'slug.regex'    => 'Slug hanya boleh huruf kecil, angka, dan tanda hubung (contoh: ulang-tahun).',
            'slug.unique'   => 'Slug ini sudah dipakai kategori lain.',
        ]);

        return [
            'name'        => trim($data['name']),
            'slug'        => $data['slug'] ?? null,
            'description' => $data['description'] ?? null,
            'icon'        => $data['icon'] ?? null,
            'is_active'   => $request->boolean('is_active'),
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'kategori';
        $slug = $base;
        $i    = 2;

        while (Category::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}