<?php

declare(strict_types=1);

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Services\Attachments\AttachmentStorageService;
use App\Services\History\ProcedureHistoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApplicantRequirementController extends Controller
{
    public function __construct(
        private readonly AttachmentStorageService $attachments,
    ) {
    }

    public function store(
        Request $request,
        int $requirement,
        ProcedureHistoryService $history
    ) {
        $tenantId = $this->tenantId();
        $userId   = (int) auth()->id();
        $actor    = $request->user();

        $req = DB::table('procedure_requirements as req')
            ->join('procedures as pr', 'pr.id', '=', 'req.procedure_id')
            ->join('projects as pj', 'pj.id', '=', 'pr.project_id')
            ->join('requirement_definitions as rd', 'rd.id', '=', 'req.requirement_definition_id')
            ->where('req.id', $requirement)
            ->where('pr.tenant_id', $tenantId)
            ->where('pj.requested_by', $userId)
            ->select([
                'req.id as requirement_id',
                'req.status as requirement_status',
                'req.requirement_definition_id',
                'rd.name as requirement_name',
                'rd.code as requirement_code',
                'pr.id as procedure_id',
                'pr.status as procedure_status',
                'pj.id as project_id',
            ])
            ->first();

        abort_if(!$req, 404, 'El requisito no existe o no pertenece al solicitante.');
        abort_if(!in_array($req->procedure_status, ['draft', 'returned'], true), 403, 'Este trámite no permite carga en su estado actual.');

        $data = $request->validate([
            'pdf' => ['required', 'file', 'mimes:pdf', 'max:20480'],
            'open_procedure' => ['nullable', 'integer'],
            'focus_requirement' => ['nullable', 'integer'],
        ], [], [
            'pdf' => 'archivo PDF',
        ]);

        $file = $data['pdf'];

        DB::transaction(function () use (
            $tenantId,
            $userId,
            $actor,
            $req,
            $file,
            $history
        ) {
            $stored = $this->attachments->storeRequirementPdf(
                tenantId: $tenantId,
                projectId: (int) $req->project_id,
                procedureId: (int) $req->procedure_id,
                requirementDefinitionId: (int) $req->requirement_definition_id,
                uploadedBy: $userId,
                ownerUserId: $userId,
                file: $file,
                documentKey: (string) $req->requirement_code,
            );

            $projectReusableId = $this->attachments->upsertProjectReusableDocument(
                tenantId: $tenantId,
                projectId: (int) $req->project_id,
                requirementDefinitionId: (int) $req->requirement_definition_id,
                attachmentId: $stored->id,
                documentKey: (string) $req->requirement_code,
                label: (string) $req->requirement_name,
                uploadedBy: $userId,
            );

            $siblings = DB::table('procedure_requirements as req')
                ->join('procedures as pr', 'pr.id', '=', 'req.procedure_id')
                ->where('pr.project_id', $req->project_id)
                ->where('req.requirement_definition_id', $req->requirement_definition_id)
                ->select([
                    'req.id as requirement_id',
                    'req.status as previous_status',
                    'req.requirement_definition_id',
                    'pr.id as procedure_id',
                    'pr.status as procedure_status',
                ])
                ->get();

            $historyEntries = [];

            foreach ($siblings as $sibling) {
                $this->attachments->linkAttachmentToRequirement(
                    procedureRequirementId: (int) $sibling->requirement_id,
                    attachmentId: $stored->id,
                    linkedBy: $userId,
                    replaceExisting: true,
                    notes: 'Ligado automáticamente desde documento reusable del proyecto #' . $projectReusableId,
                );

                DB::table('procedure_requirements')
                    ->where('id', $sibling->requirement_id)
                    ->update([
                        'status'       => 'uploaded',
                        'observation'  => null,
                        'validated_by' => null,
                        'validated_at' => null,
                        'updated_at'   => now(),
                    ]);

                $event = in_array($sibling->previous_status, ['observed', 'rejected'], true)
                    ? 'requirement_resubmitted'
                    : 'requirement_uploaded';

                $title = in_array($sibling->previous_status, ['observed', 'rejected'], true)
                    ? 'Documento corregido y resubido'
                    : 'Documento subido';

                $notes = ((int) $sibling->procedure_id === (int) $req->procedure_id)
                    ? 'El solicitante cargó un nuevo PDF para el requisito.'
                    : 'Se actualizó automáticamente este requisito equivalente con el documento reusable del proyecto.';

                $historyEntries[] = [
                    'procedure_id' => (int) $sibling->procedure_id,
                    'event' => $event,
                    'title' => $title,
                    'notes' => $notes,
                    'procedure_requirement_id' => (int) $sibling->requirement_id,
                    'requirement_definition_id' => (int) $sibling->requirement_definition_id,
                    'attachment_id' => $stored->id,
                    'actor_role' => 'applicant',
                    'meta' => [
                        'file_name' => $stored->fileName,
                        'original_name' => $stored->originalName ?: $stored->fileName,
                        'document_key' => $req->requirement_code,
                        'project_reusable_document_id' => $projectReusableId,
                        'auto_reused' => ((int) $sibling->procedure_id !== (int) $req->procedure_id),
                    ],
                ];
            }

            $history->recordMany($historyEntries, $actor);
        });

        return $this->redirectToProjectRequirements(
            (int) $req->project_id,
            (int) ($request->input('open_procedure') ?: $req->procedure_id),
            (int) ($request->input('focus_requirement') ?: $req->requirement_id),
            'PDF subido correctamente. Se reutilizó en los requisitos equivalentes del proyecto.'
        );
    }

    public function reuseProjectDocument(
        Request $request,
        int $requirement,
        ProcedureHistoryService $history
    ) {
        $tenantId = $this->tenantId();
        $userId   = (int) auth()->id();
        $actor    = $request->user();

        $req = DB::table('procedure_requirements as req')
            ->join('procedures as pr', 'pr.id', '=', 'req.procedure_id')
            ->join('projects as pj', 'pj.id', '=', 'pr.project_id')
            ->where('req.id', $requirement)
            ->where('pr.tenant_id', $tenantId)
            ->where('pj.requested_by', $userId)
            ->select([
                'req.id as requirement_id',
                'req.status as requirement_status',
                'req.requirement_definition_id',
                'pr.id as procedure_id',
                'pr.status as procedure_status',
                'pj.id as project_id',
            ])
            ->first();

        abort_if(!$req, 404, 'El requisito no existe o no pertenece al solicitante.');
        abort_if(!in_array($req->procedure_status, ['draft', 'returned'], true), 403, 'Este trámite no permite carga en su estado actual.');

        $data = $request->validate([
            'project_reusable_document_id' => ['required', 'integer'],
            'open_procedure' => ['nullable', 'integer'],
            'focus_requirement' => ['nullable', 'integer'],
        ]);

        $doc = DB::table('project_reusable_documents as prd')
            ->join('attachments as a', 'a.id', '=', 'prd.attachment_id')
            ->where('prd.id', $data['project_reusable_document_id'])
            ->where('prd.tenant_id', $tenantId)
            ->where('prd.project_id', $req->project_id)
            ->where('prd.requirement_definition_id', $req->requirement_definition_id)
            ->where('prd.status', 'active')
            ->select([
                'prd.id',
                'prd.attachment_id',
                'a.file_name',
            ])
            ->first();

        abort_if(!$doc, 404, 'El documento reusable no existe o no está disponible.');

        DB::transaction(function () use ($req, $doc, $userId, $actor, $history) {
            $previous = DB::table('procedure_requirements')
                ->where('id', $req->requirement_id)
                ->value('status');

            $this->attachments->linkAttachmentToRequirement(
                procedureRequirementId: (int) $req->requirement_id,
                attachmentId: (int) $doc->attachment_id,
                linkedBy: $userId,
                replaceExisting: true,
                notes: 'Documento reusable del proyecto',
            );

            DB::table('procedure_requirements')
                ->where('id', $req->requirement_id)
                ->update([
                    'status'       => 'uploaded',
                    'observation'  => null,
                    'validated_by' => null,
                    'validated_at' => null,
                    'updated_at'   => now(),
                ]);

            $event = in_array($previous, ['observed', 'rejected'], true)
                ? 'requirement_resubmitted'
                : 'requirement_reused';

            $title = in_array($previous, ['observed', 'rejected'], true)
                ? 'Documento corregido mediante reusable'
                : 'Documento reusable aplicado';

            $notes = in_array($previous, ['observed', 'rejected'], true)
                ? 'El solicitante corrigió el requisito usando un documento reusable del proyecto.'
                : 'El solicitante vinculó un documento reusable del proyecto al requisito.';

            $history->record(
                procedureId: (int) $req->procedure_id,
                event: $event,
                data: [
                    'title' => $title,
                    'notes' => $notes,
                    'procedure_requirement_id' => (int) $req->requirement_id,
                    'requirement_definition_id' => (int) $req->requirement_definition_id,
                    'attachment_id' => (int) $doc->attachment_id,
                    'actor_role' => 'applicant',
                    'meta' => [
                        'project_reusable_document_id' => (int) $doc->id,
                        'file_name' => $doc->file_name,
                    ],
                ],
                actor: $actor
            );
        });

        return $this->redirectToProjectRequirements(
            (int) $req->project_id,
            (int) ($request->input('open_procedure') ?: $req->procedure_id),
            (int) ($request->input('focus_requirement') ?: $req->requirement_id),
            'Documento reusable aplicado correctamente al requisito.'
        );
    }

    private function tenantId(): int
    {
        return (int) (session('tenant_id') ?: session('current_tenant_id') ?: (auth()->user()->tenant_id ?? 0));
    }

    private function redirectToProjectRequirements(int $projectId, int $openProcedureId, int $focusRequirementId, string $message)
    {
        return redirect()
            ->route('applicant.projects.requirements', [
                'project' => $projectId,
                'open_procedure' => $openProcedureId,
                'focus_requirement' => $focusRequirementId,
            ])
            ->with('ok', $message)
            ->with('ui.open_procedure_id', $openProcedureId)
            ->with('ui.focus_requirement_id', $focusRequirementId);
    }
}