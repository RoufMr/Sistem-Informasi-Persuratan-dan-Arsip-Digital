<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Test DB-1: Seeder -- idempoten, jumlah, dan aturan bisnis.
 */
class SeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Jalankan seeder dua kali untuk membuktikan idempoten
        $this->artisan('db:seed');
        $this->artisan('db:seed');
    }

    // ----------------------------------------------------------------
    // Test 9: Jumlah setelah seeder dua kali
    // ----------------------------------------------------------------

    public function test_permissions_count_is_21(): void
    {
        $this->assertEquals(21, DB::table('permissions')->count());
    }

    public function test_roles_count_is_4(): void
    {
        $this->assertEquals(4, DB::table('roles')->count());
    }

    public function test_role_permission_total_is_36(): void
    {
        $this->assertEquals(36, DB::table('permission_role')->count());
    }

    public function test_administrator_has_21_permissions(): void
    {
        $roleId = DB::table('roles')->where('name', 'administrator')->value('id');
        $count  = DB::table('permission_role')->where('role_id', $roleId)->count();
        $this->assertEquals(21, $count);
    }

    public function test_operator_has_12_permissions(): void
    {
        $roleId = DB::table('roles')->where('name', 'operator')->value('id');
        $count  = DB::table('permission_role')->where('role_id', $roleId)->count();
        $this->assertEquals(12, $count);
    }

    public function test_pimpinan_has_2_permissions(): void
    {
        $roleId = DB::table('roles')->where('name', 'pimpinan')->value('id');
        $count  = DB::table('permission_role')->where('role_id', $roleId)->count();
        $this->assertEquals(2, $count);
    }

    public function test_viewer_has_1_permission(): void
    {
        $roleId = DB::table('roles')->where('name', 'viewer')->value('id');
        $count  = DB::table('permission_role')->where('role_id', $roleId)->count();
        $this->assertEquals(1, $count);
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

    public function test_import_user_count_is_1_inactive_no_role(): void
    {
        $count = DB::table('users')->count();
        $this->assertEquals(1, $count, 'Harus tepat 1 user (sistem import)');

        $user = DB::table('users')->first();
        $this->assertEquals(0, $user->is_active, 'User import harus is_active = 0');

        // Tanpa role
        $roleCount = DB::table('role_user')->where('user_id', $user->id)->count();
        $this->assertEquals(0, $roleCount, 'User import tidak boleh punya role');
    }

    // ----------------------------------------------------------------
    // Test 10: Aturan bisnis seeder
    // ----------------------------------------------------------------

    public function test_exactly_one_default_per_numbering_category(): void
    {
        $categories = DB::table('numbering_rule_categories')
            ->select('document_category', DB::raw('COUNT(*) as cnt'))
            ->where('is_default', 1)
            ->groupBy('document_category')
            ->get();

        foreach ($categories as $row) {
            $this->assertEquals(
                1,
                $row->cnt,
                "Kategori '{$row->document_category}' memiliki lebih dari satu default"
            );
        }
    }

    public function test_no_sangat_rahasia_in_letter_natures(): void
    {
        $exists = DB::table('letter_natures')
            ->where('name', 'like', '%sangat rahasia%')
            ->orWhere('code', 'like', '%SANGAT%')
            ->exists();
        $this->assertFalse($exists, 'letter_natures tidak boleh mengandung Sangat Rahasia');
    }

    public function test_no_numbering_rule_for_cuti_sk_se_surat_masuk(): void
    {
        // Periksa berdasarkan kode seri yang tidak boleh ada (bukan LIKE substring pada nama)
        // Seri yang ada: S, ST, BA -- tidak boleh ada kode untuk Cuti/SK/SE/Surat Masuk
        $allowedCodes = ['S', 'ST', 'BA'];
        $allCodes = DB::table('numbering_rules')->pluck('code')->toArray();

        foreach ($allCodes as $code) {
            $this->assertContains(
                $code,
                $allowedCodes,
                "numbering_rules memiliki kode seri yang tidak diizinkan: '{$code}'"
            );
        }

        // Pastikan hanya 3 seri
        $this->assertCount(3, $allCodes, 'numbering_rules harus tepat 3 seri (S, ST, BA)');

        // Verifikasi tidak ada document_category yang mengandung 'leave' atau 'incoming'
        // di numbering_rule_categories
        $badCategories = DB::table('numbering_rule_categories')
            ->whereIn('document_category', ['leave_request', 'incoming_letter'])
            ->count();
        $this->assertEquals(0, $badCategories, 'Tidak boleh ada kategori cuti atau surat masuk di numbering_rule_categories');
    }

    public function test_import_user_cannot_login(): void
    {
        $user = DB::table('users')->where('email', 'import@sipadu.invalid')->first();
        $this->assertNotNull($user);
        $this->assertEquals(0, $user->is_active);
        // Kata sandi tidak bisa ditebak (tidak sama dengan string kosong atau 'password')
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('', $user->password));
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('password', $user->password));
    }
}