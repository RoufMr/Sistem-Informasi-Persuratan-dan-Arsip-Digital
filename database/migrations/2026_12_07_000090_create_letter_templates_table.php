<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel letter_templates — P1, tidak wajib untuk MVP core. ERD §28.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->unsignedBigInteger('letter_type_id')->nullable();
            $table->string('category', 50);
            $table->longText('body');
            $table->unsignedSmallInteger('version')->default(1);
            $table->tinyInteger('is_active')->default(1);
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->foreign('letter_type_id')->references('id')->on('letter_types');
            $table->foreign('created_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_templates');
    }
};
