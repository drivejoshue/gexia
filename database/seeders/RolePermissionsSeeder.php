<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolePermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $map = [
            'platform_admin' => 'ALL',

            'coordinador_expansion' => [
                'sites.view',
                'catalog.view',
                'procedures.view',
                'procedures.create',
                'procedures.update',
                'requirements.upload',
            ],

            'gestor_regional' => [
                'users.invite',
                'users.manage',
                'sites.view',
                'sites.manage',
                'catalog.view',
                'procedures.view',
                'procedures.create',
                'procedures.update',
                'procedures.assign',
                'requirements.upload',
                'requirements.validate',
                'requirements.reject',
                'stages.advance',
                'stages.rollback',
                'deliverables.upload',
                'reports.view_basic',
            ],

            'biologo' => [
                'sites.view',
                'catalog.view',
                'procedures.view',
                'procedures.update',
                'requirements.upload',
                'requirements.validate',
                'stages.advance',
                'deliverables.upload',
            ],

            'validador_documental' => [
                'sites.view',
                'catalog.view',
                'procedures.view',
                'requirements.validate',
                'requirements.reject',
                'stages.advance',
            ],

            'gerente_expansion' => [
                'sites.view',
                'catalog.view',
                'procedures.view',
                'reports.view_basic',
            ],

            'director_regional' => [
                'sites.view',
                'procedures.view',
                'reports.view_basic',
                'reports.view_advanced',
            ],

            'coordinador_legal' => [
                'sites.view',
                'catalog.view',
                'procedures.view',
                'requirements.validate',
                'requirements.reject',
                'stages.advance',
            ],

            'gerente_relaciones_gubernamentales' => [
                'procedures.view',
                'stages.advance',
                'deliverables.upload',
            ],
        ];

        foreach ($map as $roleKey => $permissionKeys) {
            $role = DB::table('roles')->where('role_key', $roleKey)->first();

            if (!$role) {
                continue;
            }

            if ($permissionKeys === 'ALL') {
                $permissionIds = DB::table('permissions')->pluck('id')->all();
            } else {
                $permissionIds = DB::table('permissions')
                    ->whereIn('permission_key', $permissionKeys)
                    ->pluck('id')
                    ->all();
            }

            // Limpia permisos sobrantes del rol
            if (!empty($permissionIds)) {
                DB::table('role_permissions')
                    ->where('role_id', $role->id)
                    ->whereNotIn('permission_id', $permissionIds)
                    ->delete();
            } else {
                DB::table('role_permissions')
                    ->where('role_id', $role->id)
                    ->delete();

                continue;
            }

            $rows = [];
            foreach ($permissionIds as $permissionId) {
                $rows[] = [
                    'role_id' => $role->id,
                    'permission_id' => $permissionId,
                ];
            }

            // Inserta solo los que no existan
            DB::table('role_permissions')->insertOrIgnore($rows);
        }
    }
}