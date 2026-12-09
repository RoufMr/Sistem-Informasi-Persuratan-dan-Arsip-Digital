<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel audit_logs — append-only, tanpa deleted_at.
 * created_at NOT NULL (ERD §27).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action', 50);
            $table->string('module', 100);
            $table->string('record_type', 100)->nullable();
            $table->unsignedBigInteger('record_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('notes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            // ERD: created_at NOT NULL (append-only, tidak ada updated_at)
            $table->timestamp('created_at');

            $table->foreign('user_id')->references('id')->on('users');
            // ON DELETE SET NULL tidak disebutkan ERD → RESTRICT (pertanyaan terbuka)
            // Catatan: user bisa dihapus (soft delete), audit log NULL diizinkan

            $table->index('user_id');
            $table->index('action');
            $table->index('module');
            $table->index(['record_type', 'record_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
