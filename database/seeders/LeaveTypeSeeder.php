<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * 6 jenis cuti dari DEC-Q18-data.
 * Nama persis seperti di DECISION-REGISTER.md.
 */
class LeaveTypeSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Tahunan',                   'code' => 'TAHUNAN',   'is_active' => 1],
            ['name' => 'Besar',                     'code' => 'BESAR',     'is_active' => 1],
            ['name' => 'Sakit',                     'code' => 'SAKIT',     'is_active' => 1],
            ['name' => 'Alasan Penting',            'code' => 'ALASAN',    'is_active' => 1],
            ['name' => 'Melahirkan',                'code' => 'LAHIR',     'is_active' => 1],
            ['name' => 'Di Luar Tanggungan Negara', 'code' => 'DILTN',     'is_active' => 1],
        ];

        $now = now();
        foreach ($items as $item) {
            DB::table('leave_types')->updateOrInsert(
                ['code' => $item['code']],
                array_merge($item, ['created_at' => $now, 'updated_at' => $now])
            );
        }
    }
}
