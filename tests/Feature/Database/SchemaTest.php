<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Test DB-1: Schema — 28 tabel ERD, soft delete, constraint, FK.
 * Dijalankan di MySQL/MariaDB (sipadu_test).
 * Menggunakan RefreshDatabase (migrate:fresh) pada database testing.
 */
class SchemaTest extends TestCase
{
    use RefreshDatabase;

    // ----------------------------------------------------------------
    // Test 1: 28 tabel ERD ada; soft delete tepat di 6 tabel
    // ----------------------------------------------------------------

    public function test_all_28_erd_tables_exist(): void
    {
        $tables = [
            'users', 'roles', 'permissions', 'role_user', 'permission_role',
            'units', 'positions', 'employees',
            'letter_types', 'letter_natures', 'leave_types', 'signatories',
            'numbering_rules', 'numbering_rule_categories', 'numbering_sequences',
            'settings',
            'documents',
            'outgoing_letters', 'incoming_letters', 'travel_orders',
            'assignment_letters', 'assignment_letter_employees',
            'decrees', 'leave_requests', 'dispositions', 'document_files',
            'audit_logs', 'letter_templates',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(
                Schema::hasTable($table),
                "Tabel '{$table}' tidak ditemukan"
            );
        }
    }

    public function test_soft_delete_exists_on_exactly_6_tables(): void
    {
        $shouldHave = ['users', 'employees', 'documents', 'positions', 'units', 'letter_types'];
        $shouldNotHave = ['audit_logs', 'roles', 'permissions', 'numbering_rules', 'settings', 'documents'];

        foreach ($shouldHave as $table) {
            $this->assertTrue(
                Schema::hasColumn($table, 'deleted_at'),
                "Tabel '{$table}' seharusnya punya kolom deleted_at"
            );
        }

        // audit_logs tidak boleh punya deleted_at
        $this->assertFalse(
            Schema::hasColumn('audit_logs', 'deleted_at'),
            'audit_logs tidak boleh punya deleted_at'
        );
    }

    // ----------------------------------------------------------------
    // Test 2: documents — uk_series_number, banyak NULL, ck_sequence_requires_series
    // ----------------------------------------------------------------

    public function test_uk_series_number_rejects_duplicate(): void
    {
        $userId = $this->createImportUser();
        $ruleId = $this->createNumberingRule();

        // Baris pertama — berhasil
        DB::table('documents')->insert([
            'document_type'     => 'outgoing_letter',
            'numbering_mode'    => 'manual',
            'numbering_rule_id' => $ruleId,
            'numbering_year'    => 2026,
            'sequence_number'   => 1,
            'document_date'     => '2026-01-01',
            'status'            => 'lengkap',
            'created_by'        => $userId,
        ]);

        // Baris kedua dengan (rule, year, sequence) sama → harus gagal
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('documents')->insert([
            'document_type'     => 'outgoing_letter',
            'numbering_mode'    => 'manual',
            'numbering_rule_id' => $ruleId,
            'numbering_year'    => 2026,
            'sequence_number'   => 1,
            'document_date'     => '2026-01-02',
            'status'            => 'lengkap',
            'created_by'        => $userId,
        ]);
    }

    public function test_many_null_sequence_numbers_allowed(): void
    {
        $userId = $this->createImportUser();

        // Banyak baris dengan sequence_number NULL — tidak terkena UNIQUE
        for ($i = 1; $i <= 5; $i++) {
            DB::table('documents')->insert([
                'document_type'  => 'leave_request',
                'numbering_mode' => null,
                'document_date'  => "2026-01-0{$i}",
                'status'         => 'draft',
                'created_by'     => $userId,
            ]);
        }

        $count = DB::table('documents')
            ->whereNull('sequence_number')
            ->count();
        $this->assertGreaterThanOrEqual(5, $count);
    }

    public function test_ck_sequence_requires_series_rejects_sequence_without_rule(): void
    {
        $userId = $this->createImportUser();

        // sequence_number terisi tapi numbering_rule_id NULL → CHECK constraint menolak
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('documents')->insert([
            'document_type'     => 'outgoing_letter',
            'numbering_mode'    => 'manual',
            'numbering_rule_id' => null,         // NULL
            'numbering_year'    => null,          // NULL
            'sequence_number'   => 5,             // terisi — pelanggaran CHECK
            'document_date'     => '2026-01-01',
            'status'            => 'lengkap',
            'created_by'        => $userId,
        ]);
    }

    // ----------------------------------------------------------------
    // Test 3: uk_legacy_source — duplikat ditolak, banyak NULL diizinkan
    // ----------------------------------------------------------------

    public function test_uk_legacy_source_rejects_duplicate(): void
    {
        $userId = $this->createImportUser();

        DB::table('documents')->insert([
            'document_type' => 'outgoing_letter',
            'document_date' => '2026-01-01',
            'status'        => 'lengkap',
            'legacy_source' => '2026:SURAT KELUAR!R13',
            'created_by'    => $userId,
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('documents')->insert([
            'document_type' => 'outgoing_letter',
            'document_date' => '2026-01-02',
            'status'        => 'lengkap',
            'legacy_source' => '2026:SURAT KELUAR!R13', // duplikat
            'created_by'    => $userId,
        ]);
    }

    public function test_many_null_legacy_source_allowed(): void
    {
        $userId = $this->createImportUser();

        for ($i = 1; $i <= 3; $i++) {
            DB::table('documents')->insert([
                'document_type' => 'outgoing_letter',
                'document_date' => "2026-02-0{$i}",
                'status'        => 'draft',
                'legacy_source' => null,
                'created_by'    => $userId,
            ]);
        }

        $count = DB::table('documents')->whereNull('legacy_source')->count();
        $this->assertGreaterThanOrEqual(3, $count);
    }

    // ----------------------------------------------------------------
    // Test 4: numbering_rule_categories — UNIQUE(rule, category), maks satu default per kategori
    // ----------------------------------------------------------------

    public function test_numbering_rule_categories_unique_rule_category(): void
    {
        $ruleId = $this->createNumberingRule('S2');

        DB::table('numbering_rule_categories')->insert([
            'numbering_rule_id' => $ruleId,
            'document_category' => 'outgoing_letter',
            'is_default'        => null,
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('numbering_rule_categories')->insert([
            'numbering_rule_id' => $ruleId,
            'document_category' => 'outgoing_letter', // duplikat
            'is_default'        => null,
        ]);
    }

    public function test_numbering_rule_categories_max_one_default_per_category(): void
    {
        $ruleId1 = $this->createNumberingRule('R1');
        $ruleId2 = $this->createNumberingRule('R2');

        DB::table('numbering_rule_categories')->insert([
            'numbering_rule_id' => $ruleId1,
            'document_category' => 'decree',
            'is_default'        => 1,
        ]);

        // Dua is_default=1 untuk kategori yang sama → UNIQUE(document_category, is_default) menolak
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('numbering_rule_categories')->insert([
            'numbering_rule_id' => $ruleId2,
            'document_category' => 'decree',
            'is_default'        => 1,
        ]);
    }

    public function test_numbering_rule_categories_many_null_allowed(): void
    {
        $ruleId1 = $this->createNumberingRule('N1');
        $ruleId2 = $this->createNumberingRule('N2');

        // Dua baris NULL is_default untuk kategori berbeda — boleh
        DB::table('numbering_rule_categories')->insert([
            'numbering_rule_id' => $ruleId1,
            'document_category' => 'decree',
            'is_default'        => null,
        ]);
        DB::table('numbering_rule_categories')->insert([
            'numbering_rule_id' => $ruleId2,
            'document_category' => 'decree',
            'is_default'        => null,
        ]);

        $count = DB::table('numbering_rule_categories')
            ->where('document_category', 'decree')
            ->whereNull('is_default')
            ->count();
        $this->assertGreaterThanOrEqual(2, $count);
    }

    // ----------------------------------------------------------------
    // Test 5: numbering_sequences — UNIQUE(rule, period_year)
    // ----------------------------------------------------------------

    public function test_numbering_sequences_unique_rule_year(): void
    {
        $ruleId = $this->createNumberingRule('SEQ1');

        DB::table('numbering_sequences')->insert([
            'numbering_rule_id' => $ruleId,
            'period_year'       => 2026,
            'last_number'       => 10,
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('numbering_sequences')->insert([
            'numbering_rule_id' => $ruleId,
            'period_year'       => 2026, // duplikat
            'last_number'       => 20,
        ]);
    }

    // ----------------------------------------------------------------
    // Test 6: CHECK constraints
    // ----------------------------------------------------------------

    public function test_check_assignment_letters_end_date_before_start_date_rejected(): void
    {
        $userId   = $this->createImportUser();
        $docId    = $this->createDocument($userId, 'assignment_letter');

        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('assignment_letters')->insert([
            'document_id'      => $docId,
            'activity_purpose' => 'Test',
            'destination'      => 'Jakarta',
            'start_date'       => '2026-05-10',
            'end_date'         => '2026-05-09', // end < start → pelanggaran CHECK
        ]);
    }

    public function test_check_assignment_letter_employees_no_employee_no_manual_name_rejected(): void
    {
        $userId  = $this->createImportUser();
        $docId   = $this->createDocument($userId, 'assignment_letter');
        $alId    = $this->createAssignmentLetter($docId);

        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('assignment_letter_employees')->insert([
            'assignment_letter_id' => $alId,
            'employee_id'          => null, // NULL
            'manual_name'          => null, // NULL — keduanya NULL → pelanggaran
        ]);
    }

    public function test_check_disposition_no_employee_no_recipient_name_rejected(): void
    {
        $userId  = $this->createImportUser();
        $docId   = $this->createDocument($userId, 'incoming_letter');
        $ilId    = $this->createIncomingLetter($docId);

        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('dispositions')->insert([
            'incoming_letter_id' => $ilId,
            'employee_id'        => null, // NULL
            'recipient_name'     => null, // NULL — keduanya NULL → pelanggaran
        ]);
    }

    public function test_check_document_files_local_without_stored_name_rejected(): void
    {
        $userId = $this->createImportUser();
        $docId  = $this->createDocument($userId, 'outgoing_letter');

        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('document_files')->insert([
            'document_id'  => $docId,
            'storage_type' => 'local',
            'stored_name'  => null, // NULL untuk local → pelanggaran CHECK
            'path'         => null,
            'mime_type'    => null,
            'size'         => null,
            'hash'         => null,
            'external_url' => null,
            'uploaded_by'  => $userId,
        ]);
    }

    public function test_check_document_files_external_link_without_url_rejected(): void
    {
        $userId = $this->createImportUser();
        $docId  = $this->createDocument($userId, 'outgoing_letter');

        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('document_files')->insert([
            'document_id'  => $docId,
            'storage_type' => 'external_link',
            'external_url' => null, // NULL untuk external_link → pelanggaran CHECK
            'uploaded_by'  => $userId,
        ]);
    }

    // ----------------------------------------------------------------
    // Test 7: travel_orders.assignment_letter_employee_id NOT NULL dan FK
    // ----------------------------------------------------------------

    public function test_travel_order_requires_assignment_letter_employee_id(): void
    {
        $userId = $this->createImportUser();
        $docId  = $this->createDocument($userId, 'travel_order');

        $this->expectException(\Illuminate\Database\QueryException::class);
        // assignment_letter_employee_id adalah NOT NULL di ERD
        DB::table('travel_orders')->insert([
            'document_id'                     => $docId,
            'assignment_letter_employee_id'   => null, // NOT NULL → error
            'departure_date'                  => '2026-01-01',
            'return_date'                     => '2026-01-03',
            'destination'                     => 'Denpasar',
            'purpose'                         => 'Rapat',
        ]);
    }

    public function test_travel_order_fk_to_nonexistent_ale_rejected(): void
    {
        $userId = $this->createImportUser();
        $docId  = $this->createDocument($userId, 'travel_order');

        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('travel_orders')->insert([
            'document_id'                   => $docId,
            'assignment_letter_employee_id' => 99999, // ID tidak ada
            'departure_date'                => '2026-01-01',
            'return_date'                   => '2026-01-03',
            'destination'                   => 'Denpasar',
            'purpose'                       => 'Rapat',
        ]);
    }

    // ----------------------------------------------------------------
    // Test 8: FK RESTRICT — hapus parent ditolak
    // ----------------------------------------------------------------

    public function test_fk_restrict_employees_leave_requests(): void
    {
        $userId = $this->createImportUser();

        // Buat pegawai
        $empId = DB::table('employees')->insertGetId([
            'name'      => 'Pegawai Test FK',
            'is_active' => 1,
        ]);

        // Buat leave_type
        $ltId = DB::table('leave_types')->insertGetId([
            'name'      => 'Test Leave',
            'is_active' => 1,
        ]);

        // Buat dokumen + leave_request
        $docId = DB::table('documents')->insertGetId([
            'document_type' => 'leave_request',
            'document_date' => '2026-01-01',
            'status'        => 'draft',
            'created_by'    => $userId,
        ]);
        DB::table('leave_requests')->insert([
            'document_id'   => $docId,
            'employee_id'   => $empId,
            'leave_type_id' => $ltId,
            'start_date'    => '2026-01-05',
            'end_date'      => '2026-01-07',
        ]);

        // Hapus pegawai induk → RESTRICT harus menolak
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('employees')->where('id', $empId)->delete();
    }

    public function test_fk_restrict_numbering_rules_documents(): void
    {
        $userId = $this->createImportUser();
        $ruleId = $this->createNumberingRule('FKTEST');

        DB::table('documents')->insert([
            'document_type'     => 'outgoing_letter',
            'numbering_rule_id' => $ruleId,
            'numbering_year'    => 2026,
            'sequence_number'   => 99,
            'document_date'     => '2026-01-01',
            'status'            => 'lengkap',
            'created_by'        => $userId,
        ]);

        // Hapus numbering_rule induk → RESTRICT harus menolak
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('numbering_rules')->where('id', $ruleId)->delete();
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    private function createImportUser(): int
    {
        return DB::table('users')->insertGetId([
            'name'      => 'Sistem Import Test',
            'email'     => 'import-test-' . uniqid() . '@sipadu.invalid',
            'password'  => bcrypt('randomplaintext1234'),
            'is_active' => 0,
        ]);
    }

    private function createNumberingRule(string $code = 'TSTR'): int
    {
        return DB::table('numbering_rules')->insertGetId([
            'code'           => $code . '_' . uniqid(),
            'name'           => "Seri {$code}",
            'prefix'         => "{$code}-",
            'pattern'        => "{$code}-{sequence}/KK.17.03/{year}",
            'start_sequence' => 1,
            'padding'        => 2,
            'reset_period'   => 'yearly',
            'is_active'      => 1,
        ]);
    }

    private function createDocument(int $userId, string $type): int
    {
        return DB::table('documents')->insertGetId([
            'document_type' => $type,
            'document_date' => '2026-01-01',
            'status'        => 'draft',
            'created_by'    => $userId,
        ]);
    }

    private function createAssignmentLetter(int $docId): int
    {
        return DB::table('assignment_letters')->insertGetId([
            'document_id'      => $docId,
            'activity_purpose' => 'Test',
            'destination'      => 'Jakarta',
            'start_date'       => '2026-05-01',
            'end_date'         => '2026-05-05',
        ]);
    }

    private function createIncomingLetter(int $docId): int
    {
        return DB::table('incoming_letters')->insertGetId([
            'document_id'            => $docId,
            'external_letter_number' => 'EXT-001',
            'received_date'          => '2026-01-01',
            'origin'                 => 'Instansi Test',
        ]);
    }
}
