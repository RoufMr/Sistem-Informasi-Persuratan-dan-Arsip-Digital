<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Test DB-1b: Seeder — idempoten, jumlah, aturan bisnis.
 * Seeder dijalankan dua kali untuk membuktikan idempoten.
 */
class SeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');
        $this->artisan('db:seed');
    }

    // ----------------------------------------------------------------
    // Jumlah setelah seeder dua kali
    // ----------------------------------------------------------------

    public function test_permissions_count_is_21(): void
    {
        $this->assertEquals(21, DB::table('permissions')->count());
    }

    public function test_roles_count_is_4(): void
    {
        $this->assertEquals(4, DB::table('roles')->count());
    }

    public function test_role_names_exact(): void
    {
        $expected = ['administrator', 'operator', 'pimpinan', 'viewer'];
        $actual   = DB::table('roles')->orderBy('name')->pluck('name')->toArray();
        sort($actual);
        sort($expected);
        $this->assertEquals($expected, $actual);
    }

    public function test_role_permission_total_is_36(): void
    {
        $this->assertEquals(36, DB::table('permission_role')->count());
    }

    public function test_administrator_has_21_permissions(): void
    {
        $roleId = DB::table('roles')->where('name', 'administrator')->value('id');
        $this->assertEquals(21, DB::table('permission_role')->where('role_id', $roleId)->count());
    }

    public function test_operator_has_12_permissions(): void
    {
        $roleId = DB::table('roles')->where('name', 'operator')->value('id');
        $this->assertEquals(12, DB::table('permission_role')->where('role_id', $roleId)->count());
    }

    public function test_pimpinan_has_2_permissions(): void
    {
        $roleId = DB::table('roles')->where('name', 'pimpinan')->value('id');
        $this->assertEquals(2, DB::table('permission_role')->where('role_id', $roleId)->count());
    }

    public function test_viewer_has_1_permission(): void
    {
        $roleId = DB::table('roles')->where('name', 'viewer')->value('id');
        $this->assertEquals(1, DB::table('permission_role')->where('role_id', $roleId)->count());
    }

    public function test_letter_natures_count_is_3(): void
    {
        $this->assertEquals(3, DB::table('letter_natures')->count());
    }

    public function test_leave_types_count_is_6(): void
    {
        $this->assertEquals(6, DB::table('leave_types')->count());
    }

    public function test_numbering_rules_count_is_3(): void
    {
        $this->assertEquals(3, DB::table('numbering_rules')->count());
    }

    public function test_numbering_rule_categories_count_is_5(): void
    {
        $this->assertEquals(5, DB::table('numbering_rule_categories')->count());
    }

    public function test_numbering_rule_categories_exactly_one_default_per_category(): void
    {
        $defaultRows = DB::table('numbering_rule_categories')
            ->where('is_default', 1)
            ->get();

        // Harus ada persis 3 baris default (outgoing_letter, travel_order, assignment_letter)
        $this->assertEquals(3, $defaultRows->count(), 'Harus ada 3 baris is_default=1');

        // Setiap kategori punya paling banyak satu default
        $byCategory = $defaultRows->groupBy('document_category');
        foreach ($byCategory as $cat => $rows) {
            $this->assertCount(1, $rows, "Kategori '{$cat}' punya lebih dari satu default");
        }
    }

    public function test_numbering_rule_categories_no_is_default_zero(): void
    {
        $count = DB::table('numbering_rule_categories')->where('is_default', 0)->count();
        $this->assertEquals(0, $count, 'is_default tidak boleh bernilai 0 — hanya 1 atau NULL');
    }

    public function test_letter_types_count_is_5(): void
    {
        $this->assertEquals(5, DB::table('letter_types')->count());
    }

    public function test_positions_count_is_4(): void
    {
        $this->assertEquals(4, DB::table('positions')->count());
    }

    public function test_employees_count_is_5(): void
    {
        $this->assertEquals(5, DB::table('employees')->count());
    }

    public function test_import_user_is_1_inactive_no_role(): void
    {
        $count = DB::table('users')->count();
        $this->assertEquals(1, $count, 'Harus tepat 1 user (sistem import)');

        $user = DB::table('users')->first();
        $this->assertEquals('import@sipadu.invalid', $user->email);
        $this->assertEquals(0, $user->is_active, 'User import harus is_active = 0');
        $this->assertEquals(0, DB::table('role_user')->where('user_id', $user->id)->count(), 'User import tidak boleh punya role');
    }

    // ----------------------------------------------------------------
    // Aturan bisnis seeder
    // ----------------------------------------------------------------

    public function test_no_sangat_rahasia_in_letter_natures(): void
    {
        $this->assertFalse(
            DB::table('letter_natures')->whereRaw("LOWER(name) LIKE '%sangat%rahasia%'")->exists(),
            'letter_natures tidak boleh mengandung Sangat Rahasia'
        );
    }

    public function test_numbering_rules_only_allowed_codes(): void
    {
        $allowed = ['S', 'ST', 'BA'];
        $all     = DB::table('numbering_rules')->pluck('code')->toArray();
        foreach ($all as $code) {
            $this->assertContains($code, $allowed, "Kode seri tidak diizinkan: '{$code}'");
        }
        $this->assertCount(3, $all, 'numbering_rules harus tepat 3 seri');
    }

    public function test_no_numbering_rule_category_for_leave_or_incoming(): void
    {
        $count = DB::table('numbering_rule_categories')
            ->whereIn('document_category', ['leave_request', 'incoming_letter'])
            ->count();
        $this->assertEquals(0, $count);
    }

    public function test_import_user_password_not_guessable(): void
    {
        $user = DB::table('users')->where('email', 'import@sipadu.invalid')->first();
        $this->assertNotNull($user);
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('', $user->password));
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('password', $user->password));
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('import@sipadu.invalid', $user->password));
    }

    public function test_leave_type_names_exact(): void
    {
        $expected = ['Tahunan', 'Besar', 'Sakit', 'Alasan Penting', 'Melahirkan', 'Di Luar Tanggungan Negara'];
        $actual   = DB::table('leave_types')->pluck('name')->toArray();
        sort($expected);
        sort($actual);
        $this->assertEquals($expected, $actual);
    }

    public function test_employees_names_exact(): void
    {
        $expected = [
            'Muh. Kodri, S. Ag',
            'Naisah Astiawan, S.HI',
            'Syifa Imani Balqis',
            'Bagas Sakti Mubarok',
            'M. Aufa Oktavin Ramadani',
        ];
        $actual = DB::table('employees')->pluck('name')->toArray();
        sort($expected);
        sort($actual);
        $this->assertEquals($expected, $actual);
    }

    public function test_employees_non_null_positions_exactly_2(): void
    {
        $count = DB::table('employees')->whereNotNull('position_id')->count();
        $this->assertEquals(2, $count, 'Tepat 2 pegawai punya jabatan (Kepala Kantor dan Kasubag TU)');
    }

    public function test_all_employees_other_fields_null(): void
    {
        $employees = DB::table('employees')->get();
        foreach ($employees as $emp) {
            $this->assertNull($emp->employee_number, "employee_number '{$emp->name}' harus NULL");
            $this->assertNull($emp->rank,            "rank '{$emp->name}' harus NULL");
            $this->assertNull($emp->grade,           "grade '{$emp->name}' harus NULL");
            $this->assertNull($emp->unit_id,         "unit_id '{$emp->name}' harus NULL");
        }
    }

    // ----------------------------------------------------------------
    // DB-1c: Isi persis (PERMISSION-MATRIX §3/§4, NUMBERING-SPEC,
    // ERD §9/§26, IMPORT-MAPPING §2)
    // ----------------------------------------------------------------

    /**
     * (a) 21 nama permission = PERMISSION-MATRIX.md §3 (sebagai himpunan).
     */
    public function test_permission_names_exact_set_matches_matrix_section_3(): void
    {
        $expected = [
            'documents.view', 'documents.create', 'documents.update', 'documents.upload',
            'documents.export', 'documents.finalize', 'documents.correct', 'documents.cancel',
            'documents.override_snapshot', 'documents.delete',
            'dispositions.manage',
            'employees.manage', 'masterdata.manage', 'numbering.manage', 'import.manage',
            'users.manage', 'roles.manage', 'settings.manage', 'audit.view',
            'templates.manage',
            'documents.generate',
        ];
        $actual = DB::table('permissions')->pluck('name')->toArray();

        $this->assertSame(
            [],
            array_values(array_diff($expected, $actual)),
            'Permission hilang: ' . implode(', ', array_diff($expected, $actual))
        );
        $this->assertSame(
            [],
            array_values(array_diff($actual, $expected)),
            'Permission ekstra: ' . implode(', ', array_diff($actual, $expected))
        );
    }

    /**
     * (b) Himpunan permission tiap role = PERMISSION-MATRIX.md §4.
     */
    public function test_role_permission_sets_match_matrix_section_4(): void
    {
        $expected = [
            'administrator' => [
                'documents.view', 'documents.create', 'documents.update', 'documents.upload',
                'documents.export', 'documents.finalize', 'documents.correct', 'documents.cancel',
                'documents.override_snapshot', 'documents.delete',
                'dispositions.manage',
                'employees.manage', 'masterdata.manage', 'numbering.manage', 'import.manage',
                'users.manage', 'roles.manage', 'settings.manage', 'audit.view',
                'templates.manage',
                'documents.generate',
            ],
            'operator' => [
                'documents.view', 'documents.create', 'documents.update', 'documents.upload',
                'documents.export', 'documents.finalize', 'documents.correct', 'documents.cancel',
                'documents.override_snapshot', 'documents.delete',
                'dispositions.manage',
                'documents.generate',
            ],
            'pimpinan' => [
                'documents.view', 'documents.export',
            ],
            'viewer' => [
                'documents.view',
            ],
        ];

        foreach ($expected as $roleName => $permNames) {
            $actual = DB::table('permission_role')
                ->join('roles', 'roles.id', '=', 'permission_role.role_id')
                ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
                ->where('roles.name', $roleName)
                ->pluck('permissions.name')->toArray();

            $this->assertSame(
                [],
                array_values(array_diff($permNames, $actual)),
                "Role '{$roleName}' kehilangan permission: " . implode(', ', array_diff($permNames, $actual))
            );
            $this->assertSame(
                [],
                array_values(array_diff($actual, $permNames)),
                "Role '{$roleName}' punya permission ekstra: " . implode(', ', array_diff($actual, $permNames))
            );
        }
    }

    /**
     * (c) numbering_rules: prefix, pattern, reset_period, padding, start_sequence.
     */
    public function test_numbering_rules_exact_values(): void
    {
        $rules = DB::table('numbering_rules')->get()->keyBy('code');

        $this->assertEqualsCanonicalizing(['S', 'ST', 'BA'], $rules->keys()->toArray());
        $this->assertCount(3, $rules);

        foreach (['S', 'ST', 'BA'] as $code) {
            $rule = $rules[$code];
            $this->assertSame("{$code}-", $rule->prefix, "Prefix seri {$code} salah");
            $this->assertSame("{$code}-{sequence}/KK.17.03/{year}", $rule->pattern, "Pattern seri {$code} salah");
            $this->assertSame('yearly', $rule->reset_period, "reset_period seri {$code} salah");
            $this->assertEquals(2, $rule->padding, "padding seri {$code} salah");
            $this->assertEquals(1, $rule->start_sequence, "start_sequence seri {$code} salah");
        }
    }

    /**
     * (d) letter_types: kode, kategori, dan seri bawaan sesuai ERD §9.
     */
    public function test_letter_types_codes_categories_and_default_series(): void
    {
        $expected = [
            'SD'   => ['category' => 'outgoing_letter', 'default_series' => null],
            'BA'   => ['category' => 'outgoing_letter', 'default_series' => 'BA'],
            'SK'   => ['category' => 'decree',         'default_series' => null],
            'SE'   => ['category' => 'decree',         'default_series' => null],
            'SKET' => ['category' => 'decree',         'default_series' => 'S'],
        ];

        $rows = DB::table('letter_types')
            ->leftJoin('numbering_rules', 'numbering_rules.id', '=', 'letter_types.default_numbering_rule_id')
            ->select('letter_types.code', 'letter_types.category', 'numbering_rules.code as series_code')
            ->get();

        $this->assertCount(5, $rows);
        $byCode = $rows->keyBy('code');

        foreach ($expected as $code => $exp) {
            $this->assertArrayHasKey($code, $byCode->all(), "letter_type kode {$code} tidak ada");
            $row = $byCode[$code];
            $this->assertSame($exp['category'], $row->category, "Kategori {$code} salah");
            $this->assertSame($exp['default_series'], $row->series_code, "Seri bawaan {$code} salah");
        }
    }

    /**
     * (e) positions: empat nama jabatan persis; settings: tepat satu key max_file_upload_mb = 10.
     */
    public function test_positions_exact_names(): void
    {
        $expected = [
            'Kepala Kantor Kementerian Haji dan Umroh',
            'Kasubag Tata Usaha Kemenhaj Kabupaten Tabanan',
            'Pramubakti',
            'Security',
        ];
        $actual = DB::table('positions')->pluck('name')->toArray();

        $this->assertSame(
            [],
            array_values(array_diff($expected, $actual)),
            'Jabatan hilang: ' . implode(', ', array_diff($expected, $actual))
        );
        $this->assertSame(
            [],
            array_values(array_diff($actual, $expected)),
            'Jabatan ekstra: ' . implode(', ', array_diff($actual, $expected))
        );
        $this->assertCount(4, $actual);
    }

    public function test_settings_exactly_one_key_max_file_upload_mb_equals_10(): void
    {
        $this->assertEquals(1, DB::table('settings')->count(), 'settings harus tepat 1 baris');

        $row = DB::table('settings')->where('key', 'max_file_upload_mb')->first();
        $this->assertNotNull($row, 'key max_file_upload_mb tidak ada');
        $this->assertSame('10', $row->value);
    }
}
