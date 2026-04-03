<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $rows = [
            [
                'role_key' => 'platform_admin',
                'name' => 'Platform Admin',
                'role_level' => 'platform',
                'visible_in_tenant_ui' => 0,
                'assignable_by_tenant' => 0,
                'is_active' => 1,
            ],

            [
                'role_key' => 'coordinador_expansion',
                'name' => 'Solicitante',
                'role_level' => 'tenant',
                'visible_in_tenant_ui' => 1,
                'assignable_by_tenant' => 1,
                'is_active' => 1,
            ],
            [
                'role_key' => 'gestor_regional',
                'name' => 'Gestor Regional',
                'role_level' => 'tenant',
                'visible_in_tenant_ui' => 1,
                'assignable_by_tenant' => 1,
                'is_active' => 1,
            ],
            [
                'role_key' => 'biologo',
                'name' => 'Biólogo',
                'role_level' => 'tenant',
                'visible_in_tenant_ui' => 1,
                'assignable_by_tenant' => 1,
                'is_active' => 1,
            ],
            [
                'role_key' => 'validador_documental',
                'name' => 'Validador Documental',
                'role_level' => 'tenant',
                'visible_in_tenant_ui' => 1,
                'assignable_by_tenant' => 1,
                'is_active' => 1,
            ],

            [
                'role_key' => 'gerente_expansion',
                'name' => 'Gerente de Expansión',
                'role_level' => 'tenant',
                'visible_in_tenant_ui' => 0,
                'assignable_by_tenant' => 0,
                'is_active' => 1,
            ],
            [
                'role_key' => 'director_regional',
                'name' => 'Director Regional',
                'role_level' => 'tenant',
                'visible_in_tenant_ui' => 0,
                'assignable_by_tenant' => 0,
                'is_active' => 1,
            ],
            [
                'role_key' => 'coordinador_legal',
                'name' => 'Coordinador Legal',
                'role_level' => 'tenant',
                'visible_in_tenant_ui' => 0,
                'assignable_by_tenant' => 0,
                'is_active' => 1,
            ],
            [
                'role_key' => 'gerente_relaciones_gubernamentales',
                'name' => 'Gerente de Relaciones Gubernamentales',
                'role_level' => 'tenant',
                'visible_in_tenant_ui' => 0,
                'assignable_by_tenant' => 0,
                'is_active' => 1,
            ],
        ];

        foreach ($rows as &$row) {
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
        }

        DB::table('roles')->upsert(
            $rows,
            ['role_key'],
            ['name', 'role_level', 'visible_in_tenant_ui', 'assignable_by_tenant', 'is_active', 'updated_at']
        );
    }
}