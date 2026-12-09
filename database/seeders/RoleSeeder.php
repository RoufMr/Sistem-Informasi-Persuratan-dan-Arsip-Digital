<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * 4 role: administrator, operator, pimpinan, viewer.
 * Idempoten: updateOrInsert pada kolom name.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'administrator', 'display_name' => 'Administrator',    'description' => 'Hak akses penuh terhadap seluruh fitur sistem'],
            ['name' => 'operator',      'display_name' => 'Operator / TU',    'description' => 'Petugas Tata Usaha yang mengelola dokumen sehari-hari'],
            ['name' => 'pimpinan',      'display_name' => 'Pimpinan',         'description' => 'Pimpinan — dapat melihat dan mengekspor dokumen'],
            ['name' => 'viewer',        'display_name' => 'Viewer',           'description' => 'Hanya dapat melihat dokumen'],
        ];

        $now = now();
        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['name' => $role['name']],
                array_merge($role, ['created_at' => $now, 'updated_at' => $now])
            );
        }
    }
}
