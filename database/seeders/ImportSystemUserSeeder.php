<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * User "Sistem Import" untuk IMPORT-MAPPING.md §2 butir 3.
 *
 * is_active = 0 (tidak bisa login)
 * email = import@sipadu.invalid (domain .invalid tidak bisa dipakai)
 * password = hash acak (tidak bisa dipakai login)
 * tanpa role
 *
 * Idempoten: updateOrInsert pada email.
 */
class ImportSystemUserSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // Password acak yang tidak bisa ditebak, di-hash
        $randomPassword = Hash::make(Str::random(64));

        DB::table('users')->updateOrInsert(
            ['email' => 'import@sipadu.invalid'],
            [
                'name'          => 'Sistem Import',
                'email'         => 'import@sipadu.invalid',
                'password'      => $randomPassword,
                'employee_id'   => null,
                'is_active'     => 0,
                'last_login_at' => null,
                'created_at'    => $now,
                'updated_at'    => $now,
                'deleted_at'    => null,
            ]
        );
    }
}
