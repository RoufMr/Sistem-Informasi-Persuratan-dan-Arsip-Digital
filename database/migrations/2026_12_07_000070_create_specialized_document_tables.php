<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel specialized dokumen:
 * outgoing_letters, incoming_letters, assignment_letters, assignment_letter_employees,
 * travel_orders, decrees, leave_requests, dispositions, document_files
 *
 * Semua nama index eksplisit agar tidak melebihi batas 64 karakter MySQL.
 * CHECK constraint dibuat via DB::statement untuk driver mysql/mariadb.
 * Lihat ERD paragraf 18-26.
 */
return new class extends Migration
{
    public function up(): void
    {
        // --- outgoing_letters ---
        Schema::create('outgoing_letters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('document_id')->unique();
            $table->string('recipient', 300)->nullable();
            $table->unsignedBigInteger('composer_id')->nullable();
            $table->string('composer_name_override', 200)->nullable();
            $table->timestamps();

            $table->foreign('document_id')->references('id')->on('documents');
            $table->foreign('composer_id')->references('id')->on('employees');

            $table->index('composer_id');
        });

        // --- incoming_letters ---
        Schema::create('incoming_letters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('document_id')->unique();
            $table->string('external_letter_number', 100);
            $table->date('received_date');
            $table->string('origin', 300);
            $table->timestamps();

            $table->foreign('document_id')->references('id')->on('documents');

            $table->index('external_letter_number');
            $table->index('received_date');
        });

        // --- assignment_letters ---
        // CHECK (end_date >= start_date) dibuat di bawah
        Schema::create('assignment_letters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('document_id')->unique();
            $table->text('activity_purpose');
            $table->string('destination', 300);
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedBigInteger('composer_id')->nullable();
            $table->string('composer_name_override', 200)->nullable();
            $table->timestamps();

            $table->foreign('document_id')->references('id')->on('documents');
            $table->foreign('composer_id')->references('id')->on('employees');

            $table->index('composer_id');
            $table->index(['start_date', 'end_date'], 'idx_al_dates');
        });

        // --- assignment_letter_employees ---
        // CHECK (employee_id IS NOT NULL OR manual_name IS NOT NULL) dibuat di bawah
        Schema::create('assignment_letter_employees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('assignment_letter_id');
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->string('manual_name', 200)->nullable();
            $table->string('manual_position', 200)->nullable();
            $table->string('manual_rank', 100)->nullable();
            $table->string('manual_grade', 50)->nullable();
            $table->string('manual_employee_number', 50)->nullable();
            $table->string('position_snapshot', 200)->nullable();
            $table->string('rank_snapshot', 100)->nullable();
            $table->string('grade_snapshot', 50)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->foreign('assignment_letter_id')
                  ->references('id')->on('assignment_letters')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees');

            $table->index('assignment_letter_id', 'idx_ale_al_id');
            $table->index('employee_id', 'idx_ale_emp_id');

            // Nama index eksplisit pendek
            $table->unique(['assignment_letter_id', 'employee_id'], 'uk_ale_al_emp');
        });

        // --- travel_orders ---
        // assignment_letter_employee_id NOT NULL -- SPD wajib dari Surat Tugas (DEC-N04)
        Schema::create('travel_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('document_id')->unique();
            $table->unsignedBigInteger('assignment_letter_employee_id');
            $table->string('rank_snapshot', 100)->nullable();
            $table->string('grade_snapshot', 50)->nullable();
            $table->string('position_snapshot', 200)->nullable();
            $table->date('departure_date');
            $table->date('return_date');
            $table->string('destination', 300);
            $table->text('purpose');
            $table->unsignedBigInteger('composer_id')->nullable();
            $table->string('composer_name_override', 200)->nullable();
            $table->timestamps();

            $table->foreign('document_id')->references('id')->on('documents');
            $table->foreign('assignment_letter_employee_id')
                  ->references('id')->on('assignment_letter_employees');
            $table->foreign('composer_id')->references('id')->on('employees');

            $table->index('assignment_letter_employee_id', 'idx_to_ale_id');
            $table->index(['departure_date', 'return_date'], 'idx_to_dates');
        });

        // --- decrees ---
        Schema::create('decrees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('document_id')->unique();
            $table->unsignedBigInteger('composer_id')->nullable();
            $table->string('composer_name_override', 200)->nullable();
            $table->timestamps();

            $table->foreign('document_id')->references('id')->on('documents');
            $table->foreign('composer_id')->references('id')->on('employees');

            $table->index('composer_id');
        });

        // --- leave_requests ---
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('document_id')->unique();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('leave_type_id');
            $table->string('position_snapshot', 200)->nullable();
            $table->unsignedSmallInteger('duration_days')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedBigInteger('composer_id')->nullable();
            $table->string('composer_name_override', 200)->nullable();
            $table->timestamps();

            $table->foreign('document_id')->references('id')->on('documents');
            $table->foreign('employee_id')->references('id')->on('employees');
            $table->foreign('leave_type_id')->references('id')->on('leave_types');
            $table->foreign('composer_id')->references('id')->on('employees');

            $table->index('employee_id');
            $table->index('leave_type_id');
            $table->index(['start_date', 'end_date'], 'idx_lr_dates');
        });

        // --- dispositions ---
        // CHECK (employee_id IS NOT NULL OR recipient_name IS NOT NULL) dibuat di bawah
        Schema::create('dispositions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('incoming_letter_id');
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->string('recipient_name', 200)->nullable();
            $table->text('instruction')->nullable();
            $table->date('disposition_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('incoming_letter_id')
                  ->references('id')->on('incoming_letters')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees');

            $table->index('incoming_letter_id');
            $table->index('employee_id');
        });

        // --- document_files ---
        Schema::create('document_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('document_id');
            $table->enum('storage_type', ['local', 'external_link'])->default('local');
            $table->string('original_name', 255)->nullable();
            $table->string('stored_name', 255)->nullable()->unique();
            $table->string('path', 500)->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('hash', 64)->nullable();
            $table->string('external_url', 1000)->nullable();
            $table->unsignedSmallInteger('version')->default(1);
            $table->enum('status', ['active', 'superseded'])->default('active');
            $table->unsignedBigInteger('uploaded_by');
            $table->timestamps();

            $table->foreign('document_id')->references('id')->on('documents');
            $table->foreign('uploaded_by')->references('id')->on('users');

            // DEC-D01: versi unik per dokumen — mencegah versi ganda saat upload paralel
            $table->unique(['document_id', 'version'], 'uk_document_version');

            $table->index(['document_id', 'status'], 'idx_df_doc_status');
            $table->index('uploaded_by');
            $table->index('hash');
        });

        // ============================================================
        // CHECK constraints -- hanya untuk driver mysql / mariadb
        // ============================================================
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'])) {
            // assignment_letters: end_date >= start_date
            DB::statement('ALTER TABLE assignment_letters
                ADD CONSTRAINT ck_assignment_dates
                CHECK (end_date >= start_date)');

            // assignment_letter_employees: employee_id IS NOT NULL OR manual_name IS NOT NULL
            DB::statement('ALTER TABLE assignment_letter_employees
                ADD CONSTRAINT ck_ale_identity
                CHECK (employee_id IS NOT NULL OR manual_name IS NOT NULL)');

            // dispositions: employee_id IS NOT NULL OR recipient_name IS NOT NULL
            DB::statement('ALTER TABLE dispositions
                ADD CONSTRAINT ck_disposition_recipient
                CHECK (employee_id IS NOT NULL OR recipient_name IS NOT NULL)');

            // document_files: storage_type constraints
            DB::statement("ALTER TABLE document_files
                ADD CONSTRAINT ck_document_files_storage
                CHECK (
                    (storage_type = 'local'
                        AND stored_name IS NOT NULL
                        AND path IS NOT NULL
                        AND mime_type IS NOT NULL
                        AND size IS NOT NULL
                        AND hash IS NOT NULL
                        AND external_url IS NULL)
                    OR
                    (storage_type = 'external_link' AND external_url IS NOT NULL)
                )");
        } else {
            \Log::warning('DB-1: CHECK constraints untuk specialized tables tidak dibuat -- driver bukan mysql/mariadb');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_files');
        Schema::dropIfExists('dispositions');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('decrees');
        Schema::dropIfExists('travel_orders');
        Schema::dropIfExists('assignment_letter_employees');
        Schema::dropIfExists('assignment_letters');
        Schema::dropIfExists('incoming_letters');
        Schema::dropIfExists('outgoing_letters');
    }
};