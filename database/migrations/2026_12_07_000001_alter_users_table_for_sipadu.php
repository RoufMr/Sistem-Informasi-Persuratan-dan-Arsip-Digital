<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modifikasi tabel users bawaan Laravel agar sesuai ERD v1.3.
 * Migration bawaan (0001_01_01_000000) tidak diubah karena sudah Ran di dev DB.
 * Migration ini:
 *   - Menghapus kolom bawaan yang tidak ada di ERD: email_verified_at, remember_token
 *   - Menambah kolom ERD: employee_id, is_active, last_login_at, deleted_at
 *   - Menambah index: IDX(employee_id), IDX(is_active)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Hapus kolom bawaan Laravel yang tidak ada di ERD
            $table->dropColumn(['email_verified_at', 'remember_token']);
        });

        Schema::table('users', function (Blueprint $table) {
            // Tambah kolom ERD
            $table->unsignedBigInteger('employee_id')->nullable()->after('password');
            $table->tinyInteger('is_active')->default(1)->after('employee_id');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->softDeletes()->after('updated_at');

            // Index dengan nama eksplisit
            $table->index('employee_id', 'idx_users_employee_id');
            $table->index('is_active', 'idx_users_is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['employee_id', 'is_active', 'last_login_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable()->after('email');
            $table->rememberToken();
        });
    }
};