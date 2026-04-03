<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $rows = [
            ['permission_key' => 'modules.manage', 'name' => 'Administrar módulos'],
            ['permission_key' => 'users.invite', 'name' => 'Invitar usuarios'],
            ['permission_key' => 'users.manage', 'name' => 'Administrar usuarios'],
            ['permission_key' => 'roles.manage', 'name' => 'Administrar roles'],

            ['permission_key' => 'sites.view', 'name' => 'Ver sitios'],
            ['permission_key' => 'sites.manage', 'name' => 'Administrar sitios'],

            ['permission_key' => 'catalog.view', 'name' => 'Ver catálogo'],
            ['permission_key' => 'catalog.manage', 'name' => 'Administrar catálogo'],

            ['permission_key' => 'procedures.view', 'name' => 'Ver trámites'],
            ['permission_key' => 'procedures.create', 'name' => 'Crear trámites'],
            ['permission_key' => 'procedures.update', 'name' => 'Editar trámites'],
            ['permission_key' => 'procedures.assign', 'name' => 'Asignar trámites'],

            ['permission_key' => 'requirements.upload', 'name' => 'Subir requisitos'],
            ['permission_key' => 'requirements.validate', 'name' => 'Validar requisitos'],
            ['permission_key' => 'requirements.reject', 'name' => 'Rechazar requisitos'],

            ['permission_key' => 'stages.advance', 'name' => 'Avanzar etapas'],
            ['permission_key' => 'stages.rollback', 'name' => 'Regresar etapas'],

            ['permission_key' => 'deliverables.upload', 'name' => 'Subir entregables'],

            ['permission_key' => 'reports.view_basic', 'name' => 'Ver reportes básicos'],
            ['permission_key' => 'reports.view_advanced', 'name' => 'Ver reportes avanzados'],
        ];

        foreach ($rows as &$row) {
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
        }

        DB::table('permissions')->upsert(
            $rows,
            ['permission_key'],
            ['name', 'updated_at']
        );
    }
}