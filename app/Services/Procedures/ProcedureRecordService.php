<?php

declare(strict_types=1);

namespace App\Services\Procedures;

use Illuminate\Support\Facades\DB;

class ProcedureRecordService
{
    public function build(int $tenantId, int $procedureId): array
    {
        $procedure = $this->getProcedureDetailOrFail($tenantId, $procedureId);

        $stageStates = DB::table('procedure_stage_states')
            ->where('procedure_id', $procedureId)
            ->orderBy('sort_order')
            ->orderBy('current_cycle')
            ->orderBy('id')
            ->get();

        $stageStateIds = $stageStates->pluck('id')->filter()->values();

        $stageComments = DB::table('procedure_stage_comments')
            ->whereIn('procedure_stage_state_id', $stageStateIds)
            ->orderBy('id')
            ->get()
            ->groupBy('procedure_stage_state_id');

        $stageAttachments = DB::table('attachments')
            ->where('procedure_id', $procedureId)
            ->whereNotNull('procedure_stage_state_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->groupBy('procedure_stage_state_id');

        $requirementAttachments = DB::table('attachments')
            ->where('procedure_id', $procedureId)
            ->whereNotNull('procedure_requirement_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $timeline = DB::table('procedure_histories')
            ->where('procedure_id', $procedureId)
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get();

        $closureState = $stageStates
            ->where('stage_key', 'registry_closure')
            ->sortByDesc('id')
            ->first();

        $closureMeta = $closureState ? $this->decodeMeta($closureState->meta) : [];

        return [
            'procedure' => $procedure,
            'stageStates' => $stageStates,
            'stageComments' => $stageComments,
            'stageAttachments' => $stageAttachments,
            'requirementAttachments' => $requirementAttachments,
            'timeline' => $timeline,
            'closure' => [
                'result' => $closureMeta['closure_result'] ?? null,
                'annual_ready' => (bool) ($closureMeta['annual_ready'] ?? false),
                'closed_by_name' => $closureMeta['closed_by_name'] ?? null,
                'closed_at' => $closureMeta['closed_at'] ?? null,
            ],
        ];
    }

    protected function getProcedureDetailOrFail(int $tenantId, int $procedureId): object
    {
        $row = DB::table('procedures as pr')
            ->leftJoin('projects as pj', 'pj.id', '=', 'pr.project_id')
            ->leftJoin('users as applicant', 'applicant.id', '=', 'pr.requested_by')
            ->leftJoin('procedure_types as pt', 'pt.id', '=', 'pr.procedure_type_id')
            ->where('pr.tenant_id', $tenantId)
            ->where('pr.id', $procedureId)
            ->select([
                'pr.*',
                'pj.name as project_name',
                'pj.code as project_code',
                'applicant.name as applicant_name',
                'pt.name as procedure_type_name',
            ])
            ->first();

        abort_if(!$row, 404, 'El trámite no existe o no pertenece al tenant actual.');

        return $row;
    }

    protected function decodeMeta($meta): array
    {
        if (is_array($meta)) {
            return $meta;
        }

        if (!is_string($meta) || trim($meta) === '') {
            return [];
        }

        $decoded = json_decode($meta, true);

        return is_array($decoded) ? $decoded : [];
    }
}