<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TemplatePackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'template_id',
        'name',
        'price',
        'duration_days',
        'features_limit',
    ];

    // PENTING: features_limit TIDAK boleh ada di sini sebagai 'array'.
    // Cast 'array' mengembalikan string untuk baris lama (id 2, 3, 12) yang
    // tersimpan sebagai JSON di dalam string. Accessor di bawah yang menanganinya.
    protected $casts = [
        'price'         => 'decimal:2',
        'duration_days' => 'integer',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'template_package_id');
    }

    /**
     * Dibaca selalu sebagai array, disimpan selalu sebagai JSON biasa.
     */
    protected function featuresLimit(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => self::decodeLimits($value),
            set: function ($value) {
                $arr = is_array($value) ? $value : self::decodeLimits($value);

                return $arr === [] ? '{}' : json_encode($arr, JSON_UNESCAPED_UNICODE);
            },
        );
    }

    public static function decodeLimits(mixed $value): array
    {
        for ($i = 0; $i < 3 && is_string($value); $i++) {
            $decoded = json_decode($value, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return [];
            }
            $value = $decoded;
        }

        return is_array($value) ? $value : [];
    }

    /* ------------------------------------------------------------------ */
    /* Diskon                                                              */
    /* ------------------------------------------------------------------ */

    /** Potongan (rupiah) untuk paket ini, dihitung dari diskon milik template. */
    protected function discountAmount(): Attribute
    {
        return Attribute::get(function () {
            $template = $this->template;

            return $template ? $template->discountFor((float) $this->price) : 0.0;
        });
    }

    /** Harga akhir setelah diskon (sama dengan price bila tidak ada diskon aktif). */
    protected function finalPrice(): Attribute
    {
        return Attribute::get(fn () => (float) $this->price - $this->discount_amount);
    }
}