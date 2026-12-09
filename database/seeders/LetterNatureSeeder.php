<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sifat surat: Biasa, Penting, Rahasia (DEC-Q03-data).
 * Tanpa Sangat Rahasia.
 * Code huruf besar: BIASA, PENTING, RAHASIA.
 */
class LetterNatureSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Biasa',   'code' => 'BIASA',   'is_active' => 1],
            ['name' => 'Penting', 'code' => 'PENTING', 'is_active' => 1],
            ['name' => 'Rahasia', 'code' => 'RAHASIA', 'is_active' => 1],
        ];

        $now = now();
        foreach ($items as $item) {
            DB::table('letter_natures')->updateOrInsert(
                ['code' => $item['code']],
                array_merge($item, ['created_at' => $now, 'updated_at' => $now])
            );
        }
    }
}
