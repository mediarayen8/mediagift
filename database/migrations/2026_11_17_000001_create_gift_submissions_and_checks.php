<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Riwayat input customer. Hanya INSERT, tidak pernah UPDATE.
        Schema::create('gift_submissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('generated_website_id');
            $table->unsignedInteger('revision');
            $table->longText('payload');                     // JSON hasil normalisasi
            $table->char('payload_hash', 64);
            $table->char('schema_hash', 64)->nullable();     // hash templates.form_schema saat submit
            $table->string('source', 20)->default('customer'); // customer | admin
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['generated_website_id', 'revision']);
            $table->index(['generated_website_id', 'payload_hash']);
            $table->foreign('generated_website_id')
                ->references('id')->on('generated_websites')->cascadeOnDelete();
        });

        // Hasil pengecekan otomatis (satu baris per rule per run).
        Schema::create('gift_checks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('generated_website_id');
            $table->unsignedBigInteger('gift_submission_id')->nullable();
            $table->string('rule', 60);
            $table->boolean('passed');
            $table->string('severity', 10)->default('info'); // info | warning | blocker
            $table->text('message')->nullable();
            $table->longText('context')->nullable();         // JSON: expected/actual, dll
            $table->timestamp('created_at')->useCurrent();

            $table->index(['generated_website_id', 'created_at']);
            $table->foreign('generated_website_id')
                ->references('id')->on('generated_websites')->cascadeOnDelete();
        });

        Schema::table('generated_websites', function (Blueprint $table) {
            // not_submitted -> pending_check -> needs_review -> verified | rejected
            $table->string('review_status', 30)->default('not_submitted')->after('status');
            $table->string('risk_level', 10)->nullable()->after('review_status'); // low|medium|high
            $table->char('confirmed_hash', 64)->nullable()->after('risk_level');
            $table->timestamp('confirmed_at')->nullable()->after('confirmed_hash');
            $table->timestamp('checked_at')->nullable()->after('confirmed_at');

            $table->index('review_status');
        });
    }

    public function down(): void
    {
        Schema::table('generated_websites', function (Blueprint $table) {
            $table->dropIndex(['review_status']);
            $table->dropColumn(['review_status', 'risk_level', 'confirmed_hash', 'confirmed_at', 'checked_at']);
        });
        Schema::dropIfExists('gift_checks');
        Schema::dropIfExists('gift_submissions');
    }
};