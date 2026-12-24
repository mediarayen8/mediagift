<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentSetting extends Model
{
    use HasFactory;

    /**
     * Nama tabel yang terhubung dengan model ini.
     * (Opsional jika nama tabelnya sudah berbentuk plural 'payment_settings')
     */
    protected $table = 'payment_settings';

    /**
     * Kolom-kolom yang diizinkan untuk diisi secara massal (mass assignment).
     */
    protected $fillable = [
        'gateway_code',
        'name',
        'account_number',
        'account_holder',
        'qr_image_path',
        'is_active',
    ];

    /**
     * Casting tipe data untuk kolom tertentu.
     */
    protected $casts = [
        'is_active' => 'boolean',
    ];
}