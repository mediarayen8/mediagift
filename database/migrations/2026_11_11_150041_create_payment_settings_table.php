<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('payment_settings', function (Blueprint $table) {
        $table->id();
        $table->string('gateway_code'); // qris, bca, mandiri, dana
        $table->string('name'); // Nama Bank / QRIS / E-Wallet
        $table->string('account_number')->nullable(); // No Rekening / No HP
        $table->string('account_holder')->nullable(); // Atas Nama
        $table->text('qr_image_path')->nullable(); // Path gambar QRIS
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_settings');
    }
};
