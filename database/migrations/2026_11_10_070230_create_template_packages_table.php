<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('templates')->onDelete('cascade');
            $table->string('name'); // Contoh: Basic, Premium, Exclusive
            $table->decimal('price', 12, 2);
            $table->integer('duration_days')->default(30); // Masa aktif link dalam hari
            $table->json('features_limit')->nullable(); // Batasan fitur (jumlah foto, jenis game)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_packages');
    }
};