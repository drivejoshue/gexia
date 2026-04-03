<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Attachment;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use App\Services\Timeline\ProcedureTimelineService;
use App\Services\Procedures\ProcedureStageResolver;
use App\Models\Procedure;
use App\Services\History\ProcedureHistoryService;
use App\Services\Attachments\AttachmentStorageService;

class ValidationController extends Controller
{   

    public function __construct(
    private readonly AttachmentStorageService $attachments,
) {
}



     private function tenantId(): int
    {
        return (int) session('current_tenant_id');
    }


   public function index(Request $request)
{
    $tenantId = $this->tenantId();

    $q = trim((string) $request->query('q', ''));
    $projectId = (int) $request->query('project_id', 0);
    $procedureTypeId = (int) $request->query('procedure_type_id', 0);
    $status = trim((string) $request->query('status', ''));

    $projectsFilter = DB::table('projects')
        ->where('tenant_id', $tenantId)
        ->orderBy('name')
        ->select('id', 'name', 'code')
        ->get();

    $procedureTypesFilter = DB::table('procedure_types')
        ->where('tenant_id', $tenantId)
        ->where('is_active', 1)
        ->orderBy('name')
        ->select('id', 'name')
        ->get();

    $baseQuery = DB::table('procedures as pr')
        ->join('projects as p', 'p.id', '=', 'pr.project_id')
        ->join('procedure_types as pt', 'pt.id', '=', 'pr.procedure_type_id')
        ->leftJoin('users as u', 'u.id', '=', 'p.requested_by')
        ->where('pr.tenant_id', $tenantId)
        ->whereIn('pr.status', ['submitted', 'in_review', 'returned'])
        ->when($projectId > 0, fn ($qq) => $qq->where('p.id', $projectId))
        ->when($procedureTypeId > 0, fn ($qq) => $qq->where('pt.id', $procedureTypeId))
        ->when($status !== '', fn ($qq) => $qq->where('pr.status', $status))
        ->when($q !== '', function ($qq) use ($q) {
            $qq->where(function ($sub) use ($q) {
                $sub->where('pr.folio', 'like', "%{$q}%")
                    ->orWhere('pr.title', 'like', "%{$q}%")
                    ->orWhere('pt.name', 'like', "%{$q}%")
                    ->orWhere('p.name', 'like', "%{$q}%")
                    ->orWhere('u.name', 'like', "%{$q}%")
                    ->orWhere('pr.current_stage_key', 'like', "%{$q}%");
            });
        });

    $rows = (clone $baseQuery)
        ->orderBy('p.name')
        ->orderByDesc('pr.updated_at')
        ->select([
            'pr.id',
            'pr.project_id',
            'pr.procedure_type_id',
            'pr.folio',
            'pr.title',
            'pr.status',
            'pr.current_stage_key',
            'pr.updated_at',
            'pt.name as procedure_type_name',
            'p.name as project_name',
            'p.code as project_code',
            'u.name as applicant_name',
        ])
        ->get()
        ->map(function ($row) {
            $counts = DB::table('procedure_requirements')
                ->where('procedure_id', $row->id)
                ->selectRaw('
                    COUNT(*) as total,
                    SUM(CASE WHEN status = "approved" THEN 1 ELSE 0 END) as approved_count,
                    SUM(CASE WHEN status IN ("observed","rejected") THEN 1 ELSE 0 END) as issue_count
                ')
                ->first();

            $row->required_total = (int) ($counts->total ?? 0);
            $row->approved_count = (int) ($counts->approved_count ?? 0);
            $row->issue_count = (int) ($counts->issue_count ?? 0);

            return $row;
        });

    $groupedProcedures = $rows->groupBy('project_id');

    $summary = [
        'total' => $rows->count(),
        'submitted' => $rows->where('status', 'submitted')->count(),
        'in_review' => $rows->where('status', 'in_review')->count(),
        'returned' => $rows->where('status', 'returned')->count(),
        'with_issues' => $rows->filter(fn ($row) => (int) $row->issue_count > 0)->count(),
        'projects' => $groupedProcedures->count(),
    ];

    return view('portal.validation.index', [
        'groupedProcedures' => $groupedProcedures,
        'projectsFilter' => $projectsFilter,
        'procedureTypesFilter' => $procedureTypesFilter,
        'summary' => $summary,
        'filters' => [
            'q' => $q,
            'project_id' => $projectId,
            'procedure_type_id' => $procedureTypeId,
            'status' => $status,
        ],
    ]);
}



public function show(int $procedure, ProcedureTimelineService $timelineService)
{
    $tenantId = $this->tenantId();

    $row = $this->loadProcedureForTenant($procedure, $tenantId);
    abort_if(!$row, 404, 'El trámite no existe o no pertenece al tenant actual.');

    $displayStageKey = $this->validationStageKey(
        (int) $row->procedure_type_id,
        (string) $row->current_stage_key
    );

    $row->display_stage_key = $displayStageKey;

    $allRequirements = DB::table('procedure_requirements as req')
        ->join('requirement_definitions as rd', 'rd.id', '=', 'req.requirement_definition_id')
        ->leftJoin('procedure_type_requirements as ptr', function ($join) use ($row) {
            $join->on('ptr.requirement_definition_id', '=', 'req.requirement_definition_id')
                 ->where('ptr.procedure_type_id', '=', $row->procedure_type_id);
        })
        ->where('req.procedure_id', $row->id)
        ->orderByRaw("CASE WHEN COALESCE(ptr.requested_from, 'applicant') = 'applicant' THEN 0 ELSE 1 END")
        ->orderBy('rd.name')
        ->select([
            'req.id',
            'req.status',
            'req.observation',
            'req.validated_by',
            'req.validated_at',
            'req.requirement_definition_id',

            'rd.code',
            'rd.name',
            'rd.description',
            'rd.reusable_level',

            DB::raw('COALESCE(ptr.is_required, 1) as is_required'),
            DB::raw("COALESCE(ptr.requested_from, 'applicant') as requested_from"),
            DB::raw("COALESCE(ptr.reusable_source, 'project') as reusable_source"),
            DB::raw('COALESCE(ptr.blocks_applicant_submission, 1) as blocks_applicant_submission'),
        ])
        ->get()
        ->map(function ($req) use ($tenantId) {
            $userId = (int) auth()->id();

            $req->linkedAttachment = DB::table('procedure_requirement_attachments as pra')
                ->join('attachments as a', 'a.id', '=', 'pra.attachment_id')
                ->leftJoin('users as u', 'u.id', '=', 'a.uploaded_by')
                ->where('pra.procedure_requirement_id', $req->id)
                ->orderByDesc('pra.id')
                ->select([
                    'a.id',
                    'a.id as attachment_id',
                    'a.file_name',
                    'a.created_at',
                    'a.uploaded_by',
                    'u.name as uploaded_by_name',
                ])
                ->first();

            $req->managerReusable = null;

            if (($req->requested_from ?? 'applicant') === 'manager') {
                $req->managerReusable = DB::table('user_reusable_documents as urd')
                    ->join('attachments as a', 'a.id', '=', 'urd.attachment_id')
                    ->where('urd.tenant_id', $tenantId)
                    ->where('urd.user_id', $userId)
                    ->where('urd.document_key', $req->code)
                    ->where('urd.status', 'active')
                    ->where('a.tenant_id', $tenantId)
                    ->where('a.scope_type', 'user_reusable')
                    ->where('a.owner_user_id', $userId)
                    ->orderByDesc('urd.updated_at')
                    ->orderByDesc('urd.id')
                    ->select([
                        'urd.id as reusable_id',
                        'urd.attachment_id',
                        'urd.document_key',
                        'urd.label',
                        'a.file_name',
                        'a.created_at',
                    ])
                    ->first();
            }

            return $req;
        });

    $requirements = $allRequirements
        ->filter(fn ($r) => ($r->requested_from ?? 'applicant') === 'applicant')
        ->values();

    $managerRequirements = $allRequirements
        ->filter(fn ($r) => ($r->requested_from ?? 'applicant') === 'manager')
        ->values();

    $stages = DB::table('procedure_type_stages')
        ->where('procedure_type_id', $row->procedure_type_id)
        ->orderBy('sort_order')
        ->orderBy('id')
        ->select([
            'id',
            'stage_key',
            'name',
            'sort_order',
            'is_initial',
            'is_final',
        ])
        ->get();

    $currentFound = false;
    foreach ($stages as $stage) {
        $stage->state = 'pending';

        if ($stage->stage_key === $row->display_stage_key) {
            $stage->state = 'current';
            $currentFound = true;
            continue;
        }

        if (!$currentFound) {
            $stage->state = 'completed';
        }
    }

    $history = DB::table('procedure_histories')
        ->where('procedure_id', $row->id)
        ->orderByDesc('occurred_at')
        ->orderByDesc('id')
        ->get();

  $timelinePayload = $timelineService->forProcedure(
    tenantId: $tenantId,
    procedureId: (int) $row->id,
    mode: 'compact',
    limit: 12
);

$timeline = collect($timelinePayload['items'] ?? [])
    ->map(fn ($item) => is_array($item) ? (object) $item : $item)
    ->values();

    return view('portal.validation.show', [
        'procedure' => $row,
        'requirements' => $requirements,
        'managerRequirements' => $managerRequirements,
        'stages' => $stages,
        'history' => $history,
        'timeline' => $timeline,
    ]);
}

public function uploadManagerReusable(Request $request, int $procedureRequirementId, ProcedureHistoryService $history)
{
    $tenantId = $this->tenantId();
    $userId = (int) auth()->id();
    $actor = $request->user();

    $request->validate([
        'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        'focus_requirement' => ['nullable', 'integer'],
        'collapse_requirement' => ['nullable', 'integer'],
    ]);

    $pr = DB::table('procedure_requirements as req')
        ->join('procedures as pr', 'pr.id', '=', 'req.procedure_id')
        ->join('requirement_definitions as rd', 'rd.id', '=', 'req.requirement_definition_id')
        ->leftJoin('procedure_type_requirements as ptr', function ($join) {
            $join->on('ptr.requirement_definition_id', '=', 'req.requirement_definition_id')
                ->on('ptr.procedure_type_id', '=', 'pr.procedure_type_id');
        })
        ->where('req.id', $procedureRequirementId)
        ->where('pr.tenant_id', $tenantId)
        ->whereRaw("COALESCE(ptr.requested_from, 'applicant') = 'manager'")
        ->select([
            'req.id',
            'req.procedure_id',
            'req.requirement_definition_id',
            'rd.code',
            'rd.name',
            'pr.project_id',
            'pr.current_stage_key',
            'pr.status as procedure_status',
        ])
        ->first();

    abort_if(!$pr, 404, 'El requisito del gestor no existe o no pertenece al tenant actual.');

    $file = $request->file('file');

    DB::transaction(function () use ($tenantId, $userId, $pr, $file, $history, $actor) {
        $stored = $this->attachments->storeReusableFile(
            tenantId: $tenantId,
            projectId: isset($pr->project_id) ? (int) $pr->project_id : null,
            procedureId: isset($pr->procedure_id) ? (int) $pr->procedure_id : null,
            requirementDefinitionId: isset($pr->requirement_definition_id) ? (int) $pr->requirement_definition_id : null,
            uploadedBy: $userId,
            ownerUserId: $userId,
            file: $file,
            documentKey: (string) $pr->code,
            scopeFolder: 'manager-reusable',
            documentType: 'manager_reusable',
            scopeType: 'user_reusable',
        );

        $existingReusable = DB::table('user_reusable_documents')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('document_key', $pr->code)
            ->first();

        $reusablePayload = [
            'tenant_id'     => $tenantId,
            'user_id'       => $userId,
            'attachment_id' => $stored->id,
            'document_key'  => $pr->code,
            'label'         => $pr->name,
            'status'        => 'active',
            'updated_at'    => now(),
        ];

        if ($existingReusable) {
            DB::table('user_reusable_documents')
                ->where('id', $existingReusable->id)
                ->update($reusablePayload);
        } else {
            $reusablePayload['created_at'] = now();
            DB::table('user_reusable_documents')->insert($reusablePayload);
        }

        $this->attachments->linkAttachmentToRequirement(
            procedureRequirementId: (int) $pr->id,
            attachmentId: $stored->id,
            linkedBy: $userId,
            replaceExisting: true,
            notes: 'Documento del gestor cargado como reusable y adjuntado al trámite.',
        );

        DB::table('procedure_requirements')
            ->where('id', $pr->id)
            ->update([
                'status'       => 'approved',
                'observation'  => null,
                'validated_by' => $userId,
                'validated_at' => now(),
                'updated_at'   => now(),
            ]);

        $history->record(
            procedureId: (int) $pr->procedure_id,
            event: 'manager_reusable_uploaded',
            data: [
                'title' => 'Documento del gestor cargado',
                'notes' => 'El gestor cargó un documento reusable, lo adjuntó al requisito y quedó aprobado.',
                'from_stage_key' => $pr->current_stage_key,
                'to_stage_key' => $pr->current_stage_key,
                'status_from' => $pr->procedure_status,
                'status_to' => $pr->procedure_status,
                'procedure_requirement_id' => (int) $pr->id,
                'requirement_definition_id' => (int) $pr->requirement_definition_id,
                'attachment_id' => $stored->id,
                'actor_role' => 'manager',
                'meta' => [
                    'requirement_name' => $pr->name,
                    'document_key' => $pr->code,
                    'file_name' => $stored->fileName,
                    'original_name' => $stored->originalName ?: $stored->fileName,
                    'source' => 'manager_reusable_upload',
                ],
            ],
            actor: $actor
        );
    });

    return back()->with('ok', 'Documento del gestor cargado, guardado como reusable y adjuntado al trámite.');
}

public function attachManagerReusable(Request $request, int $procedureRequirementId, ProcedureHistoryService $history)
{
    $tenantId = $this->tenantId();
    $userId = (int) auth()->id();
    $actor = $request->user();

    $pr = DB::table('procedure_requirements as req')
        ->join('procedures as pr', 'pr.id', '=', 'req.procedure_id')
        ->join('requirement_definitions as rd', 'rd.id', '=', 'req.requirement_definition_id')
        ->leftJoin('procedure_type_requirements as ptr', function ($join) {
            $join->on('ptr.requirement_definition_id', '=', 'req.requirement_definition_id')
                ->on('ptr.procedure_type_id', '=', 'pr.procedure_type_id');
        })
        ->where('req.id', $procedureRequirementId)
        ->where('pr.tenant_id', $tenantId)
        ->whereRaw("COALESCE(ptr.requested_from, 'applicant') = 'manager'")
        ->select([
            'req.id',
            'req.procedure_id',
            'req.requirement_definition_id',
            'rd.code',
            'rd.name',
            'pr.current_stage_key',
            'pr.status as procedure_status',
        ])
        ->first();

    abort_if(!$pr, 404, 'El requisito del gestor no existe o no pertenece al tenant actual.');

    $reusable = DB::table('user_reusable_documents as urd')
        ->join('attachments as a', 'a.id', '=', 'urd.attachment_id')
        ->where('urd.tenant_id', $tenantId)
        ->where('urd.user_id', $userId)
        ->where('urd.document_key', $pr->code)
        ->where('urd.status', 'active')
        ->where('a.scope_type', 'user_reusable')
        ->where('a.owner_user_id', $userId)
        ->select([
            'urd.id',
            'urd.attachment_id',
            'a.file_name',
        ])
        ->first();

    abort_if(!$reusable, 422, 'Primero debes cargar este documento en Mis documentos reutilizables.');

    DB::transaction(function () use ($pr, $reusable, $userId, $history, $actor) {
        $this->attachments->linkAttachmentToRequirement(
            procedureRequirementId: (int) $pr->id,
            attachmentId: (int) $reusable->attachment_id,
            linkedBy: $userId,
            replaceExisting: true,
            notes: 'Documento reusable del gestor adjuntado al trámite.',
        );

        DB::table('procedure_requirements')
            ->where('id', $pr->id)
            ->update([
                'status'       => 'approved',
                'observation'  => null,
                'validated_by' => $userId,
                'validated_at' => now(),
                'updated_at'   => now(),
            ]);

        $history->record(
            procedureId: (int) $pr->procedure_id,
            event: 'manager_reusable_attached',
            data: [
                'title' => 'Documento reusable del gestor aplicado',
                'notes' => 'El gestor adjuntó un documento reusable existente al requisito y quedó aprobado.',
                'from_stage_key' => $pr->current_stage_key,
                'to_stage_key' => $pr->current_stage_key,
                'status_from' => $pr->procedure_status,
                'status_to' => $pr->procedure_status,
                'procedure_requirement_id' => (int) $pr->id,
                'requirement_definition_id' => (int) $pr->requirement_definition_id,
                'attachment_id' => (int) $reusable->attachment_id,
                'actor_role' => 'manager',
                'meta' => [
                    'requirement_name' => $pr->name,
                    'document_key' => $pr->code,
                    'file_name' => $reusable->file_name,
                    'user_reusable_document_id' => (int) $reusable->id,
                    'source' => 'manager_reusable_attach',
                ],
            ],
            actor: $actor
        );
    });

    return back()->with('ok', 'Documento reusable del gestor adjuntado correctamente.');
}

 public function observeRequirement(Request $request, int $requirement, ProcedureHistoryService $history)
{
    $tenantId = $this->tenantId();
    $userId   = (int) auth()->id();
    $actor    = $request->user();

    $data = $request->validate([
        'observation' => ['required', 'string', 'max:3000'],
    ], [], [
        'observation' => 'observación',
    ]);

    $req = DB::table('procedure_requirements as req')
        ->join('procedures as pr', 'pr.id', '=', 'req.procedure_id')
        ->join('projects as p', 'p.id', '=', 'pr.project_id')
        ->join('requirement_definitions as rd', 'rd.id', '=', 'req.requirement_definition_id')
        ->where('req.id', $requirement)
        ->where('pr.tenant_id', $tenantId)
        ->select([
            'req.id as requirement_id',
            'req.status as previous_status',
            'req.requirement_definition_id',
            'pr.id as procedure_id',
            'pr.procedure_type_id',
            'pr.status as procedure_status',
            'pr.current_stage_key',
            'p.id as project_id',
            'rd.name as requirement_name',
        ])
        ->first();

    abort_if(!$req, 404, 'El requisito no existe o no pertenece al tenant actual.');
    abort_if(!in_array($req->procedure_status, ['submitted', 'in_review', 'returned'], true), 403, 'El trámite no está en una etapa válida para validación.');

    $validationStageKey = $this->validationStageKey((int) $req->procedure_type_id, (string) $req->current_stage_key);

    DB::transaction(function () use ($req, $data, $userId, $validationStageKey, $history, $actor) {
        DB::table('procedure_requirements')
            ->where('id', $req->requirement_id)
            ->update([
                'status' => 'observed',
                'observation' => trim($data['observation']),
                'validated_by' => $userId,
                'validated_at' => now(),
                'updated_at' => now(),
            ]);

        DB::table('procedures')
            ->where('id', $req->procedure_id)
            ->update([
                'status' => 'returned',
                'current_stage_key' => $validationStageKey,
                'updated_at' => now(),
            ]);

        $history->record(
            procedureId: (int) $req->procedure_id,
            event: 'requirement_observed',
            data: [
                'title' => 'Requisito observado',
                'notes' => trim($data['observation']),
                'from_stage_key' => $validationStageKey,
                'to_stage_key' => $validationStageKey,
                'status_from' => $req->procedure_status,
                'status_to' => 'returned',
                'procedure_requirement_id' => $req->requirement_id,
                'requirement_definition_id' => $req->requirement_definition_id,
                'actor_role' => 'manager',
                'meta' => [
                    'requirement_name' => $req->requirement_name,
                ],
            ],
            actor: $actor
        );
    });

    return redirect()
        ->route('portal.validation.show', ['procedure' => $req->procedure_id])
        ->with('ok', 'Requisito observado correctamente.')
        ->with('focus_requirement', $req->requirement_id)
        ->with('collapse_requirement', $req->requirement_id);
}

public function approveRequirement(Request $request, int $requirement, ProcedureHistoryService $history)
{
    $tenantId = $this->tenantId();
    $userId   = (int) auth()->id();
    $actor    = $request->user();

    $req = DB::table('procedure_requirements as req')
        ->join('procedures as pr', 'pr.id', '=', 'req.procedure_id')
        ->join('projects as p', 'p.id', '=', 'pr.project_id')
        ->join('requirement_definitions as rd', 'rd.id', '=', 'req.requirement_definition_id')
        ->where('req.id', $requirement)
        ->where('pr.tenant_id', $tenantId)
        ->select([
            'req.id as requirement_id',
            'req.status as previous_status',
            'req.requirement_definition_id',
            'pr.id as procedure_id',
            'pr.procedure_type_id',
            'pr.status as procedure_status',
            'pr.current_stage_key',
            'p.id as project_id',
            'rd.name as requirement_name',
        ])
        ->first();

    abort_if(!$req, 404, 'El requisito no existe o no pertenece al tenant actual.');
    abort_if(!in_array($req->procedure_status, ['submitted', 'in_review', 'returned'], true), 403, 'El trámite no está en una etapa válida para validación.');

    $hasDirectAttachment = DB::table('procedure_requirement_attachments')
        ->where('procedure_requirement_id', $req->requirement_id)
        ->exists();

    $hasReusable = DB::table('project_reusable_documents')
        ->where('tenant_id', $tenantId)
        ->where('project_id', $req->project_id)
        ->where('requirement_definition_id', $req->requirement_definition_id)
        ->where('status', 'active')
        ->exists();

    abort_if(!($hasDirectAttachment || $hasReusable), 422, 'No puedes aprobar un requisito sin archivo.');

    $validationStageKey = $this->validationStageKey((int) $req->procedure_type_id, (string) $req->current_stage_key);

    DB::transaction(function () use ($req, $userId, $validationStageKey, $history, $actor) {
        DB::table('procedure_requirements')
            ->where('id', $req->requirement_id)
            ->update([
                'status' => 'approved',
                'observation' => null,
                'validated_by' => $userId,
                'validated_at' => now(),
                'updated_at' => now(),
            ]);

        DB::table('procedures')
            ->where('id', $req->procedure_id)
            ->update([
                'current_stage_key' => $validationStageKey,
                'updated_at' => now(),
            ]);

        $history->record(
            procedureId: (int) $req->procedure_id,
            event: 'requirement_approved',
            data: [
                'title' => 'Documento aprobado',
                'notes' => 'El requisito fue validado correctamente por el gestor.',
                'from_stage_key' => $validationStageKey,
                'to_stage_key' => $validationStageKey,
                'status_from' => $req->procedure_status,
                'status_to' => $req->procedure_status,
                'procedure_requirement_id' => $req->requirement_id,
                'requirement_definition_id' => $req->requirement_definition_id,
                'actor_role' => 'manager',
                'meta' => [
                    'requirement_name' => $req->requirement_name,
                ],
            ],
            actor: $actor
        );
    });

    return redirect()
        ->route('portal.validation.show', ['procedure' => $req->procedure_id])
        ->with('ok', 'Documento aprobado correctamente.')
        ->with('focus_requirement', $req->requirement_id)
        ->with('collapse_requirement', $req->requirement_id);
}

public function rejectRequirement(Request $request, int $requirement, ProcedureHistoryService $history)
{
    $tenantId = $this->tenantId();
    $userId   = (int) auth()->id();
    $actor    = $request->user();

    $data = $request->validate([
        'observation' => ['required', 'string', 'max:3000'],
    ], [], [
        'observation' => 'motivo de rechazo',
    ]);

    $req = DB::table('procedure_requirements as req')
        ->join('procedures as pr', 'pr.id', '=', 'req.procedure_id')
        ->join('projects as p', 'p.id', '=', 'pr.project_id')
        ->join('requirement_definitions as rd', 'rd.id', '=', 'req.requirement_definition_id')
        ->where('req.id', $requirement)
        ->where('pr.tenant_id', $tenantId)
        ->select([
            'req.id as requirement_id',
            'req.status as previous_status',
            'req.requirement_definition_id',
            'pr.id as procedure_id',
            'pr.procedure_type_id',
            'pr.status as procedure_status',
            'pr.current_stage_key',
            'p.id as project_id',
            'rd.name as requirement_name',
        ])
        ->first();

    abort_if(!$req, 404, 'El requisito no existe o no pertenece al tenant actual.');
    abort_if(!in_array($req->procedure_status, ['submitted', 'in_review', 'returned'], true), 403, 'El trámite no está en una etapa válida para validación.');

    $validationStageKey = $this->validationStageKey((int) $req->procedure_type_id, (string) $req->current_stage_key);

    DB::transaction(function () use ($req, $data, $userId, $validationStageKey, $history, $actor) {
        DB::table('procedure_requirements')
            ->where('id', $req->requirement_id)
            ->update([
                'status' => 'rejected',
                'observation' => trim($data['observation']),
                'validated_by' => $userId,
                'validated_at' => now(),
                'updated_at' => now(),
            ]);

        DB::table('procedures')
            ->where('id', $req->procedure_id)
            ->update([
                'status' => 'returned',
                'current_stage_key' => $validationStageKey,
                'updated_at' => now(),
            ]);

        $history->record(
            procedureId: (int) $req->procedure_id,
            event: 'requirement_rejected',
            data: [
                'title' => 'Requisito rechazado',
                'notes' => trim($data['observation']),
                'from_stage_key' => $validationStageKey,
                'to_stage_key' => $validationStageKey,
                'status_from' => $req->procedure_status,
                'status_to' => 'returned',
                'procedure_requirement_id' => $req->requirement_id,
                'requirement_definition_id' => $req->requirement_definition_id,
                'actor_role' => 'manager',
                'meta' => [
                    'requirement_name' => $req->requirement_name,
                ],
            ],
            actor: $actor
        );
    });

    return redirect()
        ->route('portal.validation.show', ['procedure' => $req->procedure_id])
        ->with('ok', 'Requisito rechazado correctamente.')
        ->with('focus_requirement', $req->requirement_id)
        ->with('collapse_requirement', $req->requirement_id);
}

public function returnProcedure(Request $request, int $procedure, ProcedureHistoryService $history)
{
    $tenantId = $this->tenantId();
    $actor = $request->user();

    $row = $this->loadProcedureForTenant($procedure, $tenantId);
    abort_if(!$row, 404, 'El trámite no existe o no pertenece al tenant actual.');
    abort_if(!in_array($row->status, ['submitted', 'in_review', 'returned'], true), 403, 'Este trámite no puede devolverse en su estado actual.');

    $issueCount = DB::table('procedure_requirements')
        ->where('procedure_id', $row->id)
        ->whereIn('status', ['observed', 'rejected'])
        ->count();

    if ($issueCount <= 0) {
        return back()->with('warning', 'No puedes devolver el trámite si no existe al menos un requisito observado o rechazado.');
    }

    DB::transaction(function () use ($row, $history, $actor) {
        DB::table('procedures')
            ->where('id', $row->id)
            ->update([
                'status' => 'returned',
                'updated_at' => now(),
            ]);

        $history->record(
            procedureId: (int) $row->id,
            event: 'returned_to_applicant',
            data: [
                'title' => 'Trámite devuelto al solicitante',
                'notes' => 'Se devolvió el trámite para corrección de requisitos observados o rechazados.',
                'from_stage_key' => $row->current_stage_key,
                'to_stage_key' => $row->current_stage_key,
                'status_from' => $row->status,
                'status_to' => 'returned',
                'actor_role' => 'manager',
            ],
            actor: $actor
        );
    });

    return back()->with('ok', 'Trámite devuelto correctamente al solicitante.');
}

public function approveValidation(Request $request, int $procedure, ProcedureHistoryService $history)
{
    $tenantId = $this->tenantId();
    $actor = $request->user();

    $row = $this->loadProcedureForTenant($procedure, $tenantId);
    abort_if(!$row, 404, 'El trámite no existe o no pertenece al tenant actual.');
    abort_if(!in_array($row->status, ['submitted', 'in_review', 'returned'], true), 403, 'Este trámite no puede iniciarse en su estado actual.');

    $requirements = DB::table('procedure_requirements as req')
        ->where('req.procedure_id', $row->id)
        ->select([
            'req.id',
            'req.status',
            'req.requirement_definition_id',
        ])
        ->get();

    if ($requirements->count() === 0) {
        return back()->with('warning', 'El trámite no tiene requisitos configurados.');
    }

    foreach ($requirements as $req) {
        $hasDirectAttachment = DB::table('procedure_requirement_attachments')
            ->where('procedure_requirement_id', $req->id)
            ->exists();

        $hasReusable = DB::table('project_reusable_documents')
            ->where('tenant_id', $tenantId)
            ->where('project_id', $row->project_id)
            ->where('requirement_definition_id', $req->requirement_definition_id)
            ->where('status', 'active')
            ->exists();

        if (!($hasDirectAttachment || $hasReusable) || $req->status !== 'approved') {
            return back()->with('warning', 'Para iniciar el trámite, todos los documentos deben estar cargados y aprobados individualmente.');
        }
    }

    $fromStageKey = $this->validationStageKey((int) $row->procedure_type_id, (string) $row->current_stage_key);
    $nextStage = $this->resolveNextStage((int) $row->procedure_type_id, $fromStageKey);

    DB::transaction(function () use ($row, $fromStageKey, $nextStage, $history, $actor) {
        if ($nextStage) {
            DB::table('procedures')
                ->where('id', $row->id)
                ->update([
                    'status' => 'in_review',
                    'current_stage_key' => $nextStage->stage_key,
                    'updated_at' => now(),
                ]);

            $history->recordMany([
                [
                    'procedure_id' => (int) $row->id,
                    'event' => 'validation_approved',
                    'title' => 'Validación documental concluida',
                    'notes' => 'Todos los documentos fueron aprobados. El trámite avanzó a la siguiente fase.',
                    'from_stage_key' => $fromStageKey,
                    'to_stage_key' => $nextStage->stage_key,
                    'status_from' => $row->status,
                    'status_to' => 'in_review',
                    'actor_role' => 'manager',
                ],
                [
                    'procedure_id' => (int) $row->id,
                    'event' => 'stage_changed',
                    'title' => 'Cambio de etapa',
                    'notes' => 'El trámite avanzó a la siguiente fase después de la validación documental.',
                    'from_stage_key' => $fromStageKey,
                    'to_stage_key' => $nextStage->stage_key,
                    'status_from' => $row->status,
                    'status_to' => 'in_review',
                    'actor_role' => 'manager',
                    'meta' => [
                        'next_stage_name' => $nextStage->name ?? null,
                    ],
                ],
            ], $actor);
        } else {
            DB::table('procedures')
                ->where('id', $row->id)
                ->update([
                    'status' => 'approved',
                    'current_stage_key' => $fromStageKey,
                    'updated_at' => now(),
                ]);

            $history->record(
                procedureId: (int) $row->id,
                event: 'validation_approved',
                data: [
                    'title' => 'Validación documental concluida',
                    'notes' => 'Todos los documentos fueron aprobados y no existe una fase posterior configurada.',
                    'from_stage_key' => $fromStageKey,
                    'to_stage_key' => $fromStageKey,
                    'status_from' => $row->status,
                    'status_to' => 'approved',
                    'actor_role' => 'manager',
                ],
                actor: $actor
            );
        }
    });

    if (!$nextStage) {
        return redirect()
            ->route('portal.validation.index')
            ->with('ok', 'El trámite fue aprobado y no hay fase posterior.');
    }

    return match ($nextStage->stage_key) {
        'biologist_review' => redirect()
            ->route('portal.biologist.show', ['procedure' => $row->id])
            ->with('ok', 'El trámite avanzó a revisión biológica.'),
        'filing_and_payment' => redirect()
            ->route('portal.filing.show', ['procedure' => $row->id])
            ->with('ok', 'El trámite avanzó a presentación / pago / acuse.'),
        default => redirect()
            ->route('portal.procedures.show', ['procedure' => $row->id])
            ->with('ok', 'El trámite avanzó a la siguiente fase.'),
    };
}
    


    
   

   
    protected function logProcedureHistory(int $procedureId, string $event, array $data = []): void
    {
        $tenantId = $this->tenantId();
        $user = auth()->user();

        $procedure = DB::table('procedures')
            ->where('id', $procedureId)
            ->select('id', 'project_id', 'tenant_id')
            ->first();

        if (!$procedure) {
            return;
        }

        DB::table('procedure_histories')->insert([
            'tenant_id' => $procedure->tenant_id ?: $tenantId,
            'project_id' => $procedure->project_id,
            'procedure_id' => $procedure->id,

            'event' => $event,
            'title' => $data['title'] ?? null,
            'notes' => $data['notes'] ?? null,

            'from_stage_key' => $data['from_stage_key'] ?? null,
            'to_stage_key' => $data['to_stage_key'] ?? null,

            'status_from' => $data['status_from'] ?? null,
            'status_to' => $data['status_to'] ?? null,

            'procedure_requirement_id' => $data['procedure_requirement_id'] ?? null,
            'requirement_definition_id' => $data['requirement_definition_id'] ?? null,
            'attachment_id' => $data['attachment_id'] ?? null,

            'actor_user_id' => $user?->id,
            'actor_name' => $user?->name,
            'actor_role' => $data['actor_role'] ?? 'manager',

            'meta' => !empty($data['meta']) ? json_encode($data['meta'], JSON_UNESCAPED_UNICODE) : null,
            'occurred_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }


public function viewAttachment(int $attachment)
{
    $tenantId = $this->tenantId();

    $file = DB::table('attachments')
        ->where('id', $attachment)
        ->where('tenant_id', $tenantId)
        ->select(['id', 'tenant_id', 'file_name', 'file_path', 'mime_type'])
        ->first();

    abort_unless($file, 404, 'Attachment no encontrado o no pertenece al tenant.');

    $absolutePath = $this->absoluteAttachmentPath($file->file_path);

  

    abort_unless(is_file($absolutePath), 404, 'El archivo no existe en disco.');

    return response()->file($absolutePath, [
        'Content-Type' => $file->mime_type ?: 'application/pdf',
        'Content-Disposition' => 'inline; filename="' . ($file->file_name ?: basename($absolutePath)) . '"',
    ]);
}

public function downloadAttachment(int $attachment)
{
    $tenantId = $this->tenantId();

    $file = DB::table('attachments')
        ->where('id', $attachment)
        ->where('tenant_id', $tenantId)
        ->select(['id', 'tenant_id', 'file_name', 'file_path', 'mime_type'])
        ->first();

    abort_unless($file, 404, 'Attachment no encontrado o no pertenece al tenant.');

    $absolutePath = $this->absoluteAttachmentPath($file->file_path);

    abort_unless(is_file($absolutePath), 404, 'El archivo no existe en disco.');

    return response()->download(
        $absolutePath,
        $file->file_name ?: basename($absolutePath),
        ['Content-Type' => $file->mime_type ?: 'application/pdf']
    );
}

private function resolveAttachmentPath(object $file): ?string
{
    foreach ([
        'file_path',
        'path',
        'storage_path',
        'stored_path',
        'relative_path',
        'filepath',
        'filename',
    ] as $col) {
        if (isset($file->{$col}) && filled($file->{$col})) {
            return (string) $file->{$col};
        }
    }

    return null;
}

private function resolveAttachmentMime(object $file): string
{
    foreach (['mime_type', 'mime', 'content_type'] as $col) {
        if (isset($file->{$col}) && filled($file->{$col})) {
            return (string) $file->{$col};
        }
    }

    return 'application/pdf';
}

private function absoluteAttachmentPath(string $filePath): string
{
    $filePath = str_replace('\\', '/', trim($filePath));
    $filePath = ltrim($filePath, '/');

    // Si ya viene "private/...", no volver a agregarlo
    $filePath = preg_replace('#^(private/)+#', 'private/', $filePath);

    return storage_path('app/' . $filePath);
}

private function findStageByKey(int $procedureTypeId, string $stageKey): ?object
{
    return DB::table('procedure_type_stages')
        ->where('procedure_type_id', $procedureTypeId)
        ->where('stage_key', $stageKey)
        ->select([
            'id',
            'stage_key',
            'name',
            'sort_order',
            'is_initial',
            'is_final',
        ])
        ->first();
}



protected function loadProcedureForTenant(int $procedureId, int $tenantId): ?object
{
    return DB::table('procedures as pr')
        ->join('projects as p', 'p.id', '=', 'pr.project_id')
        ->join('procedure_types as pt', 'pt.id', '=', 'pr.procedure_type_id')
        ->leftJoin('users as u', 'u.id', '=', 'p.requested_by')
        ->where('pr.id', $procedureId)
        ->where('pr.tenant_id', $tenantId)
        ->where('p.tenant_id', $tenantId)
        ->select([
            'pr.id',
            'pr.project_id',
            'pr.procedure_type_id',
            'pr.folio',
            'pr.title',
            'pr.status',
            'pr.current_stage_key',
            'pr.created_at',
            'pr.updated_at',

            'p.name as project_name',
            'p.code as project_code',
            'p.requested_by',
            'u.name as applicant_name',

            'pt.name as procedure_type_name',
        ])
        ->first() ?: null;
}

protected function validationStageKey(int $procedureTypeId, string $currentStageKey): string
{
    $tenantId = $this->tenantId();

    $stages = DB::table('procedure_type_stages as s')
        ->join('procedure_types as pt', 'pt.id', '=', 's.procedure_type_id')
        ->where('pt.tenant_id', $tenantId)
        ->where('s.procedure_type_id', $procedureTypeId)
        ->orderBy('s.sort_order')
        ->orderBy('s.id')
        ->select([
            's.stage_key',
            's.name',
            's.sort_order',
            's.is_initial',
            's.is_final',
        ])
        ->get();

    if ($stages->isEmpty()) {
        return $currentStageKey;
    }

    $preferredKeys = [
        'manager_validation',
        'document_validation',
        'validation',
    ];

    foreach ($preferredKeys as $key) {
        if ($stages->firstWhere('stage_key', $key)) {
            return $key;
        }
    }

    return $currentStageKey ?: (string) ($stages->first()->stage_key ?? 'request_submission');
}

protected function resolveNextStage(int $procedureTypeId, string $currentStageKey): ?object
{
    $tenantId = $this->tenantId();

    $stages = DB::table('procedure_type_stages as s')
        ->join('procedure_types as pt', 'pt.id', '=', 's.procedure_type_id')
        ->where('pt.tenant_id', $tenantId)
        ->where('s.procedure_type_id', $procedureTypeId)
        ->orderBy('s.sort_order')
        ->orderBy('s.id')
        ->select([
            's.id',
            's.stage_key',
            's.name',
            's.sort_order',
            's.is_initial',
            's.is_final',
        ])
        ->get()
        ->values();

    if ($stages->isEmpty()) {
        return null;
    }

    $currentIndex = $stages->search(fn ($stage) => $stage->stage_key === $currentStageKey);

    if ($currentIndex === false) {
        return $stages->first();
    }

    return $stages->get($currentIndex + 1);
}

}