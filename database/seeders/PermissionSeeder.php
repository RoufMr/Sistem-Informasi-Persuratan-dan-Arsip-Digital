<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * 21 permission dari PERMISSION-MATRIX.md §3.
 * Idempoten: updateOrInsert pada kolom name.
 */
class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // documents module
            ['name' => 'documents.view',              'display_name' => 'Lihat Dokumen',                   'module' => 'documents',    'description' => 'Melihat daftar, detail, dashboard, pencarian arsip; mengunduh/membuka semua versi file'],
            ['name' => 'documents.create',            'display_name' => 'Buat Dokumen',                    'module' => 'documents',    'description' => 'Membuat dokumen semua kategori'],
            ['name' => 'documents.update',            'display_name' => 'Ubah Dokumen',                    'module' => 'documents',    'description' => 'Mengubah dokumen yang belum final; mengubah status ke draft/belum_lengkap/lengkap'],
            ['name' => 'documents.upload',            'display_name' => 'Unggah File Dokumen',             'module' => 'documents',    'description' => 'Mengunggah file / versi baru'],
            ['name' => 'documents.export',            'display_name' => 'Ekspor Dokumen',                  'module' => 'documents',    'description' => 'Ekspor daftar/data dasar'],
            ['name' => 'documents.finalize',          'display_name' => 'Finalisasi Dokumen',              'module' => 'documents',    'description' => 'Mengubah status ke final; bersama documents.update untuk mengubah dokumen yang sudah final'],
            ['name' => 'documents.correct',           'display_name' => 'Koreksi Nomor Dokumen',           'module' => 'documents',    'description' => 'Menandai salah_nomor dan mengoreksi nomor (alasan wajib)'],
            ['name' => 'documents.cancel',            'display_name' => 'Batalkan Dokumen',                'module' => 'documents',    'description' => 'Mengubah status ke batal (terminal; alasan wajib)'],
            ['name' => 'documents.override_snapshot', 'display_name' => 'Override Snapshot SPD',          'module' => 'documents',    'description' => 'Mengubah snapshot pangkat/golongan/jabatan pada SPD (alasan wajib)'],
            ['name' => 'documents.delete',            'display_name' => 'Hapus Dokumen Draft',             'module' => 'documents',    'description' => 'Soft delete dokumen berstatus draft'],
            // dispositions module
            ['name' => 'dispositions.manage',         'display_name' => 'Kelola Disposisi',                'module' => 'dispositions', 'description' => 'Tambah/ubah/hapus disposisi Surat Masuk'],
            // master module
            ['name' => 'employees.manage',            'display_name' => 'Kelola Pegawai',                  'module' => 'master',       'description' => 'CRUD pegawai (memuat NIP/NIK)'],
            ['name' => 'masterdata.manage',           'display_name' => 'Kelola Master Data',              'module' => 'master',       'description' => 'CRUD unit, jabatan, jenis surat, sifat surat, jenis cuti, penandatangan'],
            // numbering module
            ['name' => 'numbering.manage',            'display_name' => 'Kelola Seri Penomoran',           'module' => 'numbering',    'description' => 'CRUD seri penomoran, kategori seri, aktif/nonaktif'],
            // import module (P1)
            ['name' => 'import.manage',               'display_name' => 'Kelola Impor Data',               'module' => 'import',       'description' => 'Menjalankan import, meninjau staging, menyelesaikan konflik nomor'],
            // admin module
            ['name' => 'users.manage',                'display_name' => 'Kelola Pengguna',                 'module' => 'admin',        'description' => 'Membuat/ubah/nonaktifkan akun, reset password'],
            ['name' => 'roles.manage',                'display_name' => 'Kelola Role & Permission',        'module' => 'admin',        'description' => 'Mengatur role, permission role, dan penugasan role ke user'],
            ['name' => 'settings.manage',             'display_name' => 'Kelola Pengaturan',               'module' => 'admin',        'description' => 'Mengubah pengaturan instansi dan batas upload'],
            ['name' => 'audit.view',                  'display_name' => 'Lihat Audit Log',                 'module' => 'admin',        'description' => 'Melihat audit log (read-only)'],
            // templates module (P1)
            ['name' => 'templates.manage',            'display_name' => 'Kelola Template Surat',           'module' => 'templates',    'description' => 'CRUD template surat'],
            // documents.generate (P1)
            ['name' => 'documents.generate',          'display_name' => 'Generate Surat dari Template',   'module' => 'documents',    'description' => 'Membuat surat dari template'],
        ];

        $now = now();
        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $perm['name']],
                array_merge($perm, ['created_at' => $now, 'updated_at' => $now])
            );
        }
    }
}
