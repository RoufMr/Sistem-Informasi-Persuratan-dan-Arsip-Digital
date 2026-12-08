<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Test DB-1b: sipadu:create-admin
 * - Sukses membuat admin dengan role administrator
 * - Menolak email duplikat
 * - Menolak password < 12 karakter
 * - Menolak password tidak cocok
 */
class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');
    }

    public function test_create_admin_success(): void
    {
        $this->artisan('sipadu:create-admin admin@example.com "Admin Pertama"')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'SuperSecret1234!')
            ->expectsQuestion('Konfirmasi kata sandi', 'SuperSecret1234!')
            ->expectsOutputToContain('berhasil dibuat')
            ->assertExitCode(0);

        $user = DB::table('users')->where('email', 'admin@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals(1, $user->is_active);

        $roleId  = DB::table('roles')->where('name', 'administrator')->value('id');
        $hasRole = DB::table('role_user')
            ->where('user_id', $user->id)
            ->where('role_id', $roleId)
            ->exists();
        $this->assertTrue($hasRole, 'Admin harus punya role administrator');
    }

    public function test_create_admin_rejects_duplicate_email(): void
    {
        $this->artisan('sipadu:create-admin admin@example.com "Admin Pertama"')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'SuperSecret1234!')
            ->expectsQuestion('Konfirmasi kata sandi', 'SuperSecret1234!')
            ->assertExitCode(0);

        $this->artisan('sipadu:create-admin admin@example.com "Admin Kedua"')
            ->expectsOutputToContain('sudah digunakan')
            ->assertExitCode(1);
    }

    public function test_create_admin_rejects_password_shorter_than_12(): void
    {
        $this->artisan('sipadu:create-admin admin2@example.com "Admin Dua"')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'short')
            ->expectsOutputToContain('terlalu pendek')
            ->assertExitCode(1);
    }

    public function test_create_admin_rejects_password_mismatch(): void
    {
        $this->artisan('sipadu:create-admin admin3@example.com "Admin Tiga"')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'SuperSecret1234!')
            ->expectsQuestion('Konfirmasi kata sandi', 'DifferentPassword1234!')
            ->expectsOutputToContain('tidak cocok')
            ->assertExitCode(1);
    }

    public function test_create_admin_role_is_administrator_not_other(): void
    {
        $this->artisan('sipadu:create-admin admin4@example.com "Admin Empat"')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'AdminPassword1234!')
            ->expectsQuestion('Konfirmasi kata sandi', 'AdminPassword1234!')
            ->assertExitCode(0);

        $user = DB::table('users')->where('email', 'admin4@example.com')->first();
        $this->assertNotNull($user);

        // Hanya role administrator
        $roles = DB::table('role_user')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('user_id', $user->id)
            ->pluck('roles.name')
            ->toArray();

        $this->assertCount(1, $roles);
        $this->assertEquals('administrator', $roles[0]);
    }

    public function test_create_admin_password_is_hashed_in_db(): void
    {
        $plainPassword = 'SuperSecret1234!';

        $this->artisan('sipadu:create-admin admin5@example.com "Admin Lima"')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', $plainPassword)
            ->expectsQuestion('Konfirmasi kata sandi', $plainPassword)
            ->assertExitCode(0);

        $user = DB::table('users')->where('email', 'admin5@example.com')->first();
        $this->assertNotNull($user);

        // Kata sandi tidak disimpan sebagai plaintext
        $this->assertNotEquals($plainPassword, $user->password);
        // Tapi hash cocok dengan plaintext
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($plainPassword, $user->password));
    }

    /**
     * DB-1c: tanpa role administrator (seeder belum berjalan),
     * perintah harus GAGAL dan TIDAK membuat user baru.
     */
    public function test_create_admin_fails_without_administrator_role_and_no_user_created(): void
    {
        // Simulasikan seeder role belum berjalan: hapus semua role
        // (role_user / permission_role ikut terhapus via FK CASCADE).
        DB::table('roles')->delete();

        $this->assertEquals(0, DB::table('roles')->count());

        $userCountBefore = DB::table('users')->count();

        $this->artisan('sipadu:create-admin admin6@example.com "Admin Enam"')
            ->expectsOutputToContain('Role \'administrator\' tidak ditemukan')
            ->assertExitCode(1);

        // Jumlah user tidak bertambah
        $this->assertEquals(
            $userCountBefore,
            DB::table('users')->count(),
            'User tidak boleh dibuat bila role administrator tidak ada'
        );

        // Email tersebut tidak ada di database
        $this->assertNull(DB::table('users')->where('email', 'admin6@example.com')->first());
    }
}
