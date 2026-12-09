<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Jenis surat dari ERD §9 seed usulan.
 * ASUMSI — daftar jenis surat belum dikonfirmasi Kemenhaj (G2-01).
 *
 * | name              | code | category        | seri bawaan |
 * |-------------------|------|-----------------|-------------|
 * | Surat Dinas       | SD   | outgoing_letter | (default S) |
 * | Berita Acara      | BA   | outgoing_letter | BA          |
 * | Surat Keputusan   | SK   | decree          | —           |
 * | Surat Edaran      | SE   | decree          | —           |
 * | Surat Keterangan  | SKET | decree          | S           |
 */
class LetterTypeSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // Ambil ID numbering_rules
        $idS  = DB::table('numbering_rules')->where('code', 'S')->value('id');
        $idBA = DB::table('numbering_rules')->where('code', 'BA')->value('id');

        $items = [
            [
                'name'                      => 'Surat Dinas',
                'code'                      => 'SD',
                'category'                  => 'outgoing_letter',
                'default_numbering_rule_id' => null, // default S diambil dari numbering_rule_categories
                'is_active'                 => 1,
            ],
            [
                'name'                      => 'Berita Acara',
                'code'                      => 'BA',
                'category'                  => 'outgoing_letter',
                'default_numbering_rule_id' => $idBA,
                'is_active'                 => 1,
            ],
            [
                'name'                      => 'Surat Keputusan',
                'code'                      => 'SK',
                'category'                  => 'decree',
                'default_numbering_rule_id' => null,
                'is_active'                 => 1,
            ],
            [
                'name'                      => 'Surat Edaran',
                'code'                      => 'SE',
                'category'                  => 'decree',
                'default_numbering_rule_id' => null,
                'is_active'                 => 1,
            ],
            [
                'name'                      => 'Surat Keterangan',
                'code'                      => 'SKET',
                'category'                  => 'decree',
                'default_numbering_rule_id' => $idS,
                'is_active'                 => 1,
            ],
        ];

        foreach ($items as $item) {
            DB::table('letter_types')->updateOrInsert(
                ['code' => $item['code']],
                array_merge($item, ['created_at' => $now, 'updated_at' => $now])
            );
        }
    }
}
