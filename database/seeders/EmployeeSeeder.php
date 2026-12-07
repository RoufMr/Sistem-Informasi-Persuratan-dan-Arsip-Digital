<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * 5 pegawai persis penulisan workbook (IMPORT-MAPPING.md §2 butir 2).
 *
 * Muh. Kodri, S. Ag    → jabatan Kepala Kantor
 * Naisah Astiawan, S.HI → jabatan Kasubag Tata Usaha
 * Syifa Imani Balqis    → jabatan NULL (belum terdokumentasi; G2-10)
 * Bagas Sakti Mubarok   → jabatan NULL
 * M. Aufa Oktavin Ramadani → jabatan NULL
 *
 * NIP/NIK, pangkat, golongan, unit = NULL.
 */
class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $posKepala   = DB::table('positions')->where('name', 'Kepala Kantor Kementerian Haji dan Umroh')->value('id');
        $posKasubag  = DB::table('positions')->where('name', 'Kasubag Tata Usaha Kemenhaj Kabupaten Tabanan')->value('id');

        $employees = [
            [
                'employee_number' => null,
                'name'            => 'Muh. Kodri, S. Ag',
                'position_id'     => $posKepala,
                'rank'            => null,
                'grade'           => null,
                'unit_id'         => null,
                'is_active'       => 1,
            ],
            [
                'employee_number' => null,
                'name'            => 'Naisah Astiawan, S.HI',
                'position_id'     => $posKasubag,
                'rank'            => null,
                'grade'           => null,
                'unit_id'         => null,
                'is_active'       => 1,
            ],
            // Jabatan tiga pegawai di bawah NULL — belum terdokumentasi (G2-10)
            [
                'employee_number' => null,
                'name'            => 'Syifa Imani Balqis',
                'position_id'     => null,
                'rank'            => null,
                'grade'           => null,
                'unit_id'         => null,
                'is_active'       => 1,
            ],
            [
                'employee_number' => null,
                'name'            => 'Bagas Sakti Mubarok',
                'position_id'     => null,
                'rank'            => null,
                'grade'           => null,
                'unit_id'         => null,
                'is_active'       => 1,
            ],
            [
                'employee_number' => null,
                'name'            => 'M. Aufa Oktavin Ramadani',
                'position_id'     => null,
                'rank'            => null,
                'grade'           => null,
                'unit_id'         => null,
                'is_active'       => 1,
            ],
        ];

        foreach ($employees as $emp) {
            DB::table('employees')->updateOrInsert(
                ['name' => $emp['name']],
                array_merge($emp, ['created_at' => $now, 'updated_at' => $now])
            );
        }
    }
}
