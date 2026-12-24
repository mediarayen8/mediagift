<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_personalizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('generated_website_id')->constrained('generated_websites')->onDelete('cascade');
            $table->string('sender_name');
            $table->string('recipient_name');
            $table->string('gift_title');
            $table->text('message_content')->nullable();
            $table->json('media_gallery')->nullable();     // Menyimpan array URL foto galeri
            $table->json('component_configs')->nullable(); // Menyimpan konfigurasi section, game, & musik
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_personalizations');
    }
};