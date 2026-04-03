<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FlowResetTenantData extends Command
{
    protected $signature = 'flow:reset-tenant-data
                            {--tenant= : ID del tenant}
                            {--hard : También borra organizaciones, sitios e invitaciones del tenant}
                            {--force : Ejecuta sin confirmación}';

    protected $description = 'Resetea datos operativos y documentales del tenant para pruebas limpias, conservando su configuración base.';

    public function handle(): int
    {
        $tenantId = (int) $this->option('tenant');
        $hard = (bool) $this->option('hard');

        if ($tenantId <= 0) {
            $this->error('Debes indicar --tenant=ID');
            return self::FAILURE;
        }

        $message = $hard
            ? "Esto borrará TODO el contenido operativo del tenant {$tenantId}, incluyendo organizaciones, sitios e invitaciones."
            : "Esto borrará el contenido operativo del tenant {$tenantId} (proyectos, trámites, documentos, preguntas IA, links públicos e indexación externa), conservando configuración y usuarios.";

        if (!$this->option('force') && !$this->confirm($message . ' ¿Continuar?')) {
            $this->warn('Operación cancelada.');
            return self::SUCCESS;
        }

        $this->info("Preparando reset del tenant {$tenantId}...");

        $projectIds = DB::table('projects')
            ->where('tenant_id', $tenantId)
            ->pluck('id');

        $procedureIds = DB::table('procedures')
            ->where('tenant_id', $tenantId)
            ->pluck('id');

        $stageStateIds = $procedureIds->isNotEmpty()
            ? DB::table('procedure_stage_states')->whereIn('procedure_id', $procedureIds)->pluck('id')
            : collect();

        $requirementIds = $procedureIds->isNotEmpty()
            ? DB::table('procedure_requirements')->whereIn('procedure_id', $procedureIds)->pluck('id')
            : collect();

        $publicLinkIds = DB::table('public_upload_links')
            ->where('tenant_id', $tenantId)
            ->pluck('id');

        $externalDocumentIds = DB::table('external_documents')
            ->where('tenant_id', $tenantId)
            ->pluck('id');

        $organizationIds = $hard
            ? DB::table('organizations')->where('tenant_id', $tenantId)->pluck('id')
            : collect();

        $siteIds = $hard
            ? DB::table('sites')->where('tenant_id', $tenantId)->pluck('id')
            : collect();

        $attachmentRows = DB::table('attachments')
            ->where('tenant_id', $tenantId)
            ->select(['id', 'file_path'])
            ->get();

        $paths = $attachmentRows
            ->pluck('file_path')
            ->filter()
            ->map(fn ($p) => ltrim(str_replace('\\', '/', (string) $p), '/'))
            ->unique()
            ->values();

        $this->line('Borrando archivos físicos...');
        $this->deletePhysicalFiles($paths, $tenantId);

        DB::transaction(function () use (
            $tenantId,
            $hard,
            $projectIds,
            $procedureIds,
            $stageStateIds,
            $requirementIds,
            $publicLinkIds,
            $externalDocumentIds,
            $organizationIds,
            $siteIds
        ) {
            DB::table('ai_query_logs')
                ->where('tenant_id', $tenantId)
                ->delete();

            DB::table('tenant_usage_counters')
                ->where('tenant_id', $tenantId)
                ->delete();

            if ($externalDocumentIds->isNotEmpty()) {
                DB::table('external_document_chunks')
                    ->whereIn('external_document_id', $externalDocumentIds)
                    ->delete();
            }

            DB::table('external_documents')
                ->where('tenant_id', $tenantId)
                ->delete();

            if ($stageStateIds->isNotEmpty()) {
                DB::table('procedure_stage_comments')
                    ->whereIn('procedure_stage_state_id', $stageStateIds)
                    ->delete();
            }

            if ($requirementIds->isNotEmpty()) {
                DB::table('procedure_requirement_attachments')
                    ->whereIn('procedure_requirement_id', $requirementIds)
                    ->delete();
            }

            DB::table('user_reusable_documents')
                ->where('tenant_id', $tenantId)
                ->delete();

            if ($projectIds->isNotEmpty()) {
                DB::table('project_reusable_documents')
                    ->whereIn('project_id', $projectIds)
                    ->delete();
            }

            if ($procedureIds->isNotEmpty()) {
                DB::table('procedure_stage_alerts')
                    ->whereIn('procedure_id', $procedureIds)
                    ->delete();

                DB::table('procedure_stage_logs')
                    ->whereIn('procedure_id', $procedureIds)
                    ->delete();

                DB::table('procedure_payments')
                    ->whereIn('procedure_id', $procedureIds)
                    ->delete();

                DB::table('deliverables')
                    ->whereIn('procedure_id', $procedureIds)
                    ->delete();

                DB::table('procedure_histories')
                    ->whereIn('procedure_id', $procedureIds)
                    ->delete();

                DB::table('procedure_requirements')
                    ->whereIn('procedure_id', $procedureIds)
                    ->delete();

                DB::table('procedure_stage_states')
                    ->whereIn('procedure_id', $procedureIds)
                    ->delete();

                DB::table('procedures')
                    ->whereIn('id', $procedureIds)
                    ->delete();
            }

            DB::table('attachments')
                ->where('tenant_id', $tenantId)
                ->delete();

            if ($publicLinkIds->isNotEmpty()) {
                DB::table('public_upload_links')
                    ->whereIn('id', $publicLinkIds)
                    ->delete();
            }

            if ($projectIds->isNotEmpty()) {
                DB::table('projects')
                    ->whereIn('id', $projectIds)
                    ->delete();
            }

            if ($hard) {
                if ($siteIds->isNotEmpty()) {
                    DB::table('sites')
                        ->whereIn('id', $siteIds)
                        ->delete();
                }

                DB::table('authorized_emails')
                    ->where('tenant_id', $tenantId)
                    ->delete();

                if ($organizationIds->isNotEmpty()) {
                    DB::table('organizations')
                        ->whereIn('id', $organizationIds)
                        ->delete();
                }
            }
        });

        $this->info($hard
            ? "Reset hard completado para tenant {$tenantId}."
            : "Reset operativo completado para tenant {$tenantId}.");

        return self::SUCCESS;
    }

    private function deletePhysicalFiles(Collection $paths, int $tenantId): void
    {
        foreach ($paths as $path) {
            $normalized = ltrim((string) $path, '/');

            $candidates = collect([
                $normalized,
                preg_replace('#^(private/)+#', '', $normalized),
                'private/' . preg_replace('#^(private/)+#', '', $normalized),
            ])->filter()->unique()->values();

            foreach ($candidates as $candidate) {
                if (Storage::disk('local')->exists($candidate)) {
                    Storage::disk('local')->delete($candidate);
                }
            }
        }

        Storage::disk('local')->deleteDirectory("private/tenant_{$tenantId}");
        Storage::disk('local')->deleteDirectory("tenant_{$tenantId}");
    }
}