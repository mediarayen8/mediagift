<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'template_id',
        'template_package_id',
        'generated_website_id',
        'order_number',
        'subtotal',
        'discount',
        'total_amount',
        'status',
    ];

    /**
     * Relasi ke tabel User (Many to One).
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi ke tabel payments (One to Many).
     */
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Relasi ke GeneratedWebsite.
     */
    public function generatedWebsite()
    {
        return $this->belongsTo(GeneratedWebsite::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(TemplatePackage::class, 'template_package_id');
    }
}