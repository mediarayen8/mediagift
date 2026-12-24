<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Relasi yang dibutuhkan di model lain:
 *   Order::payments()    -> hasMany(Payment::class)
 *   Order::package()     -> belongsTo(TemplatePackage::class, 'template_package_id')
 *   Template::category() -> belongsTo(Category::class)
 */
class GeneratedWebsite extends Model
{
    protected $guarded = [];

    protected $casts = [
        'form_snapshot' => 'array',
        'expired_at'    => 'datetime',
    ];

    /** Kolom uuid wajib diisi (NOT NULL, tanpa default), jadi dibuat otomatis saat kado dibuat. */
    protected static function booted(): void
    {
        static::creating(function (self $site) {
            if (empty($site->uuid)) {
                $site->uuid = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    // Di database, hubungan tersimpan di orders.generated_website_id
    // (generated_websites.order_id selalu NULL), jadi arahnya dari order ke website.
    public function order(): HasOne
    {
        return $this->hasOne(Order::class, 'generated_website_id');
    }

    public function personalization(): HasOne
    {
        return $this->hasOne(WebsitePersonalization::class);
    }

    /** Status yang sebenarnya: "published" tapi sudah lewat expired_at dihitung kedaluwarsa. */
    public function getEffectiveStatusAttribute(): string
    {
        if ($this->status === 'published' && $this->expired_at && $this->expired_at->isPast()) {
            return 'expired';
        }

        return $this->status;
    }

    public function getIsPaidAttribute(): bool
    {
        return $this->order?->status === 'paid';
    }

    public function getPublicUrlAttribute(): string
    {
        // Sesuaikan dengan route halaman publik kado Anda.
        return Route::has('gift.show')
            ? route('gift.show', $this->slug)
            : url('/gift/' . $this->slug);
    }

    public function scopeExpiringSoon(Builder $query, int $days = 3): Builder
    {
        return $query->where('status', 'published')
            ->whereBetween('expired_at', [now(), now()->addDays($days)]);
    }
}