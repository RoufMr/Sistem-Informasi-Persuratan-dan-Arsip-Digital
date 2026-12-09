<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel documents — tabel induk semua dokumen.
 * Soft delete aktif. Lihat ERD §17.
 * CHECK constraint ck_sequence_requires_series via DB::statement (MySQL 8.0.16+).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 50);
            $table->enum('numbering_mode', ['auto', 'manual'])->nullable(); // NULL = belum dipilih
            $table->unsignedBigInteger('numbering_rule_id')->nullable();
            $table->string('letter_number', 100)->nullable();
            $table->unsignedSmallInteger('numbering_year')->nullable();
            $table->unsignedInteger('sequence_number')->nullable();
            $table->date('document_date');
            $table->unsignedBigInteger('letter_type_id')->nullable(); // NR-04 nullable di DB
            $table->unsignedBigInteger('letter_nature_id')->nullable();
            $table->string('subject', 500)->nullable();
            $table->enum('status', ['draft', 'belum_lengkap', 'lengkap', 'final', 'salah_nomor', 'batal'])->default('draft');
            $table->tinyInteger('needs_review')->default(0);
            $table->string('legacy_source', 100)->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Named unique keys
            $table->unique(['numbering_rule_id', 'numbering_year', 'sequence_number'], 'uk_series_number');
            $table->unique('legacy_source', 'uk_legacy_source');

            // Foreign keys
            $table->foreign('numbering_rule_id')->references('id')->on('numbering_rules');
            $table->foreign('letter_type_id')->references('id')->on('letter_types');
            $table->foreign('letter_nature_id')->references('id')->on('letter_natures');
            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('updated_by')->references('id')->on('users');
            // ON DELETE/UPDATE tidak disebutkan ERD → RESTRICT (pertanyaan terbuka)

            // Indexes
            $table->index('document_type');
            $table->index(['document_type', 'status']);
            $table->index(['document_type', 'numbering_year']);
            $table->index('letter_number');
            $table->index('document_date');
            $table->index('created_by');
            $table->index('status');
            $table->index('needs_review');
        });

        // CHECK constraint — MySQL 8.0.16+ / MariaDB 10.2.1+
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'])) {
            DB::statement('ALTER TABLE documents ADD CONSTRAINT ck_sequence_requires_series
                CHECK (
                    sequence_number IS NULL
                    OR (numbering_rule_id IS NOT NULL AND numbering_year IS NOT NULL)
                )');
        } else {
            // Driver lain: lewati CHECK constraint
            \Log::warning('DB-1: ck_sequence_requires_series CHECK constraint tidak dibuat — driver bukan mysql/mariadb');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
