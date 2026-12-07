<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Grup 5: letter_types, signatories, letter_templates
 * letter_types: soft delete, FK default_numbering_rule_id → numbering_rules
 * letter_templates: P1 — tidak wajib untuk MVP core
 */
return new class extends Migration
{
    public function up(): void
    {
        // --- signatories (tidak ada FK ke tabel lain) ---
        Schema::create('signatories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->string('position_name', 200);
            $table->string('employee_number', 50)->nullable();
            $table->tinyInteger('is_active')->default(1);
            $table->timestamps();
        });

        // --- letter_types ---
        Schema::create('letter_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->string('code', 50)->nullable()->unique();
            $table->string('category', 50);
            $table->unsignedBigInteger('default_numbering_rule_id')->nullable();
            $table->tinyInteger('is_active')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('default_numbering_rule_id')
                  ->references('id')->on('numbering_rules');
            // ON DELETE/UPDATE tidak disebutkan ERD → RESTRICT (pertanyaan terbuka)

            $table->index('category');
            $table->index('default_numbering_rule_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_types');
        Schema::dropIfExists('signatories');
    }
};
