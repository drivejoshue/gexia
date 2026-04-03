<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EnvironmentalCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        /*
        |--------------------------------------------------------------------------
        | 1) TIPOS DE TRÁMITE
        |--------------------------------------------------------------------------
        */
        $procedureTypes = [
            [
                'code' => 'RME_GENERADOR',
                'name' => 'Registro como Generador de Residuos de Manejo Especial',
                'asset_type' => 'mixed',
                'description' => 'Registro por tienda, CEDIS, proyecto o adecuación para generación de residuos de manejo especial.',
                'has_annual_compliance' => 1,
                'requires_authority_filing' => 1,
                'requires_deliverable' => 1,
                'is_active' => 1,
            ],
            [
                'code' => 'RME_PLAN_MANEJO',
                'name' => 'Registro de Plan de Manejo / No aplicabilidad',
                'asset_type' => 'mixed',
                'description' => 'Registro de plan de manejo propuesto por particulares y/o no aplicabilidad.',
                'has_annual_compliance' => 1,
                'requires_authority_filing' => 1,
                'requires_deliverable' => 1,
                'is_active' => 1,
            ],
            [
                'code' => 'MIA',
                'name' => 'Manifestación de Impacto Ambiental',
                'asset_type' => 'project',
                'description' => 'Trámite para proyectos nuevos / construcciones desde cero.',
                'has_annual_compliance' => 0,
                'requires_authority_filing' => 1,
                'requires_deliverable' => 1,
                'is_active' => 1,
            ],
            [
                'code' => 'OPINION_AMBIENTAL',
                'name' => 'Opinión Ambiental',
                'asset_type' => 'project',
                'description' => 'Trámite de regularización para predios con construcción total o parcial.',
                'has_annual_compliance' => 0,
                'requires_authority_filing' => 1,
                'requires_deliverable' => 1,
                'is_active' => 1,
            ],
            [
                'code' => 'MEMORIA_TECNICA_AMBIENTAL',
                'name' => 'Memoria Técnica Ambiental',
                'asset_type' => 'project',
                'description' => 'Regularización ambiental en operación; V1 usa paquete documental base similar a opinión ambiental.',
                'has_annual_compliance' => 0,
                'requires_authority_filing' => 1,
                'requires_deliverable' => 1,
                'is_active' => 1,
            ],
            [
                'code' => 'RME_CENTRO_ACOPIO',
                'name' => 'Autorización de Centro de Acopio / Reutilización / Reciclaje / Tratamiento',
                'asset_type' => 'cedis',
                'description' => 'Autorización por CEDIS para acopio temporal y operaciones asociadas de residuos de manejo especial.',
                'has_annual_compliance' => 1,
                'requires_authority_filing' => 1,
                'requires_deliverable' => 1,
                'is_active' => 1,
            ],
            [
                'code' => 'RME_TRANSPORTE',
                'name' => 'Registro de Recolección y Transporte de Residuos de Manejo Especial',
                'asset_type' => 'vehicle',
                'description' => 'Registro para unidades propias o rentadas que recolectan residuos y los trasladan al CEDIS.',
                'has_annual_compliance' => 1,
                'requires_authority_filing' => 1,
                'requires_deliverable' => 1,
                'is_active' => 1,
            ],
        ];

        foreach ($procedureTypes as &$row) {
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
        }

        DB::table('procedure_types')->upsert(
            $procedureTypes,
            ['code'],
            [
                'name',
                'asset_type',
                'description',
                'has_annual_compliance',
                'requires_authority_filing',
                'requires_deliverable',
                'is_active',
                'updated_at',
            ]
        );

        $typeIds = DB::table('procedure_types')->pluck('id', 'code')->all();

        /*
        |--------------------------------------------------------------------------
        | 2) ETAPAS V1
        |--------------------------------------------------------------------------
        */
        $stageTemplate = [
            ['stage_key' => 'draft', 'name' => 'Borrador', 'sort_order' => 10, 'is_initial' => 1, 'is_final' => 0],
            ['stage_key' => 'submitted', 'name' => 'Solicitud enviada', 'sort_order' => 20, 'is_initial' => 0, 'is_final' => 0],
            ['stage_key' => 'requirements_review', 'name' => 'Revisión documental', 'sort_order' => 30, 'is_initial' => 0, 'is_final' => 0],
            ['stage_key' => 'needs_correction', 'name' => 'Corrección solicitada', 'sort_order' => 40, 'is_initial' => 0, 'is_final' => 0],
            ['stage_key' => 'ready_to_file', 'name' => 'Expediente completo', 'sort_order' => 50, 'is_initial' => 0, 'is_final' => 0],
            ['stage_key' => 'filed', 'name' => 'Ingresado ante autoridad', 'sort_order' => 60, 'is_initial' => 0, 'is_final' => 0],
            ['stage_key' => 'technical_review', 'name' => 'Revisión técnica', 'sort_order' => 70, 'is_initial' => 0, 'is_final' => 0],
            ['stage_key' => 'conditioned', 'name' => 'Condicionado', 'sort_order' => 80, 'is_initial' => 0, 'is_final' => 0],
            ['stage_key' => 'completed', 'name' => 'Concluido', 'sort_order' => 90, 'is_initial' => 0, 'is_final' => 0],
            ['stage_key' => 'closed', 'name' => 'Cerrado', 'sort_order' => 100, 'is_initial' => 0, 'is_final' => 1],
        ];

        $stageRows = [];
        foreach ($typeIds as $typeId) {
            foreach ($stageTemplate as $stage) {
                $stageRows[] = [
                    'procedure_type_id' => $typeId,
                    'stage_key' => $stage['stage_key'],
                    'name' => $stage['name'],
                    'sort_order' => $stage['sort_order'],
                    'is_initial' => $stage['is_initial'],
                    'is_final' => $stage['is_final'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('procedure_type_stages')->upsert(
            $stageRows,
            ['procedure_type_id', 'stage_key'],
            ['name', 'sort_order', 'is_initial', 'is_final', 'updated_at']
        );

        /*
        |--------------------------------------------------------------------------
        | 3) DEFINICIONES DE REQUISITOS
        |--------------------------------------------------------------------------
        */
        $requirements = [
            [
                'code' => 'CONSTANCIA_FISCAL',
                'name' => 'Constancia de Situación Fiscal',
                'description' => 'Constancia del establecimiento o promovente.',
                'reusable_level' => 'corporate',
                'file_required' => 1,
                'multiple_files' => 0,
                'is_active' => 1,
            ],
            [
                'code' => 'ACTA_CONSTITUTIVA',
                'name' => 'Acta constitutiva',
                'description' => 'Acta de la empresa con datos de escritura, notario, accionistas y representante legal.',
                'reusable_level' => 'corporate',
                'file_required' => 1,
                'multiple_files' => 0,
                'is_active' => 1,
            ],
            [
                'code' => 'PODER_NOTARIAL',
                'name' => 'Poder notarial del representante legal',
                'description' => 'Poder legal con datos de escritura, notario y partes que otorgan/reciben poder.',
                'reusable_level' => 'corporate',
                'file_required' => 1,
                'multiple_files' => 0,
                'is_active' => 1,
            ],
            [
                'code' => 'INE_REPRESENTANTE',
                'name' => 'Identificación oficial del representante legal',
                'description' => 'INE o identificación oficial vigente.',
                'reusable_level' => 'corporate',
                'file_required' => 1,
                'multiple_files' => 0,
                'is_active' => 1,
            ],
            [
                'code' => 'COMPROBANTE_DOMICILIO',
                'name' => 'Comprobante de domicilio',
                'description' => 'Comprobante del establecimiento o proyecto.',
                'reusable_level' => 'site',
                'file_required' => 1,
                'multiple_files' => 0,
                'is_active' => 1,
            ],
            [
                'code' => 'ARRENDAMIENTO_NOTARIADO',
                'name' => 'Contrato de arrendamiento notariado',
                'description' => 'Contrato de arrendamiento con identificaciones de firmantes.',
                'reusable_level' => 'site',
                'file_required' => 1,
                'multiple_files' => 0,
                'is_active' => 1,
            ],
            [
                'code' => 'ESCRITURAS_PREDIO',
                'name' => 'Escrituras del predio',
                'description' => 'Escrituras del inmueble.',
                'reusable_level' => 'site',
                'file_required' => 1,
                'multiple_files' => 0,
                'is_active' => 1,
            ],
            [
                'code' => 'MEMORIA_FOTOGRAFICA',
                'name' => 'Memoria fotográfica',
                'description' => 'Fotografías del inmueble o proyecto.',
                'reusable_level' => 'project',
                'file_required' => 1,
                'multiple_files' => 1,
                'is_active' => 1,
            ],
            [
                'code' => 'REPORTE_INSTALACIONES',
                'name' => 'Reporte fotográfico de instalaciones',
                'description' => 'Fotografías de generación, manejo y almacenamiento temporal de residuos.',
                'reusable_level' => 'site',
                'file_required' => 1,
                'multiple_files' => 1,
                'is_active' => 1,
            ],
            [
                'code' => 'UBICACION_COORDENADAS',
                'name' => 'Ubicación y coordenadas',
                'description' => 'Documento con ubicación y coordenadas del proyecto.',
                'reusable_level' => 'project',
                'file_required' => 1,
                'multiple_files' => 0,
                'is_active' => 1,
            ],
            [
                'code' => 'PLANOS_PDF_DWG',
                'name' => 'Planos arquitectónicos PDF y DWG',
                'description' => 'Planos del proyecto en PDF y DWG.',
                'reusable_level' => 'project',
                'file_required' => 1,
                'multiple_files' => 1,
                'is_active' => 1,
            ],
            [
                'code' => 'MEMORIA_DESCRIPTIVA',
                'name' => 'Memoria descriptiva del proyecto',
                'description' => 'Incluye nombre del proyecto, descripción, cuadro de construcción, uso de suelo, fechas, horario e inversión.',
                'reusable_level' => 'project',
                'file_required' => 1,
                'multiple_files' => 0,
                'is_active' => 1,
            ],
            [
                'code' => 'ANTECEDENTES_CONSTRUCCION',
                'name' => 'Permisos/antecedentes de construcción',
                'description' => 'Licencia, uso de suelo, estudio de riesgo y trámites ambientales previos.',
                'reusable_level' => 'project',
                'file_required' => 1,
                'multiple_files' => 1,
                'is_active' => 1,
            ],
   [
    'code' => 'AUTORIZACION_IMPACTO_AMBIENTAL',
    'name' => 'Autorización en materia de impacto ambiental',
    'description' => 'Autorización previa y fecha de inicio de operaciones.',
    'reusable_level' => 'site',
    'file_required' => 1,
    'multiple_files' => 0,
    'is_active' => 1,
],
[
    'code' => 'ANUENCIA_MUNICIPAL',
    'name' => 'Anuencia municipal y factibilidades',
    'description' => 'Anuencia municipal y factibilidades de servicios.',
    'reusable_level' => 'site',
    'file_required' => 1,
    'multiple_files' => 1,
    'is_active' => 1,
],
[
    'code' => 'FIANZA_AMBIENTAL',
    'name' => 'Fianza ambiental',
    'description' => 'Fianza para daños al ambiente y limpieza al cierre/suspensión.',
    'reusable_level' => 'site',
    'file_required' => 1,
    'multiple_files' => 0,
    'is_active' => 1,
],
[
    'code' => 'PLAN_MANEJO_INTEGRAL',
    'name' => 'Plan de manejo integral',
    'description' => 'Descripción de residuos, métodos de valorización/tratamiento y procedimientos de salida/comercialización.',
    'reusable_level' => 'site',
    'file_required' => 1,
    'multiple_files' => 0,
    'is_active' => 1,
],
            [
                'code' => 'CONSTANCIA_CAPACITACION_RME',
                'name' => 'Constancia de capacitación RME',
                'description' => 'Constancia de capacitación en gestión de residuos de manejo especial.',
                'reusable_level' => 'vehicle',
                'file_required' => 1,
                'multiple_files' => 0,
                'is_active' => 1,
            ],
            [
                'code' => 'PROGRAMA_CONTINGENCIAS',
                'name' => 'Programa de atención a contingencias',
                'description' => 'Programa de atención a contingencias ambientales.',
                'reusable_level' => 'vehicle',
                'file_required' => 1,
                'multiple_files' => 0,
                'is_active' => 1,
            ],
            [
                'code' => 'TARJETA_CIRCULACION',
                'name' => 'Tarjeta de circulación',
                'description' => 'Tarjeta de circulación de cada vehículo.',
                'reusable_level' => 'vehicle',
                'file_required' => 1,
                'multiple_files' => 1,
                'is_active' => 1,
            ],
            [
                'code' => 'DOCUMENTO_POSESION_VEHICULO',
                'name' => 'Documento de posesión del vehículo',
                'description' => 'Comodato, arrendamiento, factura endosada, contrato, instrumento notarial o sentencia.',
                'reusable_level' => 'vehicle',
                'file_required' => 1,
                'multiple_files' => 1,
                'is_active' => 1,
            ],
            [
                'code' => 'VERIFICACION_VEHICULAR',
                'name' => 'Verificación vehicular',
                'description' => 'Certificado vigente de verificación de emisiones.',
                'reusable_level' => 'vehicle',
                'file_required' => 1,
                'multiple_files' => 1,
                'is_active' => 1,
            ],
            [
                'code' => 'POLIZA_RC_AMBIENTAL',
                'name' => 'Póliza de seguro de responsabilidad civil',
                'description' => 'Póliza vigente que ampare daños al ambiente y terceros.',
                'reusable_level' => 'vehicle',
                'file_required' => 1,
                'multiple_files' => 1,
                'is_active' => 1,
            ],
            [
                'code' => 'REPORTE_FOTOGRAFICO_VEHICULO',
                'name' => 'Reporte fotográfico del vehículo',
                'description' => 'Fotografías de los cuatro lados con placas legibles.',
                'reusable_level' => 'vehicle',
                'file_required' => 1,
                'multiple_files' => 1,
                'is_active' => 1,
            ],
        ];

        foreach ($requirements as &$row) {
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
        }

        DB::table('requirement_definitions')->upsert(
            $requirements,
            ['code'],
            ['name', 'description', 'reusable_level', 'file_required', 'multiple_files', 'is_active', 'updated_at']
        );

        $requirementIds = DB::table('requirement_definitions')->pluck('id', 'code')->all();

        /*
        |--------------------------------------------------------------------------
        | 4) RELACIÓN TRÁMITE -> REQUISITOS
        |--------------------------------------------------------------------------
        */
        $map = [
            'RME_GENERADOR' => [
                'CONSTANCIA_FISCAL',
                'ACTA_CONSTITUTIVA',
                'PODER_NOTARIAL',
                'INE_REPRESENTANTE',
                'COMPROBANTE_DOMICILIO',
                'REPORTE_INSTALACIONES',
                'ARRENDAMIENTO_NOTARIADO',
                'ESCRITURAS_PREDIO',
            ],

            'RME_PLAN_MANEJO' => [
                'CONSTANCIA_FISCAL',
                'ACTA_CONSTITUTIVA',
                'PODER_NOTARIAL',
                'INE_REPRESENTANTE',
                'COMPROBANTE_DOMICILIO',
                'REPORTE_INSTALACIONES',
                'ARRENDAMIENTO_NOTARIADO',
                'ESCRITURAS_PREDIO',
            ],

            'MIA' => [
                'CONSTANCIA_FISCAL',
                'ACTA_CONSTITUTIVA',
                'PODER_NOTARIAL',
                'INE_REPRESENTANTE',
                'COMPROBANTE_DOMICILIO',
                'ARRENDAMIENTO_NOTARIADO',
                'ESCRITURAS_PREDIO',
                'MEMORIA_FOTOGRAFICA',
                'UBICACION_COORDENADAS',
                'PLANOS_PDF_DWG',
                'REPORTE_INSTALACIONES',
                'MEMORIA_DESCRIPTIVA',
            ],

            'OPINION_AMBIENTAL' => [
                'CONSTANCIA_FISCAL',
                'ACTA_CONSTITUTIVA',
                'PODER_NOTARIAL',
                'INE_REPRESENTANTE',
                'COMPROBANTE_DOMICILIO',
                'ARRENDAMIENTO_NOTARIADO',
                'ESCRITURAS_PREDIO',
                'MEMORIA_FOTOGRAFICA',
                'UBICACION_COORDENADAS',
                'PLANOS_PDF_DWG',
                'REPORTE_INSTALACIONES',
                'MEMORIA_DESCRIPTIVA',
                'ANTECEDENTES_CONSTRUCCION',
            ],

            'MEMORIA_TECNICA_AMBIENTAL' => [
                'CONSTANCIA_FISCAL',
                'ACTA_CONSTITUTIVA',
                'PODER_NOTARIAL',
                'INE_REPRESENTANTE',
                'COMPROBANTE_DOMICILIO',
                'ARRENDAMIENTO_NOTARIADO',
                'ESCRITURAS_PREDIO',
                'MEMORIA_FOTOGRAFICA',
                'UBICACION_COORDENADAS',
                'PLANOS_PDF_DWG',
                'REPORTE_INSTALACIONES',
                'MEMORIA_DESCRIPTIVA',
                'ANTECEDENTES_CONSTRUCCION',
            ],

            'RME_CENTRO_ACOPIO' => [
                'COMPROBANTE_DOMICILIO',
                'AUTORIZACION_IMPACTO_AMBIENTAL',
                'ANUENCIA_MUNICIPAL',
                'FIANZA_AMBIENTAL',
                'CONSTANCIA_CAPACITACION_RME',
                'REPORTE_INSTALACIONES',
                'PLAN_MANEJO_INTEGRAL',
                'PROGRAMA_CONTINGENCIAS',
            ],

            'RME_TRANSPORTE' => [
                'TARJETA_CIRCULACION',
                'DOCUMENTO_POSESION_VEHICULO',
                'VERIFICACION_VEHICULAR',
                'POLIZA_RC_AMBIENTAL',
                'REPORTE_FOTOGRAFICO_VEHICULO',
                'CONSTANCIA_CAPACITACION_RME',
                'PROGRAMA_CONTINGENCIAS',
            ],
        ];

        $rows = [];
        foreach ($map as $typeCode => $requirementCodes) {
            $typeId = $typeIds[$typeCode] ?? null;
            if (!$typeId) {
                continue;
            }

            $sort = 10;
            foreach ($requirementCodes as $code) {
                $requirementId = $requirementIds[$code] ?? null;
                if (!$requirementId) {
                    continue;
                }

                $rows[] = [
                    'procedure_type_id' => $typeId,
                    'requirement_definition_id' => $requirementId,
                    'is_required' => 1,
                    'sort_order' => $sort,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $sort += 10;
            }
        }

        DB::table('procedure_type_requirements')->upsert(
            $rows,
            ['procedure_type_id', 'requirement_definition_id'],
            ['is_required', 'sort_order', 'updated_at']
        );
    }
}