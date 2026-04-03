<?php

declare(strict_types=1);

namespace App\Services\Attachments;

use App\Services\Attachments\Data\StoredAttachmentData;
use Illuminate\Support\Facades\DB;

class AttachmentAccessService
{
    public function findForApplicant(int $tenantId, int $userId, int $attachmentId): ?StoredAttachmentData
    {
        $row = DB::table('attachments as a')
            ->leftJoin('projects as pj_direct', 'pj_direct.id', '=', 'a.project_id')
            ->leftJoin('procedures as pr_direct', 'pr_direct.id', '=', 'a.procedure_id')
            ->leftJoin('projects as pj_from_procedure', 'pj_from_procedure.id', '=', 'pr_direct.project_id')
            ->leftJoin('procedure_stage_states as pss', 'pss.id', '=', 'a.procedure_stage_state_id')
            ->leftJoin('procedures as pr_from_stage', 'pr_from_stage.id', '=', 'pss.procedure_id')
            ->leftJoin('projects as pj_from_stage', 'pj_from_stage.id', '=', 'pr_from_stage.project_id')
            ->where('a.id', $attachmentId)
            ->where('a.tenant_id', $tenantId)
            ->where(function ($q) use ($userId) {
                $q->where('pj_direct.requested_by', $userId)
                    ->orWhere('pj_from_procedure.requested_by', $userId)
                    ->orWhere('pj_from_stage.requested_by', $userId);
            })
            ->select('a.*')
            ->first();

        return $row ? StoredAttachmentData::fromRow($row) : null;
    }

    public function findForPortalUser(int $tenantId, int $attachmentId): ?StoredAttachmentData
    {
        $row = DB::table('attachments as a')
            ->where('a.id', $attachmentId)
            ->where('a.tenant_id', $tenantId)
            ->select('a.*')
            ->first();

        return $row ? StoredAttachmentData::fromRow($row) : null;
    }

    public function findStageAttachmentForProcedure(
        int $tenantId,
        int $procedureId,
        int $attachmentId,
    ): ?StoredAttachmentData {
        $row = DB::table('attachments as a')
            ->leftJoin('procedure_stage_states as pss', 'pss.id', '=', 'a.procedure_stage_state_id')
            ->where('a.id', $attachmentId)
            ->where('a.tenant_id', $tenantId)
            ->where(function ($q) use ($procedureId) {
                $q->where('a.procedure_id', $procedureId)
                  ->orWhere('pss.procedure_id', $procedureId);
            })
            ->select('a.*')
            ->first();

        return $row ? StoredAttachmentData::fromRow($row) : null;
    }
}