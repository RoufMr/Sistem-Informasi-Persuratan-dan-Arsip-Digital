<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Test DB-1b: Schema — 28 tabel ERD, constraint, FK, CHECK, UNIQUE.
 * Dijalankan di MySQL/MariaDB (sipadu_test).
 */
class SchemaTest extends TestCase
{
    use RefreshDatabase;

    // ----------------------------------------------------------------
    // 1. 28 tabel ERD ada; soft delete tepat di 6 tabel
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
            $this->assertTrue(Schema::hasTable($table), "Tabel '{$table}' tidak ditemukan");
        }
    }

    public function test_soft_delete_on_exactly_6_tables(): void
    {
        foreach (['users', 'employees', 'documents', 'positions', 'units', 'letter_types'] as $t) {
            $this->assertTrue(Schema::hasColumn($t, 'deleted_at'), "'{$t}' harus punya deleted_at");
        }
        foreach (['audit_logs', 'roles', 'permissions', 'numbering_rules', 'settings'] as $t) {
            $this->assertFalse(Schema::hasColumn($t, 'deleted_at'), "'{$t}' tidak boleh punya deleted_at");
        }
    }

    // ----------------------------------------------------------------
    // 2. uk_series_number — duplikat ditolak; banyak NULL diizinkan;
    //    ck_sequence_requires_series menolak sequence tanpa seri/tahun
    // ----------------------------------------------------------------

    public function test_uk_series_number_rejects_duplicate(): void
    {
        $uid    = $this->mkUser();
        $ruleId = $this->mkRule('DUP');
        DB::table('documents')->insert([
            'document_type' => 'outgoing_letter', 'numbering_mode' => 'manual',
            'numbering_rule_id' => $ruleId, 'numbering_year' => 2026, 'sequence_number' => 1,
            'document_date' => '2026-01-01', 'status' => 'lengkap', 'created_by' => $uid,
        ]);
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('documents')->insert([
            'document_type' => 'outgoing_letter', 'numbering_mode' => 'manual',
            'numbering_rule_id' => $ruleId, 'numbering_year' => 2026, 'sequence_number' => 1,
            'document_date' => '2026-01-02', 'status' => 'lengkap', 'created_by' => $uid,
        ]);
    }

    public function test_many_null_sequence_numbers_allowed(): void
    {
        $uid = $this->mkUser();
        for ($i = 1; $i <= 5; $i++) {
            DB::table('documents')->insert([
                'document_type' => 'leave_request', 'document_date' => "2026-01-0{$i}",
                'status' => 'draft', 'created_by' => $uid,
            ]);
        }
        $this->assertGreaterThanOrEqual(5, DB::table('documents')->whereNull('sequence_number')->count());
    }

    public function test_ck_sequence_requires_series_rejects_sequence_without_rule(): void
    {
        $uid = $this->mkUser();
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('documents')->insert([
            'document_type' => 'outgoing_letter', 'numbering_rule_id' => null,
            'numbering_year' => null, 'sequence_number' => 5,
            'document_date' => '2026-01-01', 'status' => 'lengkap', 'created_by' => $uid,
        ]);
    }

    // ----------------------------------------------------------------
    // 3. uk_legacy_source — duplikat ditolak; banyak NULL diizinkan
    // ----------------------------------------------------------------

    public function test_uk_legacy_source_rejects_duplicate(): void
    {
        $uid = $this->mkUser();
        DB::table('documents')->insert([
            'document_type' => 'outgoing_letter', 'document_date' => '2026-01-01',
            'status' => 'lengkap', 'legacy_source' => '2026:SURAT KELUAR!R13', 'created_by' => $uid,
        ]);
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('documents')->insert([
            'document_type' => 'outgoing_letter', 'document_date' => '2026-01-02',
            'status' => 'lengkap', 'legacy_source' => '2026:SURAT KELUAR!R13', 'created_by' => $uid,
        ]);
    }

    public function test_many_null_legacy_source_allowed(): void
    {
        $uid = $this->mkUser();
        for ($i = 1; $i <= 3; $i++) {
            DB::table('documents')->insert([
                'document_type' => 'outgoing_letter', 'document_date' => "2026-02-0{$i}",
                'status' => 'draft', 'legacy_source' => null, 'created_by' => $uid,
            ]);
        }
        $this->assertGreaterThanOrEqual(3, DB::table('documents')->whereNull('legacy_source')->count());
    }

    // ----------------------------------------------------------------
    // 4. numbering_rule_categories
    // ----------------------------------------------------------------

    public function test_nrc_max_one_default_per_category(): void
    {
        $r1 = $this->mkRule('NRC1');
        $r2 = $this->mkRule('NRC2');
        DB::table('numbering_rule_categories')->insert(['numbering_rule_id' => $r1, 'document_category' => 'decree', 'is_default' => 1]);
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('numbering_rule_categories')->insert(['numbering_rule_id' => $r2, 'document_category' => 'decree', 'is_default' => 1]);
    }

    public function test_nrc_many_null_default_allowed(): void
    {
        $r1 = $this->mkRule('NRCN1');
        $r2 = $this->mkRule('NRCN2');
        DB::table('numbering_rule_categories')->insert(['numbering_rule_id' => $r1, 'document_category' => 'decree', 'is_default' => null]);
        DB::table('numbering_rule_categories')->insert(['numbering_rule_id' => $r2, 'document_category' => 'decree', 'is_default' => null]);
        $this->assertGreaterThanOrEqual(2,
            DB::table('numbering_rule_categories')->where('document_category', 'decree')->whereNull('is_default')->count());
    }

    public function test_nrc_unique_rule_category(): void
    {
        $r = $this->mkRule('NRCU');
        DB::table('numbering_rule_categories')->insert(['numbering_rule_id' => $r, 'document_category' => 'outgoing_letter', 'is_default' => null]);
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('numbering_rule_categories')->insert(['numbering_rule_id' => $r, 'document_category' => 'outgoing_letter', 'is_default' => null]);
    }

    // ----------------------------------------------------------------
    // 5. numbering_sequences — kolom period_year ada; unit_id TIDAK ada;
    //    UNIQUE(numbering_rule_id, period_year)
    // ----------------------------------------------------------------

    public function test_numbering_sequences_has_period_year_column(): void
    {
        $this->assertTrue(Schema::hasColumn('numbering_sequences', 'period_year'));
    }

    public function test_numbering_sequences_has_no_unit_id_column(): void
    {
        $this->assertFalse(Schema::hasColumn('numbering_sequences', 'unit_id'));
    }

    public function test_numbering_sequences_unique_rule_period_year(): void
    {
        $r = $this->mkRule('NSUNIQ');
        DB::table('numbering_sequences')->insert(['numbering_rule_id' => $r, 'period_year' => 2026, 'last_number' => 10]);
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('numbering_sequences')->insert(['numbering_rule_id' => $r, 'period_year' => 2026, 'last_number' => 20]);
    }

    // ----------------------------------------------------------------
    // 6. signatories — kolom PERSIS ERD
    // ----------------------------------------------------------------

    public function test_signatories_has_exact_erd_columns(): void
    {
        foreach (['id', 'name', 'position_name', 'employee_number', 'is_active', 'created_at', 'updated_at'] as $col) {
            $this->assertTrue(Schema::hasColumn('signatories', $col), "signatories harus punya '{$col}'");
        }
    }

    public function test_signatories_has_no_employee_id(): void
    {
        $this->assertFalse(Schema::hasColumn('signatories', 'employee_id'));
    }

    public function test_signatories_has_no_active_from(): void
    {
        $this->assertFalse(Schema::hasColumn('signatories', 'active_from'));
    }

    public function test_signatories_has_no_active_to(): void
    {
        $this->assertFalse(Schema::hasColumn('signatories', 'active_to'));
    }

    // ----------------------------------------------------------------
    // 7. CHECK constraints — semua dari ERD ada via information_schema (raw SQL)
    // ----------------------------------------------------------------

    private function getCheckConstraints(): array
    {
        $rows = DB::select("
            SELECT c.CONSTRAINT_NAME as constraint_name
            FROM information_schema.CHECK_CONSTRAINTS c
            JOIN information_schema.TABLE_CONSTRAINTS t
                ON c.constraint_schema = t.constraint_schema
               AND c.constraint_name   = t.constraint_name
            WHERE c.constraint_schema = DATABASE()
        ");
        return array_map(fn($r) => $r->constraint_name, $rows);
    }

    public function test_all_erd_check_constraints_exist(): void
    {
        $expected = [
            'ck_sequence_requires_series',
            'ck_assignment_dates',
            'ck_ale_identity',
            'ck_disposition_recipient',
            'ck_document_files_storage',
        ];
        $existing = $this->getCheckConstraints();
        foreach ($expected as $ck) {
            $this->assertContains($ck, $existing, "CHECK constraint '{$ck}' tidak ditemukan");
        }
    }

    public function test_no_check_constraints_outside_erd_list(): void
    {
        $allowed  = [
            'ck_sequence_requires_series',
            'ck_assignment_dates',
            'ck_ale_identity',
            'ck_disposition_recipient',
            'ck_document_files_storage',
        ];
        $existing = $this->getCheckConstraints();
        foreach ($existing as $ck) {
            $this->assertContains($ck, $allowed, "CHECK constraint '{$ck}' tidak ada di daftar ERD");
        }
    }

    // ----------------------------------------------------------------
    // 8. ON DELETE — tepat 6 FK CASCADE; semua lainnya RESTRICT/NO ACTION
    // ----------------------------------------------------------------

    private function getFkCascades(): array
    {
        $rows = DB::select("
            SELECT CONSTRAINT_NAME as constraint_name
            FROM information_schema.REFERENTIAL_CONSTRAINTS
            WHERE constraint_schema = DATABASE()
              AND delete_rule = 'CASCADE'
        ");
        return array_map(fn($r) => $r->constraint_name, $rows);
    }

    public function test_exactly_6_fk_cascade_per_erd(): void
    {
        $expected = [
            'role_user_role_id_foreign',
            'role_user_user_id_foreign',
            'permission_role_permission_id_foreign',
            'permission_role_role_id_foreign',
            'assignment_letter_employees_assignment_letter_id_foreign',
            'dispositions_incoming_letter_id_foreign',
        ];
        $cascades = $this->getFkCascades();
        $this->assertCount(6, $cascades,
            "Harus tepat 6 FK CASCADE, ditemukan " . count($cascades) . ": " . implode(', ', $cascades));
        foreach ($expected as $fk) {
            $this->assertContains($fk, $cascades, "CASCADE FK '{$fk}' tidak ditemukan");
        }
    }

    public function test_all_other_fk_are_restrict(): void
    {
        $rows = DB::select("
            SELECT COUNT(*) as cnt
            FROM information_schema.REFERENTIAL_CONSTRAINTS
            WHERE constraint_schema = DATABASE()
              AND delete_rule NOT IN ('CASCADE', 'NO ACTION', 'RESTRICT')
        ");
        $this->assertEquals(0, $rows[0]->cnt, 'Semua FK non-CASCADE harus RESTRICT/NO ACTION');
    }

    // ----------------------------------------------------------------
    // 9. Nama UNIQUE KEY dari ERD ada di database
    // ----------------------------------------------------------------

    public function test_named_unique_keys_exist(): void
    {
        $rows = DB::select("
            SELECT DISTINCT INDEX_NAME as index_name
            FROM information_schema.STATISTICS
            WHERE table_schema = DATABASE()
              AND non_unique = 0
        ");
        $keys = array_map(fn($r) => $r->index_name, $rows);

        $expected = [
            'uk_series_number',
            'uk_legacy_source',
            'uk_employee_number',
            'uk_nrc_rule_category',
            'uk_nrc_category_default',
            'uk_ale_al_emp',
            'uk_document_version',
        ];
        foreach ($expected as $k) {
            $this->assertContains($k, $keys, "UNIQUE KEY '{$k}' tidak ditemukan");
        }
    }

    // ----------------------------------------------------------------
    // 10. CHECK constraint functional tests
    // ----------------------------------------------------------------

    public function test_ck_assignment_dates_rejects_end_before_start(): void
    {
        $uid = $this->mkUser();
        $doc = $this->mkDoc($uid, 'assignment_letter');
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('assignment_letters')->insert([
            'document_id' => $doc, 'activity_purpose' => 'Test',
            'destination' => 'Jakarta', 'start_date' => '2026-05-10', 'end_date' => '2026-05-09',
        ]);
    }

    public function test_ck_ale_identity_rejects_both_null(): void
    {
        $uid  = $this->mkUser();
        $doc  = $this->mkDoc($uid, 'assignment_letter');
        $alId = $this->mkAssignmentLetter($doc);
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('assignment_letter_employees')->insert([
            'assignment_letter_id' => $alId, 'employee_id' => null, 'manual_name' => null,
        ]);
    }

    public function test_ck_disposition_recipient_rejects_both_null(): void
    {
        $uid  = $this->mkUser();
        $doc  = $this->mkDoc($uid, 'incoming_letter');
        $ilId = $this->mkIncomingLetter($doc);
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('dispositions')->insert([
            'incoming_letter_id' => $ilId, 'employee_id' => null, 'recipient_name' => null,
        ]);
    }

    public function test_ck_document_files_local_missing_stored_name_rejected(): void
    {
        $uid = $this->mkUser();
        $doc = $this->mkDoc($uid, 'outgoing_letter');
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('document_files')->insert([
            'document_id' => $doc, 'storage_type' => 'local',
            'stored_name' => null, 'path' => null, 'mime_type' => null,
            'size' => null, 'hash' => null, 'external_url' => null, 'uploaded_by' => $uid,
        ]);
    }

    public function test_ck_document_files_external_link_missing_url_rejected(): void
    {
        $uid = $this->mkUser();
        $doc = $this->mkDoc($uid, 'outgoing_letter');
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('document_files')->insert([
            'document_id' => $doc, 'storage_type' => 'external_link',
            'external_url' => null, 'uploaded_by' => $uid,
        ]);
    }

    // ----------------------------------------------------------------
    // 11. ON DELETE CASCADE — hapus parent mengalir ke child
    // ----------------------------------------------------------------

    public function test_cascade_role_user_on_role_delete(): void
    {
        $uid    = $this->mkUser();
        $roleId = DB::table('roles')->insertGetId(['name' => 'testrole_'.uniqid(), 'display_name' => 'TR']);
        DB::table('role_user')->insert(['role_id' => $roleId, 'user_id' => $uid]);
        DB::table('roles')->where('id', $roleId)->delete();
        $this->assertEquals(0, DB::table('role_user')->where('role_id', $roleId)->count());
    }

    public function test_cascade_ale_on_assignment_letter_delete(): void
    {
        $uid   = $this->mkUser();
        $doc   = $this->mkDoc($uid, 'assignment_letter');
        $alId  = $this->mkAssignmentLetter($doc);
        DB::table('assignment_letter_employees')->insert([
            'assignment_letter_id' => $alId, 'employee_id' => null, 'manual_name' => 'Staf Manual',
        ]);
        DB::table('assignment_letters')->where('id', $alId)->delete();
        $this->assertEquals(0, DB::table('assignment_letter_employees')->where('assignment_letter_id', $alId)->count());
    }

    public function test_cascade_dispositions_on_incoming_letter_delete(): void
    {
        $uid  = $this->mkUser();
        $doc  = $this->mkDoc($uid, 'incoming_letter');
        $ilId = $this->mkIncomingLetter($doc);
        DB::table('dispositions')->insert(['incoming_letter_id' => $ilId, 'recipient_name' => 'Penerima Test']);
        DB::table('incoming_letters')->where('id', $ilId)->delete();
        $this->assertEquals(0, DB::table('dispositions')->where('incoming_letter_id', $ilId)->count());
    }

    // ----------------------------------------------------------------
    // 12. FK RESTRICT — hapus parent ditolak
    // ----------------------------------------------------------------

    public function test_restrict_employees_on_leave_requests(): void
    {
        $uid   = $this->mkUser();
        $empId = DB::table('employees')->insertGetId(['name' => 'Pegawai FK Test', 'is_active' => 1]);
        $ltId  = DB::table('leave_types')->insertGetId(['name' => 'Tes Leave', 'is_active' => 1]);
        $docId = $this->mkDoc($uid, 'leave_request');
        DB::table('leave_requests')->insert([
            'document_id' => $docId, 'employee_id' => $empId, 'leave_type_id' => $ltId,
            'start_date' => '2026-01-05', 'end_date' => '2026-01-07',
        ]);
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('employees')->where('id', $empId)->delete();
    }

    public function test_restrict_numbering_rules_on_documents(): void
    {
        $uid    = $this->mkUser();
        $ruleId = $this->mkRule('FKRES');
        DB::table('documents')->insert([
            'document_type' => 'outgoing_letter', 'numbering_rule_id' => $ruleId,
            'numbering_year' => 2026, 'sequence_number' => 99,
            'document_date' => '2026-01-01', 'status' => 'lengkap', 'created_by' => $uid,
        ]);
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('numbering_rules')->where('id', $ruleId)->delete();
    }

    // ----------------------------------------------------------------
    // 13. uk_document_version — duplikat version ditolak; versi berbeda diizinkan
    // ----------------------------------------------------------------

    public function test_uk_document_version_rejects_duplicate(): void
    {
        $uid = $this->mkUser();
        $doc = $this->mkDoc($uid, 'outgoing_letter');
        DB::table('document_files')->insert([
            'document_id' => $doc,
            'storage_type' => 'local',
            'stored_name' => 'aaaaaaaa-0000-0000-0000-000000000001.pdf',
            'path' => 'documents/outgoing_letter/2026/aaaaaaaa-0000-0000-0000-000000000001.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'hash' => str_repeat('a', 64),
            'version' => 1,
            'status' => 'active',
            'uploaded_by' => $uid,
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        // Upload kedua dengan versi yang SAMA → ditolak uk_document_version
        DB::table('document_files')->insert([
            'document_id' => $doc,
            'storage_type' => 'local',
            'stored_name' => 'aaaaaaaa-0000-0000-0000-000000000002.pdf',
            'path' => 'documents/outgoing_letter/2026/aaaaaaaa-0000-0000-0000-000000000002.pdf',
            'mime_type' => 'application/pdf',
            'size' => 2048,
            'hash' => str_repeat('b', 64),
            'version' => 1,
            'status' => 'superseded',
            'uploaded_by' => $uid,
        ]);
    }

    public function test_uk_document_version_allows_different_versions_same_doc(): void
    {
        $uid = $this->mkUser();
        $doc = $this->mkDoc($uid, 'outgoing_letter');

        // version 1
        DB::table('document_files')->insert([
            'document_id' => $doc,
            'storage_type' => 'local',
            'stored_name' => 'bbbbbbbb-0000-0000-0000-000000000001.pdf',
            'path' => 'documents/outgoing_letter/2026/bbbbbbbb-0000-0000-0000-000000000001.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'hash' => str_repeat('c', 64),
            'version' => 1,
            'status' => 'superseded',
            'uploaded_by' => $uid,
        ]);

        // version 2 — boleh
        DB::table('document_files')->insert([
            'document_id' => $doc,
            'storage_type' => 'local',
            'stored_name' => 'bbbbbbbb-0000-0000-0000-000000000002.pdf',
            'path' => 'documents/outgoing_letter/2026/bbbbbbbb-0000-0000-0000-000000000002.pdf',
            'mime_type' => 'application/pdf',
            'size' => 2048,
            'hash' => str_repeat('d', 64),
            'version' => 2,
            'status' => 'active',
            'uploaded_by' => $uid,
        ]);

        $this->assertEquals(2, DB::table('document_files')->where('document_id', $doc)->count());
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    private function mkUser(): int
    {
        return DB::table('users')->insertGetId([
            'name' => 'Test User', 'email' => 'test-' . uniqid() . '@sipadu.invalid',
            'password' => bcrypt('password12345678'), 'is_active' => 0,
        ]);
    }

    private function mkRule(string $code = 'TSTR'): int
    {
        return DB::table('numbering_rules')->insertGetId([
            'code' => $code . '_' . uniqid(), 'name' => "Seri {$code}",
            'prefix' => "{$code}-", 'pattern' => "{$code}-{sequence}/KK.17.03/{year}",
            'start_sequence' => 1, 'padding' => 2, 'reset_period' => 'yearly', 'is_active' => 1,
        ]);
    }

    private function mkDoc(int $userId, string $type): int
    {
        return DB::table('documents')->insertGetId([
            'document_type' => $type, 'document_date' => '2026-01-01',
            'status' => 'draft', 'created_by' => $userId,
        ]);
    }

    private function mkAssignmentLetter(int $docId): int
    {
        return DB::table('assignment_letters')->insertGetId([
            'document_id' => $docId, 'activity_purpose' => 'Test',
            'destination' => 'Jakarta', 'start_date' => '2026-05-01', 'end_date' => '2026-05-05',
        ]);
    }

    private function mkIncomingLetter(int $docId): int
    {
        return DB::table('incoming_letters')->insertGetId([
            'document_id' => $docId, 'external_letter_number' => 'EXT-' . uniqid(),
            'received_date' => '2026-01-01', 'origin' => 'Instansi Test',
        ]);
    }
}