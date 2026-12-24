<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Template extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'title',
        'slug',
        'description',
        'preview_image',
        'demo_url',
        'is_active',
        'form_schema',
        'features',
        'discount_type',
        'discount_value',
        'discount_starts_at',
        'discount_ends_at',
    ];

    /**
     * Atribut yang harus di-cast ke tipe data tertentu.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'features'           => 'array',   // kolom JSON -> array PHP
        'form_schema'        => 'array',
        'is_active'          => 'boolean',
        'discount_value'     => 'integer',
        'discount_starts_at' => 'datetime',
        'discount_ends_at'   => 'datetime',
    ];

    /* ------------------------------------------------------------------ */
    /* Relasi                                                              */
    /* ------------------------------------------------------------------ */

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(TemplateVersion::class);
    }

    public function packages(): HasMany
    {
        return $this->hasMany(TemplatePackage::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Pesanan yang sudah lunas (dipakai kolom "Terjual" di halaman admin). */
    public function paidOrders(): HasMany
    {
        return $this->hasMany(Order::class)->where('status', 'paid');
    }

    public function generatedWebsites(): HasMany
    {
        return $this->hasMany(GeneratedWebsite::class);
    }

    /* ------------------------------------------------------------------ */
    /* Accessor                                                            */
    /* ------------------------------------------------------------------ */

    /**
     * URL gambar pratinjau untuk <img>. Dipakai halaman admin sebagai $t->preview_url.
     *
     * - kosong                            -> null (tampilan memakai ikon 🎁)
     * - URL penuh (http/https)            -> dipakai apa adanya
     * - path yang diawali images/         -> asset() dari folder public/
     * - selain itu (hasil upload admin)   -> asset('storage/...') lewat junction public/storage
     */
    protected function previewUrl(): Attribute
    {
        return Attribute::get(function () {
            $path = $this->preview_image;

            if (! $path) {
                return null;
            }

            if (Str::startsWith($path, ['http://', 'https://', '//'])) {
                return $path;
            }

            $path = ltrim($path, '/');

            if (Str::startsWith($path, 'images/')) {
                return asset($path);
            }

            return asset('storage/' . $path);
        });
    }

    /**
     * Label diskon untuk badge, mis. "-20%" atau "-Rp 5.000". Null bila tidak ada diskon aktif.
     */
    protected function discountLabel(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->hasActiveDiscount()) {
                return null;
            }

            return $this->discount_type === 'percent'
                ? '-' . $this->discount_value . '%'
                : '-Rp ' . number_format($this->discount_value, 0, ',', '.');
        });
    }

    /* ------------------------------------------------------------------ */
    /* Diskon                                                              */
    /* ------------------------------------------------------------------ */

    /** Apakah template ini sedang punya diskon yang berlaku (tipe, nilai, dan periode)? */
    public function hasActiveDiscount(): bool
    {
        if (! $this->discount_type || $this->discount_value <= 0) {
            return false;
        }

        $now = now();

        if ($this->discount_starts_at && $now->lt($this->discount_starts_at)) {
            return false;
        }

        if ($this->discount_ends_at && $now->gt($this->discount_ends_at)) {
            return false;
        }

        return true;
    }

    /** Besar potongan (dalam rupiah) untuk harga tertentu. Tidak pernah melebihi harga. */
    public function discountFor(float $price): float
    {
        if (! $this->hasActiveDiscount()) {
            return 0;
        }

        $potongan = $this->discount_type === 'percent'
            ? round($price * min($this->discount_value, 100) / 100)
            : (float) $this->discount_value;

        return min($potongan, $price);
    }

    /* ------------------------------------------------------------------ */
    /* Scope                                                               */
    /* ------------------------------------------------------------------ */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $term === ''
            ? $query
            : $query->where(fn (Builder $q) => $q
                ->where('title', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%"));
    }

    /**
     * Angka-angka yang ditampilkan kartu di halaman admin:
     * packages_count, min_price, max_price, paid_orders_count, generated_websites_count.
     */
    public function scopeWithAdminStats(Builder $query): Builder
    {
        return $query
            ->withCount([
                'packages',
                'generatedWebsites',
                'orders as paid_orders_count' => fn (Builder $q) => $q->where('status', 'paid'),
            ])
            ->withMin('packages as min_price', 'price')
            ->withMax('packages as max_price', 'price');
    }
}