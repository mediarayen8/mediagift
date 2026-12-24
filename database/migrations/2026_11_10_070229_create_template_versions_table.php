<?php

// database/migrations/xxxx_xx_xx_create_template_versions_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('template_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('templates')->onDelete('cascade');
            $table->string('version_number'); // e.g. "1.0.0"
            $table->json('component_structure'); // Menyimpan urutan & konfigurasi komponen
            $table->text('changelog')->nullable();
            $table->boolean('is_current')->default(true);
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('template_versions');
    }
};
