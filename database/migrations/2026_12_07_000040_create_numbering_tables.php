<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Grup 4: numbering_rules, numbering_rule_categories, numbering_sequences
 * Lihat NUMBERING-SPEC.md §3.1–3.3
 */
return new class extends Migration
{
    public function up(): void
    {
        // --- numbering_rules ---
        Schema::create('numbering_rules', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 200);
            $table->string('prefix', 20);
            $table->string('pattern', 200);
            $table->unsignedInteger('start_sequence')->default(1);
            $table->unsignedTinyInteger('padding')->default(2);
            $table->enum('reset_period', ['never', 'yearly', 'monthly'])->default('yearly');
            $table->tinyInteger('is_active')->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('is_active');
        });

        // --- numbering_rule_categories ---
        Schema::create('numbering_rule_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('numbering_rule_id');
            $table->string('document_category', 50);
            // is_default: 1 = seri bawaan; NULL = boleh dipakai tapi bukan default
            // MySQL: UNIQUE(document_category, is_default) mengizinkan banyak NULL
            $table->tinyInteger('is_default')->nullable();
            $table->timestamps();

            $table->foreign('numbering_rule_id')->references('id')->on('numbering_rules');
            // ON DELETE/UPDATE tidak disebutkan ERD -> RESTRICT (pertanyaan terbuka)

            // Nama index eksplisit agar tidak melebihi batas 64 karakter MySQL
            $table->unique(['numbering_rule_id', 'document_category'], 'uk_nrc_rule_category');
            // Unique(document_category, is_default) -- MySQL: banyak NULL diizinkan,
            // maksimal satu is_default=1 per kategori secara otomatis
            $table->unique(['document_category', 'is_default'], 'uk_nrc_category_default');
        });

        // --- numbering_sequences ---
        Schema::create('numbering_sequences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('numbering_rule_id');
            $table->unsignedSmallInteger('period_year');
            $table->unsignedInteger('last_number');
            $table->timestamps();

            $table->foreign('numbering_rule_id')->references('id')->on('numbering_rules');
            // ON DELETE/UPDATE tidak disebutkan ERD -> RESTRICT (pertanyaan terbuka)

            $table->unique(['numbering_rule_id', 'period_year'], 'uk_ns_rule_year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('numbering_sequences');
        Schema::dropIfExists('numbering_rule_categories');
        Schema::dropIfExists('numbering_rules');
    }
};