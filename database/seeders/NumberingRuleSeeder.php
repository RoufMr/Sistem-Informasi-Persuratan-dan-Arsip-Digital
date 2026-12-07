<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seri penomoran dari NUMBERING-SPEC §4.
 *
 * numbering_rules: 3 seri (S, ST, BA)
 * numbering_rule_categories: 5 baris
 *   S → outgoing_letter (is_default=1), travel_order (is_default=1), decree (is_default=NULL)
 *   ST → assignment_letter (is_default=1)
 *   BA → outgoing_letter (is_default=NULL) — bukan default; default sudah dipegang S
 *
 * is_default: 1 = seri bawaan, NULL = boleh dipakai tapi bukan default.
 * TIDAK ada seri untuk Cuti, SK/SE, atau Surat Masuk.
 */
class NumberingRuleSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // ---- numbering_rules ----
        $rules = [
            [
                'code'           => 'S',
                'name'           => 'Seri S (Surat Dinas, SPD, Surat Keterangan)',
                'prefix'         => 'S-',
                'pattern'        => 'S-{sequence}/KK.17.03/{year}',
                'start_sequence' => 1,
                'padding'        => 2,
                'reset_period'   => 'yearly',
                'is_active'      => 1,
                'notes'          => null,
            ],
            [
                'code'           => 'ST',
                'name'           => 'Seri ST (Surat Tugas)',
                'prefix'         => 'ST-',
                'pattern'        => 'ST-{sequence}/KK.17.03/{year}',
                'start_sequence' => 1,
                'padding'        => 2,
                'reset_period'   => 'yearly',
                'is_active'      => 1,
                'notes'          => null,
            ],
            [
                'code'           => 'BA',
                'name'           => 'Seri BA (Berita Acara)',
                'prefix'         => 'BA-',
                'pattern'        => 'BA-{sequence}/KK.17.03/{year}',
                'start_sequence' => 1,
                'padding'        => 2,
                'reset_period'   => 'yearly',
                'is_active'      => 1,
                'notes'          => null,
            ],
        ];

        foreach ($rules as $rule) {
            DB::table('numbering_rules')->updateOrInsert(
                ['code' => $rule['code']],
                array_merge($rule, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        // Ambil ID setelah upsert
        $idS  = DB::table('numbering_rules')->where('code', 'S')->value('id');
        $idST = DB::table('numbering_rules')->where('code', 'ST')->value('id');
        $idBA = DB::table('numbering_rules')->where('code', 'BA')->value('id');

        // ---- numbering_rule_categories ----
        // 5 baris; is_default = 1 atau NULL (tidak 0)
        $categories = [
            // Seri S
            ['numbering_rule_id' => $idS,  'document_category' => 'outgoing_letter',   'is_default' => 1],    // default
            ['numbering_rule_id' => $idS,  'document_category' => 'travel_order',       'is_default' => 1],    // default
            ['numbering_rule_id' => $idS,  'document_category' => 'decree',             'is_default' => null], // bukan default
            // Seri ST
            ['numbering_rule_id' => $idST, 'document_category' => 'assignment_letter',  'is_default' => 1],    // default
            // Seri BA
            ['numbering_rule_id' => $idBA, 'document_category' => 'outgoing_letter',    'is_default' => null], // bukan default (S sudah default)
        ];

        foreach ($categories as $cat) {
            DB::table('numbering_rule_categories')->updateOrInsert(
                [
                    'numbering_rule_id' => $cat['numbering_rule_id'],
                    'document_category' => $cat['document_category'],
                ],
                array_merge($cat, ['created_at' => $now, 'updated_at' => $now])
            );
        }
    }
}
