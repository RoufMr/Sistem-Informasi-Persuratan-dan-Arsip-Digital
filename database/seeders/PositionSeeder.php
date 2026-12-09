<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * 4 jabatan dari dropdown workbook (IMPORT-MAPPING.md §2).
 * Tanpa unit (unit_id = NULL — jabatan bisa lintas unit, ERD §7).
 */
class PositionSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Kepala Kantor Kementerian Haji dan Umroh', 'unit_id' => null, 'is_active' => 1],
            ['name' => 'Kasubag Tata Usaha Kemenhaj Kabupaten Tabanan', 'unit_id' => null, 'is_active' => 1],
            ['name' => 'Pramubakti', 'unit_id' => null, 'is_active' => 1],
            ['name' => 'Security', 'unit_id' => null, 'is_active' => 1],
        ];

        $now = now();
        foreach ($items as $item) {
            DB::table('positions')->updateOrInsert(
                ['name' => $item['name']],
                array_merge($item, ['created_at' => $now, 'updated_at' => $now])
            );
        }
    }
}
