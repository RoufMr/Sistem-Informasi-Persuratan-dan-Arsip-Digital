<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Test DB-1: sipadu:create-admin command.
 * Test 11: berhasil membuat admin, menolak duplikat email, menolak kata sandi pendek.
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

        $roleId     = DB::table('roles')->where('name', 'administrator')->value('id');
        $hasRole    = DB::table('role_user')
            ->where('user_id', $user->id)
            ->where('role_id', $roleId)
            ->exists();
        $this->assertTrue($hasRole, 'Admin harus punya role administrator');
    }

    public function test_create_admin_rejects_duplicate_email(): void
    {
        // Buat admin pertama
        $this->artisan('sipadu:create-admin admin@example.com "Admin Pertama"')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'SuperSecret1234!')
            ->expectsQuestion('Konfirmasi kata sandi', 'SuperSecret1234!')
            ->assertExitCode(0);

        // Coba buat lagi dengan email sama
        $this->artisan('sipadu:create-admin admin@example.com "Admin Kedua"')
            ->expectsOutputToContain('sudah digunakan')
            ->assertExitCode(1);
    }

    public function test_create_admin_rejects_short_password(): void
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
}
