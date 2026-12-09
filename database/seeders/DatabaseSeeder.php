<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * Urutan: roles/permissions harus ada sebelum pivot.
     * Employee harus ada sebelum user import-system (tidak ada FK tapi konsisten).
     */
    public function run(): void
    {
        $this->call([
            // Master referensi
            LetterNatureSeeder::class,
            LeaveTypeSeeder::class,
            SettingSeeder::class,

            // Numbering (sebelum letter_types karena FK)
            NumberingRuleSeeder::class,

            // Letter types (FK → numbering_rules)
            LetterTypeSeeder::class,

            // Master pegawai
            PositionSeeder::class,
            EmployeeSeeder::class,

            // Auth
            PermissionSeeder::class,
            RoleSeeder::class,
            RolePermissionSeeder::class,

            // User sistem import (IMPORT-MAPPING §2 butir 3)
            ImportSystemUserSeeder::class,
        ]);
    }
}
