<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Grup 1: units, positions, employees
 * Soft delete: units, positions, employees (DEC-A04)
 */
return new class extends Migration
{
    public function up(): void
    {
        // --- units ---
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->string('code', 50)->nullable()->unique(); // MySQL native NULL support
            $table->tinyInteger('is_active')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        // --- positions ---
        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->tinyInteger('is_active')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('unit_id')->references('id')->on('units');
            // ON DELETE/UPDATE tidak disebutkan di ERD → RESTRICT (pertanyaan terbuka)
        });

        // --- employees ---
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            // uk_employee_number: MySQL native NULL — banyak NULL diizinkan, non-NULL unik
            $table->string('employee_number', 50)->nullable();
            $table->string('name', 200);
            $table->unsignedBigInteger('position_id')->nullable();
            $table->string('rank', 100)->nullable();
            $table->string('grade', 50)->nullable();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->tinyInteger('is_active')->default(1);
            $table->timestamps();
            $table->softDeletes();

            // Named unique key (uk_employee_number)
            $table->unique('employee_number', 'uk_employee_number');

            $table->foreign('position_id')->references('id')->on('positions');
            $table->foreign('unit_id')->references('id')->on('units');

            $table->index('position_id');
            $table->index('unit_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
        Schema::dropIfExists('positions');
        Schema::dropIfExists('units');
    }
};
