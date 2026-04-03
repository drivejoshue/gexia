<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoTenantSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        /*
        |--------------------------------------------------------------------------
        | 1) TENANT
        |--------------------------------------------------------------------------
        */
        DB::table('tenants')->upsert([
            [
                'code' => 'GESTOR-VER',
                'name' => 'Gestor Ambiental Veracruz',
                'slug' => 'gestor-ambiental-veracruz',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        ], ['code'], ['name', 'slug', 'status', 'updated_at']);

        $tenantId = DB::table('tenants')->where('code', 'GESTOR-VER')->value('id');

        /*
        |--------------------------------------------------------------------------
        | 2) ORGANIZACION DEMO
        |--------------------------------------------------------------------------
        */
        DB::table('organizations')->upsert([
            [
                'tenant_id' => $tenantId,
                'code' => '3B-DEMO',
                'name' => 'Tiendas 3B Demo',
                'legal_name' => 'Tiendas 3B Demo, S.A. de C.V.',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        ], ['tenant_id', 'code'], ['name', 'legal_name', 'status', 'updated_at']);

        $organizationId = DB::table('organizations')
            ->where('tenant_id', $tenantId)
            ->where('code', '3B-DEMO')
            ->value('id');

        /*
        |--------------------------------------------------------------------------
        | 3) MODULOS V1
        |--------------------------------------------------------------------------
        */
        $v1Modules = [
            'core_access',
            'core_sites',
            'core_catalog',
            'procedures',
            'requirements_validation',
            'workflow_timeline',
            'deliverables',
            'basic_reports',
        ];

        $modules = DB::table('modules')->get();

        foreach ($modules as $module) {
            $enabled = in_array($module->module_key, $v1Modules, true) ? 1 : 0;
            $visible = in_array($module->module_key, $v1Modules, true) ? 1 : 0;

            DB::table('tenant_modules')->upsert([
                [
                    'tenant_id' => $tenantId,
                    'module_id' => $module->id,
                    'enabled' => $enabled,
                    'visible_in_menu' => $visible,
                    'starts_at' => null,
                    'ends_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            ], ['tenant_id', 'module_id'], ['enabled', 'visible_in_menu', 'starts_at', 'ends_at', 'updated_at']);
        }

        /*
        |--------------------------------------------------------------------------
        | 4) tenant_roles
        |--------------------------------------------------------------------------
        */
        $roles = DB::table('roles')->get();

        $roleConfig = [
            'platform_admin' => ['enabled' => 1, 'visible_in_ui' => 0, 'assignable_by_tenant' => 0, 'sort_order' => 1],

            'coordinador_expansion' => ['enabled' => 1, 'visible_in_ui' => 1, 'assignable_by_tenant' => 1, 'sort_order' => 10],
            'gestor_regional' => ['enabled' => 1, 'visible_in_ui' => 1, 'assignable_by_tenant' => 1, 'sort_order' => 20],
            'biologo' => ['enabled' => 1, 'visible_in_ui' => 1, 'assignable_by_tenant' => 1, 'sort_order' => 30],
            'validador_documental' => ['enabled' => 1, 'visible_in_ui' => 1, 'assignable_by_tenant' => 1, 'sort_order' => 40],

            'gerente_expansion' => ['enabled' => 1, 'visible_in_ui' => 0, 'assignable_by_tenant' => 0, 'sort_order' => 50],
            'director_regional' => ['enabled' => 1, 'visible_in_ui' => 0, 'assignable_by_tenant' => 0, 'sort_order' => 60],
            'coordinador_legal' => ['enabled' => 1, 'visible_in_ui' => 0, 'assignable_by_tenant' => 0, 'sort_order' => 70],
            'gerente_relaciones_gubernamentales' => ['enabled' => 1, 'visible_in_ui' => 0, 'assignable_by_tenant' => 0, 'sort_order' => 80],
        ];

        foreach ($roles as $role) {
            $cfg = $roleConfig[$role->role_key] ?? [
                'enabled' => 1,
                'visible_in_ui' => 0,
                'assignable_by_tenant' => 0,
                'sort_order' => 999,
            ];

            DB::table('tenant_roles')->upsert([
                [
                    'tenant_id' => $tenantId,
                    'role_id' => $role->id,
                    'enabled' => $cfg['enabled'],
                    'visible_in_ui' => $cfg['visible_in_ui'],
                    'assignable_by_tenant' => $cfg['assignable_by_tenant'],
                    'sort_order' => $cfg['sort_order'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            ], ['tenant_id', 'role_id'], ['enabled', 'visible_in_ui', 'assignable_by_tenant', 'sort_order', 'updated_at']);
        }

        /*
        |--------------------------------------------------------------------------
        | 5) USUARIOS DEMO
        |--------------------------------------------------------------------------
        | Cambia estas contraseñas después de entrar.
        |--------------------------------------------------------------------------
        */
        $users = [
            [
                'name' => 'Orbana SysAdmin',
                'email' => 'sysadmin@orbanaflow.local',
                'password' => Hash::make('Orbana123*'),
                'status' => 'active',
            ],
            [
                'name' => 'Gestor Demo',
                'email' => 'gestor@orbanaflow.local',
                'password' => Hash::make('Orbana123*'),
                'status' => 'active',
            ],
            [
                'name' => 'Solicitante Demo',
                'email' => 'solicitante@orbanaflow.local',
                'password' => Hash::make('Orbana123*'),
                'status' => 'active',
            ],
            [
                'name' => 'Biólogo Demo',
                'email' => 'biologo@orbanaflow.local',
                'password' => Hash::make('Orbana123*'),
                'status' => 'active',
            ],
            [
                'name' => 'Validador Demo',
                'email' => 'validador@orbanaflow.local',
                'password' => Hash::make('Orbana123*'),
                'status' => 'active',
            ],
        ];

        foreach ($users as $user) {
            DB::table('users')->updateOrInsert(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'password' => $user['password'],
                    'status' => $user['status'],
                    'updated_at' => $now,
                    'created_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
                ]
            );
        }

        $userIds = DB::table('users')
            ->whereIn('email', [
                'sysadmin@orbanaflow.local',
                'gestor@orbanaflow.local',
                'solicitante@orbanaflow.local',
                'biologo@orbanaflow.local',
                'validador@orbanaflow.local',
            ])
            ->pluck('id', 'email');

        /*
        |--------------------------------------------------------------------------
        | 6) MEMBERSHIPS
        |--------------------------------------------------------------------------
        */
        $memberships = [
            ['email' => 'sysadmin@orbanaflow.local', 'role_key' => 'platform_admin', 'organization_id' => null],
            ['email' => 'gestor@orbanaflow.local', 'role_key' => 'gestor_regional', 'organization_id' => $organizationId],
            ['email' => 'solicitante@orbanaflow.local', 'role_key' => 'coordinador_expansion', 'organization_id' => $organizationId],
            ['email' => 'biologo@orbanaflow.local', 'role_key' => 'biologo', 'organization_id' => $organizationId],
            ['email' => 'validador@orbanaflow.local', 'role_key' => 'validador_documental', 'organization_id' => $organizationId],
        ];

        foreach ($memberships as $item) {
            $roleId = DB::table('roles')->where('role_key', $item['role_key'])->value('id');
            $userId = $userIds[$item['email']] ?? null;

            if (!$roleId || !$userId) {
                continue;
            }

            DB::table('tenant_user_memberships')->upsert([
                [
                    'tenant_id' => $tenantId,
                    'organization_id' => $item['organization_id'],
                    'user_id' => $userId,
                    'role_id' => $roleId,
                    'status' => 'active',
                    'created_by' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            ], ['tenant_id', 'user_id', 'role_id'], ['organization_id', 'status', 'updated_at']);
        }

        /*
        |--------------------------------------------------------------------------
        | 7) SCOPES MINIMOS
        |--------------------------------------------------------------------------
        */
        foreach ($memberships as $item) {
            $roleId = DB::table('roles')->where('role_key', $item['role_key'])->value('id');
            $userId = $userIds[$item['email']] ?? null;

            if (!$roleId || !$userId) {
                continue;
            }

            $membershipId = DB::table('tenant_user_memberships')
                ->where('tenant_id', $tenantId)
                ->where('user_id', $userId)
                ->where('role_id', $roleId)
                ->value('id');

            if (!$membershipId) {
                continue;
            }

            DB::table('user_scopes')->updateOrInsert(
                [
                    'membership_id' => $membershipId,
                    'scope_type' => 'tenant',
                    'scope_ref_id' => $tenantId,
                ],
                [
                    'scope_value' => 'all',
                    'updated_at' => $now,
                    'created_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 8) SITIO DEMO
        |--------------------------------------------------------------------------
        */
        DB::table('sites')->upsert([
            [
                'tenant_id' => $tenantId,
                'organization_id' => $organizationId,
                'code' => 'STORE-VER-001',
                'name' => 'Tienda 3B Demo Veracruz',
                'site_type' => 'store',
                'region' => 'Veracruz',
                'address' => 'Sitio demo',
                'city' => 'Veracruz',
                'state' => 'Veracruz',
                'postal_code' => null,
                'lat' => null,
                'lng' => null,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        ], ['tenant_id', 'code'], ['name', 'site_type', 'region', 'address', 'city', 'state', 'postal_code', 'lat', 'lng', 'status', 'updated_at']);
    }
}