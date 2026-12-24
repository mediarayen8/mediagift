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
        // Pastikan tabel generated_websites ada terlebih dahulu
        if (Schema::hasTable('generated_websites')) {
            if (!Schema::hasColumn('generated_websites', 'form_snapshot')) {
                Schema::table('generated_websites', function (Blueprint $table) {
                    // Salinan bentuk form (form_schema) saat kado dibuat,
                    // supaya kado lama tetap benar walau form_schema template diubah.
                    // Menempatkan kolom setelah kolom 'status' (sesuaikan jika perlu)
                    $table->json('form_snapshot')->nullable()->after('status');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('generated_websites')) {
            if (Schema::hasColumn('generated_websites', 'form_snapshot')) {
                Schema::table('generated_websites', function (Blueprint $table) {
                    $table->dropColumn('form_snapshot');
                });
            }
        }
    }
};