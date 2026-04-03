<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ModulesSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $rows = [
            ['module_key' => 'core_access', 'name' => 'Accesos', 'description' => 'Usuarios, invitaciones, roles y permisos', 'is_core' => 1],
            ['module_key' => 'core_sites', 'name' => 'Sitios', 'description' => 'Tiendas, sucursales, CEDIS y proyectos', 'is_core' => 1],
            ['module_key' => 'core_catalog', 'name' => 'Catálogo', 'description' => 'Catálogo de trámites y requisitos', 'is_core' => 1],
            ['module_key' => 'procedures', 'name' => 'Trámites', 'description' => 'Registro y gestión de trámites', 'is_core' => 1],
            ['module_key' => 'requirements_validation', 'name' => 'Validación documental', 'description' => 'Revisión y validación de requisitos', 'is_core' => 1],
            ['module_key' => 'workflow_timeline', 'name' => 'Workflow y timeline', 'description' => 'Etapas e historial del trámite', 'is_core' => 1],
            ['module_key' => 'deliverables', 'name' => 'Entregables', 'description' => 'Resolutivos y documentos finales', 'is_core' => 1],
            ['module_key' => 'basic_reports', 'name' => 'Reportes básicos', 'description' => 'Resumen operativo y estatus', 'is_core' => 0],
            ['module_key' => 'advanced_reports', 'name' => 'Reportes avanzados', 'description' => 'KPIs y analítica avanzada', 'is_core' => 0],
            ['module_key' => 'labs_and_third_parties', 'name' => 'Terceros / laboratoristas', 'description' => 'Intervención de terceros y certificaciones', 'is_core' => 0],
            ['module_key' => 'renewals', 'name' => 'Renovaciones', 'description' => 'Vencimientos y cumplimiento periódico', 'is_core' => 0],
            ['module_key' => 'government_followup', 'name' => 'Seguimiento gubernamental', 'description' => 'Oficios, prevenciones y seguimiento', 'is_core' => 0],
            ['module_key' => 'mobile_access', 'name' => 'Acceso móvil', 'description' => 'APIs y acceso app', 'is_core' => 0],
            ['module_key' => 'white_label', 'name' => 'White label', 'description' => 'Branding dedicado', 'is_core' => 0],
        ];

        foreach ($rows as &$row) {
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
        }

        DB::table('modules')->upsert(
            $rows,
            ['module_key'],
            ['name', 'description', 'is_core', 'updated_at']
        );
    }
}