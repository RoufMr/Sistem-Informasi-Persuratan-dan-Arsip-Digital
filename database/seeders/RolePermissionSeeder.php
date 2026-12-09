<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Pemetaan role × permission dari PERMISSION-MATRIX.md §4.
 * Hanya MENAMBAH relasi (syncWithoutDetaching semantik via INSERT IGNORE).
 * Tidak menghapus relasi yang sudah ada (agar admin UI tidak terimbas seeder ulang).
 *
 * Total 36 baris:
 *   administrator: 21
 *   operator:      12 (documents.view/create/update/upload/export/finalize/correct/cancel/override_snapshot/delete, dispositions.manage, documents.generate)
 *   pimpinan:       2 (documents.view, documents.export)
 *   viewer:         1 (documents.view)
 */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $matrix = [
            'administrator' => [
                'documents.view', 'documents.create', 'documents.update', 'documents.upload',
                'documents.export', 'documents.finalize', 'documents.correct', 'documents.cancel',
                'documents.override_snapshot', 'documents.delete',
                'dispositions.manage',
                'employees.manage', 'masterdata.manage', 'numbering.manage', 'import.manage',
                'users.manage', 'roles.manage', 'settings.manage', 'audit.view',
                'templates.manage', 'documents.generate',
            ],
            'operator' => [
                'documents.view', 'documents.create', 'documents.update', 'documents.upload',
                'documents.export', 'documents.finalize', 'documents.correct', 'documents.cancel',
                'documents.override_snapshot', 'documents.delete',
                'dispositions.manage',
                'documents.generate',
            ],
            'pimpinan' => [
                'documents.view', 'documents.export',
            ],
            'viewer' => [
                'documents.view',
            ],
        ];

        foreach ($matrix as $roleName => $permissionNames) {
            $roleId = DB::table('roles')->where('name', $roleName)->value('id');
            if (!$roleId) {
                throw new \RuntimeException("RolePermissionSeeder: role '{$roleName}' tidak ditemukan di tabel roles. Pastikan RoleSeeder sudah berjalan.");
            }

            foreach ($permissionNames as $permName) {
                $permId = DB::table('permissions')->where('name', $permName)->value('id');
                if (!$permId) {
                    throw new \RuntimeException("RolePermissionSeeder: permission '{$permName}' tidak ditemukan di tabel permissions. Pastikan PermissionSeeder sudah berjalan.");
                }

                // Hanya tambah — tidak hapus (INSERT IGNORE semantik)
                $exists = DB::table('permission_role')
                    ->where('permission_id', $permId)
                    ->where('role_id', $roleId)
                    ->exists();

                if (!$exists) {
                    DB::table('permission_role')->insert([
                        'permission_id' => $permId,
                        'role_id'       => $roleId,
                    ]);
                }
            }
        }
    }
}
