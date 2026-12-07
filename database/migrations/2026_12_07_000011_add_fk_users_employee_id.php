<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah FK employee_id ke tabel users (setelah employees dibuat).
 * ERD: users.employee_id FK → employees.id (nullable)
 * ON DELETE/UPDATE tidak disebutkan ERD → RESTRICT (pertanyaan terbuka)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('employee_id')->references('id')->on('employees');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['employee_id']);
        });
    }
};
