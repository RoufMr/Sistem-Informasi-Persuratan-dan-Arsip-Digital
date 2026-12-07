<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Setting dari ERD/ARCHITECTURE/Decision Register.
 * Hanya key yang disebut eksplisit di dokumen.
 *
 * Seed:
 *   max_file_upload_mb = 10 (integer; DEC-Q15-val: nilai default teknis MVP)
 */
class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'key'         => 'max_file_upload_mb',
                'value'       => '10',
                'type'        => 'integer',
                'group'       => 'upload',
                'description' => 'Batas ukuran file yang dapat diunggah (MB). Nilai default teknis MVP; bukan kebijakan resmi Kemenhaj (DEC-Q15-val).',
            ],
        ];

        $now = now();
        foreach ($items as $item) {
            DB::table('settings')->updateOrInsert(
                ['key' => $item['key']],
                array_merge($item, ['created_at' => $now, 'updated_at' => $now])
            );
        }
    }
}
