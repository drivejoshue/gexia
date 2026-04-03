<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\History\ProcedureHistoryService;
use App\Services\Timeline\ProcedureTimelineService;
use App\Services\Attachments\ProcedureDocumentIndexService;
use App\Services\Procedures\ProcedureRecordService;
use App\Services\Procedures\ProcedureRecordExportService;



class ProjectIntakeController extends Controller
{   

    protected function tenantId(): int
{
    $tenantId = (int) (
        session('current_tenant_id')
        ?: session('tenant_id')
        ?: (auth()->user()->tenant_id ?? 0)
    );

    abort_if($tenantId <= 0, 500, 'No se resolvió el tenant actual.');

    return $tenantId;
}


 

public function index()
{
    $tenantId = $this->tenantId();

    $projectTypes = $this->loadApplicantProjectTypes($tenantId);

    $groups = [
        'construction'   => $projectTypes->where('category', 'construction')->values(),
        'remodelation'   => $projectTypes->where('category', 'remodelation')->values(),
        'regularization' => $projectTypes->where('category', 'regularization')->values(),
        'operation'      => $projectTypes->where('category', 'operation')->values(),
    ];

    return view('applicant.procedures.index', compact('groups'));
}

public function projectsIndex()
{
    $tenantId = $this->tenantId();
    $userId   = (int) auth()->id();

    $projects = DB::table('projects as p')
        ->leftJoin('project_types as pt', 'pt.id', '=', 'p.project_type_id')
        ->where('p.tenant_id', $tenantId)
        ->where('p.requested_by', $userId)
        ->orderByDesc('p.id')
        ->select([
            'p.id',
            'p.code',
            'p.name',
            'p.description',
            'p.status',
            'p.created_at',
            'pt.name as project_type_name',
            'pt.category as project_type_category',
        ])
        ->get()
        ->map(function ($project) {
            $totals = DB::table('procedures')
                ->where('project_id', $project->id)
                ->selectRaw('
                    COUNT(*) as total,
                    SUM(CASE WHEN status = "draft" THEN 1 ELSE 0 END) as draft,
                    SUM(CASE WHEN status = "returned" THEN 1 ELSE 0 END) as returned_count,
                    SUM(CASE WHEN status = "submitted" THEN 1 ELSE 0 END) as submitted,
                    SUM(CASE WHEN status = "in_review" THEN 1 ELSE 0 END) as in_review,
                    SUM(CASE WHEN status = "approved" THEN 1 ELSE 0 END) as approved,
                    SUM(CASE WHEN status = "rejected" THEN 1 ELSE 0 END) as rejected,
                    SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN status = "closed" THEN 1 ELSE 0 END) as closed
                ')
                ->first();

            $project->procedure_total      = (int) ($totals->total ?? 0);
            $project->procedure_draft      = (int) ($totals->draft ?? 0);
            $project->procedure_returned   = (int) ($totals->returned_count ?? 0);
            $project->procedure_submitted  = (int) ($totals->submitted ?? 0);
            $project->procedure_in_review  = (int) ($totals->in_review ?? 0);
            $project->procedure_approved   = (int) ($totals->approved ?? 0);
            $project->procedure_rejected   = (int) ($totals->rejected ?? 0);
            $project->procedure_completed  = (int) ($totals->completed ?? 0);
            $project->procedure_closed     = (int) ($totals->closed ?? 0);

            $pendingRequirements = DB::table('procedure_requirements as req')
                ->join('procedures as pr', 'pr.id', '=', 'req.procedure_id')
                ->where('pr.project_id', $project->id)
                ->whereIn('req.status', ['pending', 'observed', 'rejected'])
                ->count();

            $project->pending_requirements = (int) $pendingRequirements;

            return $project;
        });

    return view('applicant.projects.index', compact('projects'));
}

public function create(Request $request)
{
    $tenantId = $this->tenantId();
    $selectedProjectTypeId = (int) $request->integer('project_type_id');

    $projectTypes = $this->loadApplicantProjectTypes($tenantId);

    $selectedProjectType = $selectedProjectTypeId > 0
        ? $projectTypes->firstWhere('id', $selectedProjectTypeId)
        : null;

    if ($selectedProjectType && $this->isOperationCategory($selectedProjectType->category ?? null)) {
        return redirect()->route('applicant.projects.link-operation.create', [
            'project_type_id' => (int) $selectedProjectType->id,
        ]);
    }

    $manualProcedureTypes = DB::table('procedure_types')
        ->where('tenant_id', $tenantId)
        ->where('is_active', 1)
        ->orderBy('name')
        ->select('id', 'code', 'name', 'asset_type')
        ->get();

    return view('applicant.projects.create', [
        'projectTypes'          => $projectTypes,
        'manualProcedureTypes'  => $manualProcedureTypes,
        'selectedProjectTypeId' => $selectedProjectTypeId,
        'selectedProjectType'   => $selectedProjectType,
    ]);
}

public function store(Request $request, ProcedureHistoryService $history)
{
    $tenantId = $this->tenantId();
    $userId   = (int) auth()->id();
    $orgId    = session('current_org_id') ? (int) session('current_org_id') : null;
    $actor    = $request->user();

    $data = $request->validate([
        'project_type_id'             => ['required', 'integer'],
        'internal_reference'          => ['nullable', 'string', 'max:60'],
        'name'                        => ['required', 'string', 'max:180'],
        'description'                 => ['nullable', 'string'],
        'manual_procedure_type_ids'   => ['nullable', 'array'],
        'manual_procedure_type_ids.*' => ['integer'],
    ], [], [
        'project_type_id'    => 'tipo de proyecto',
        'internal_reference' => 'clave interna',
        'name'               => 'nombre del proyecto',
    ]);

    $projectType = $this->resolveProjectType($tenantId, (int) $data['project_type_id']);

    if ($this->isOperationCategory($projectType->category ?? null)) {
        return redirect()
            ->route('applicant.projects.link-operation.create', [
                'project_type_id' => (int) $projectType->id,
            ])
            ->with('warning', 'Este tipo corresponde a operación y debe ligarse a un proyecto existente.');
    }

    $mappedProcedureTypeIds = $this->getMappedProcedureTypeIds($tenantId, (int) $projectType->id);

    $manualProcedureTypeIds = collect($data['manual_procedure_type_ids'] ?? [])
        ->map(fn ($v) => (int) $v)
        ->unique()
        ->values()
        ->all();

    $procedureTypeIds = count($mappedProcedureTypeIds) > 0
        ? $mappedProcedureTypeIds
        : $manualProcedureTypeIds;

    if (count($procedureTypeIds) === 0) {
        return back()
            ->withInput()
            ->withErrors([
                'manual_procedure_type_ids' => 'Debes seleccionar al menos un trámite.',
            ]);
    }

    $validCount = DB::table('procedure_types')
        ->where('tenant_id', $tenantId)
        ->where('is_active', 1)
        ->whereIn('id', $procedureTypeIds)
        ->count();

    if ($validCount !== count($procedureTypeIds)) {
        return back()
            ->withInput()
            ->withErrors([
                'manual_procedure_type_ids' => 'La selección de trámites no es válida.',
            ]);
    }

    $displayProjectName = trim(
        !empty($data['internal_reference'])
            ? ($data['internal_reference'] . ' · ' . $data['name'])
            : $data['name']
    );

    $projectId = DB::transaction(function () use (
        $tenantId,
        $userId,
        $orgId,
        $data,
        $displayProjectName,
        $projectType,
        $procedureTypeIds,
        $history,
        $actor
    ) {
        $projectId = DB::table('projects')->insertGetId([
            'tenant_id'       => $tenantId,
            'organization_id' => $orgId,
            'project_type_id' => $projectType->id,
            'code'            => 'PRJ-' . now()->format('Ymd-His') . '-' . Str::upper(Str::random(4)),
            'name'            => $displayProjectName,
            'description'     => $data['description'] ?? null,
            'status'          => 'draft',
            'requested_by'    => $userId,
            'opened_at'       => now(),
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        $procedureTypes = DB::table('procedure_types')
            ->whereIn('id', $procedureTypeIds)
            ->orderBy('name')
            ->select('id', 'name')
            ->get();

        $historyRows = [];

        foreach ($procedureTypes as $pt) {
            $procedureId = $this->createDraftProcedure(
                tenantId: $tenantId,
                organizationId: $orgId,
                projectId: (int) $projectId,
                procedureTypeId: (int) $pt->id,
                procedureTypeName: (string) $pt->name,
                projectDisplayName: $displayProjectName,
                userId: $userId
            );

            $historyRows[] = [
                'procedure_id' => (int) $procedureId,
                'event'        => 'created',
                'title'        => 'Trámite creado',
                'notes'        => 'El trámite fue generado dentro del proyecto por el solicitante.',
                'status_to'    => 'draft',
                'to_stage_key' => DB::table('procedures')->where('id', $procedureId)->value('current_stage_key'),
                'actor_role'   => 'applicant',
                'meta'         => [
                    'project_id'          => (int) $projectId,
                    'project_name'        => $displayProjectName,
                    'project_type_id'     => (int) $projectType->id,
                    'project_type_name'   => (string) $projectType->name,
                    'procedure_type_id'   => (int) $pt->id,
                    'procedure_type_name' => (string) $pt->name,
                ],
            ];
        }

        $history->recordMany($historyRows, $actor);

        return $projectId;
    });

    return redirect()
        ->route('applicant.projects.requirements', ['project' => $projectId])
        ->with('ok', 'Proyecto iniciado correctamente. Ahora sube los requisitos.');
}

public function createLinkedOperation(Request $request)
{
    $tenantId = $this->tenantId();
    $userId   = (int) auth()->id();

    $projectTypeId = (int) $request->integer('project_type_id');
    abort_if($projectTypeId <= 0, 404, 'Debes indicar el tipo de operación.');

    $projectType = $this->resolveProjectType($tenantId, $projectTypeId);
    abort_if(
        !$this->isOperationCategory($projectType->category ?? null),
        404,
        'El tipo seleccionado no corresponde a operación.'
    );

    $projects = DB::table('projects as p')
        ->leftJoin('project_types as pt', 'pt.id', '=', 'p.project_type_id')
        ->where('p.tenant_id', $tenantId)
        ->where('p.requested_by', $userId)
        ->where(function ($q) {
            $q->whereNull('pt.category')
              ->orWhere('pt.category', '<>', 'operation');
        })
        ->orderByDesc('p.id')
        ->select([
            'p.id',
            'p.organization_id',
            'p.code',
            'p.name',
            'p.status',
            'pt.name as project_type_name',
            'pt.category as project_type_category',
        ])
        ->get()
        ->map(function ($project) {
            $project->procedure_total = (int) DB::table('procedures')
                ->where('project_id', $project->id)
                ->count();

            return $project;
        });

    return view('applicant.projects.link-operation', [
        'projectType' => $projectType,
        'projects'    => $projects,
        'procedures'  => collect($projectType->procedures ?? []),
    ]);
}

public function storeLinkedOperation(Request $request, ProcedureHistoryService $history)
{
    $tenantId = $this->tenantId();
    $userId   = (int) auth()->id();
    $actor    = $request->user();

    $data = $request->validate([
        'project_type_id' => ['required', 'integer'],
        'project_id'      => ['required', 'integer'],
    ], [], [
        'project_type_id' => 'tipo de operación',
        'project_id'      => 'proyecto base',
    ]);

    $projectType = $this->resolveProjectType($tenantId, (int) $data['project_type_id']);
    abort_if(
        !$this->isOperationCategory($projectType->category ?? null),
        422,
        'El tipo seleccionado no corresponde a operación.'
    );

    $project = DB::table('projects as p')
        ->leftJoin('project_types as pt', 'pt.id', '=', 'p.project_type_id')
        ->where('p.id', (int) $data['project_id'])
        ->where('p.tenant_id', $tenantId)
        ->where('p.requested_by', $userId)
        ->select([
            'p.id',
            'p.organization_id',
            'p.code',
            'p.name',
            'p.status',
            'pt.name as project_type_name',
            'pt.category as project_type_category',
        ])
        ->first();

    abort_if(!$project, 404, 'El proyecto base no existe o no te pertenece.');
    abort_if(
        ($project->project_type_category ?? null) === 'operation',
        422,
        'Selecciona un proyecto base real, no uno de operación.'
    );

    $procedureTypeIds = $this->getMappedProcedureTypeIds($tenantId, (int) $projectType->id);

    if (count($procedureTypeIds) === 0) {
        return back()
            ->withInput()
            ->withErrors([
                'project_type_id' => 'Este tipo de operación no tiene trámites configurados.',
            ]);
    }

    $createdProcedureIds = DB::transaction(function () use (
        $tenantId,
        $userId,
        $project,
        $projectType,
        $procedureTypeIds,
        $history,
        $actor
    ) {
        $procedureTypes = DB::table('procedure_types')
            ->whereIn('id', $procedureTypeIds)
            ->orderBy('name')
            ->select('id', 'name')
            ->get();

        $createdProcedureIds = [];
        $historyRows = [];

        foreach ($procedureTypes as $pt) {
            $procedureId = $this->createDraftProcedure(
                tenantId: $tenantId,
                organizationId: !empty($project->organization_id) ? (int) $project->organization_id : null,
                projectId: (int) $project->id,
                procedureTypeId: (int) $pt->id,
                procedureTypeName: (string) $pt->name,
                projectDisplayName: (string) $project->name,
                userId: $userId
            );

            $createdProcedureIds[] = (int) $procedureId;

            $historyRows[] = [
                'procedure_id' => (int) $procedureId,
                'event'        => 'created',
                'title'        => 'Trámite de operación creado',
                'notes'        => 'El trámite fue ligado a un proyecto existente del solicitante.',
                'status_to'    => 'draft',
                'to_stage_key' => DB::table('procedures')->where('id', $procedureId)->value('current_stage_key'),
                'actor_role'   => 'applicant',
                'meta'         => [
                    'linked_project_id'         => (int) $project->id,
                    'linked_project_code'       => (string) $project->code,
                    'linked_project_name'       => (string) $project->name,
                    'linked_project_type_name'  => (string) ($project->project_type_name ?? ''),
                    'operation_project_type_id' => (int) $projectType->id,
                    'operation_project_type'    => (string) $projectType->name,
                    'procedure_type_id'         => (int) $pt->id,
                    'procedure_type_name'       => (string) $pt->name,
                ],
            ];
        }

        $history->recordMany($historyRows, $actor);

        return $createdProcedureIds;
    });

    $firstProcedureId = $createdProcedureIds[0] ?? null;

    return redirect()
        ->route('applicant.projects.requirements', [
            'project'        => (int) $project->id,
            'open_procedure' => $firstProcedureId,
        ])
        ->with('ok', 'El trámite de operación se ligó correctamente al proyecto existente.');
}

public function requirements(int $projectId)
{
    $tenantId = $this->tenantId();
    $userId   = (int) auth()->id();

    $project = DB::table('projects as p')
        ->leftJoin('project_types as pt', 'pt.id', '=', 'p.project_type_id')
        ->where('p.id', $projectId)
        ->where('p.tenant_id', $tenantId)
        ->where('p.requested_by', $userId)
        ->select([
            'p.id',
            'p.name',
            'p.code',
            'p.description',
            'p.status',
            'p.created_at',
            'pt.name as project_type_name',
            'pt.category as project_type_category',
        ])
        ->first();

    abort_if(!$project, 404);

    $procedures = DB::table('procedures as pr')
        ->join('procedure_types as pt', 'pt.id', '=', 'pr.procedure_type_id')
        ->where('pr.project_id', $projectId)
        ->where('pr.tenant_id', $tenantId)
        ->orderBy('pr.id')
        ->select([
            'pr.id',
            'pr.project_id',
            'pr.procedure_type_id',
            'pr.folio',
            'pr.title',
            'pr.status',
            'pr.current_stage_key',
            'pt.name as procedure_type_name',
        ])
        ->get()
        ->map(function ($procedure) use ($projectId, $tenantId) {
            $procedure->requirements = $this->buildApplicantRequirementsForProcedure(
                procedureId: (int) $procedure->id,
                procedureTypeId: (int) $procedure->procedure_type_id,
                projectId: (int) $projectId,
                tenantId: $tenantId
            );

            $submitState = $this->getProcedureSubmitStatus(
                (int) $procedure->id,
                (int) $projectId,
                $tenantId
            );

            $procedure->required_total  = $submitState['required_total'];
            $procedure->completed_total = $submitState['completed_total'];
            $procedure->missing_total   = $submitState['missing_total'];
            $procedure->can_submit      = in_array($procedure->status, ['draft', 'returned'], true)
                && (bool) $submitState['can_submit'];

            return $procedure;
        });

    return view('applicant.projects.requirements', compact('project', 'procedures'));
}

protected function getProcedureSubmitStatus(int $procedureId, int $projectId, int $tenantId): array
{
    $procedure = DB::table('procedures')
        ->where('id', $procedureId)
        ->where('tenant_id', $tenantId)
        ->select([
            'id',
            'project_id',
            'procedure_type_id',
            'status',
        ])
        ->first();

    if (!$procedure) {
        return [
            'required_total'  => 0,
            'completed_total' => 0,
            'missing_total'   => 0,
            'can_submit'      => false,
        ];
    }

    $requirements = $this->buildApplicantRequirementsForProcedure(
        procedureId: (int) $procedure->id,
        procedureTypeId: (int) $procedure->procedure_type_id,
        projectId: (int) $projectId,
        tenantId: $tenantId
    );

    $required = $requirements->filter(function ($req) {
        return (int) ($req->is_required ?? 1) === 1
            && (int) ($req->blocks_applicant_submission ?? 1) === 1;
    })->values();

    $requiredTotal  = $required->count();
    $completedTotal = $required->where('is_complete', true)->count();
    $missingTotal   = max(0, $requiredTotal - $completedTotal);

    return [
        'required_total'  => $requiredTotal,
        'completed_total' => $completedTotal,
        'missing_total'   => $missingTotal,
        'can_submit'      => $missingTotal === 0,
    ];
}
    public function myProcedures(Request $request)
    {
        $tenantId = (int) session('current_tenant_id');
        $userId   = (int) auth()->id();

        $q = trim((string) $request->query('q', ''));
        $projectId = (int) $request->query('project_id', 0);
        $procedureTypeId = (int) $request->query('procedure_type_id', 0);
        $status = trim((string) $request->query('status', ''));

        $projectsFilter = DB::table('projects')
            ->where('tenant_id', $tenantId)
            ->where('requested_by', $userId)
            ->orderBy('name')
            ->select('id', 'name', 'code')
            ->get();

        $procedureTypesFilter = DB::table('procedure_types')
            ->where('tenant_id', $tenantId)
            ->where('is_active', 1)
            ->orderBy('name')
            ->select('id', 'name')
            ->get();

        $rows = DB::table('procedures as pr')
            ->join('projects as p', 'p.id', '=', 'pr.project_id')
            ->join('procedure_types as pt', 'pt.id', '=', 'pr.procedure_type_id')
            ->where('pr.tenant_id', $tenantId)
            ->where('p.requested_by', $userId)
            ->whereNotIn('pr.status', ['draft'])
            ->when($projectId > 0, fn($qq) => $qq->where('p.id', $projectId))
            ->when($procedureTypeId > 0, fn($qq) => $qq->where('pt.id', $procedureTypeId))
            ->when($status !== '', fn($qq) => $qq->where('pr.status', $status))
            ->when($q !== '', function ($qq) use ($q) {
                $qq->where(function ($sub) use ($q) {
                    $sub->where('pr.folio', 'like', "%{$q}%")
                        ->orWhere('pr.title', 'like', "%{$q}%")
                        ->orWhere('pt.name', 'like', "%{$q}%")
                        ->orWhere('p.name', 'like', "%{$q}%")
                        ->orWhere('pr.current_stage_key', 'like', "%{$q}%");
                });
            })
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
            ])
            ->get()
            ->map(function ($row) {
                $historyCounts = DB::table('procedure_histories')
                    ->where('procedure_id', $row->id)
                    ->selectRaw('
                        SUM(CASE WHEN event = "submitted" THEN 1 ELSE 0 END) as submit_count,
                        SUM(CASE WHEN event IN ("returned_to_applicant", "requirement_rejected", "requirement_observed") THEN 1 ELSE 0 END) as rejected_count,
                        SUM(CASE WHEN event = "requirement_uploaded" THEN 1 ELSE 0 END) as upload_count,
                        SUM(CASE WHEN event = "requirement_reused" THEN 1 ELSE 0 END) as reused_count
                    ')
                    ->first();

                $row->submit_count = (int) ($historyCounts->submit_count ?? 0);
                $row->rejected_count = (int) ($historyCounts->rejected_count ?? 0);
                $row->upload_count = (int) ($historyCounts->upload_count ?? 0);
                $row->reused_count = (int) ($historyCounts->reused_count ?? 0);

                return $row;
            })
            ->groupBy('project_id');

        return view('applicant.procedures.mine', [
            'groupedProcedures' => $rows,
            'projectsFilter' => $projectsFilter,
            'procedureTypesFilter' => $procedureTypesFilter,
            'filters' => [
                'q' => $q,
                'project_id' => $projectId,
                'procedure_type_id' => $procedureTypeId,
                'status' => $status,
            ],
        ]);
    }


public function showProcedure(
    int $procedure,
    ProcedureTimelineService $timelineService,
    ProcedureDocumentIndexService $documentIndex
) {
    $tenantId = $this->tenantId();
    $userId   = (int) auth()->id();

    $stageLabelMap = [
        'request_submission'  => 'Solicitud del proyecto',
        'requirements_upload' => 'Carga de requisitos',
        'manager_validation'  => 'Validación del gestor',
        'biologist_review'    => 'Dictamen / revisión técnica',
        'filing_and_payment'  => 'Presentación, orden de pago y acuse',
        'publications'        => 'Publicaciones y acuse de entrega',
        'resolution_upload'   => 'Resolutivo',
        'registry_closure'    => 'Cierre de registro',
    ];

    $row = DB::table('procedures as pr')
        ->join('projects as p', 'p.id', '=', 'pr.project_id')
        ->join('procedure_types as pt', 'pt.id', '=', 'pr.procedure_type_id')
        ->where('pr.id', $procedure)
        ->where('pr.tenant_id', $tenantId)
        ->where('p.requested_by', $userId)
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
            'pt.name as procedure_type_name',
        ])
        ->first();

    abort_if(!$row, 404);

    $requirements = DB::table('procedure_requirements as req')
        ->join('requirement_definitions as rd', 'rd.id', '=', 'req.requirement_definition_id')
        ->leftJoin('procedure_type_requirements as ptr', function ($join) use ($row) {
            $join->on('ptr.requirement_definition_id', '=', 'req.requirement_definition_id')
                ->where('ptr.procedure_type_id', '=', $row->procedure_type_id);
        })
        ->where('req.procedure_id', $row->id)
        ->whereRaw("COALESCE(ptr.requested_from, 'applicant') = 'applicant'")
        ->orderBy('rd.name')
        ->select([
            'req.id',
            'req.status',
            'req.observation',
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
        ->map(function ($req) use ($row, $tenantId) {
            $req->linkedAttachment = DB::table('procedure_requirement_attachments as pra')
                ->join('attachments as a', 'a.id', '=', 'pra.attachment_id')
                ->where('pra.procedure_requirement_id', $req->id)
                ->where('a.tenant_id', $tenantId)
                ->orderByDesc('pra.id')
                ->select([
                    'a.id',
                    'a.file_name',
                    'a.file_path',
                    'a.mime_type',
                    'a.created_at',
                ])
                ->first();

            $req->reusableDocs = DB::table('project_reusable_documents as prd')
                ->join('attachments as a', 'a.id', '=', 'prd.attachment_id')
                ->where('prd.tenant_id', $tenantId)
                ->where('prd.project_id', $row->project_id)
                ->where('prd.requirement_definition_id', $req->requirement_definition_id)
                ->where('prd.status', 'active')
                ->orderByDesc('prd.id')
                ->select([
                    'prd.id',
                    'prd.attachment_id',
                    'a.file_name',
                    'a.file_path',
                    'a.mime_type',
                    'prd.created_at',
                ])
                ->get();

            return $req;
        });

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
        ->get()
        ->map(function ($stage) use ($row, $stageLabelMap) {
            $stage->state = 'pending';

            if ($row->current_stage_key === $stage->stage_key) {
                $stage->state = 'current';
            }

            if (empty($stage->name) && !empty($stageLabelMap[$stage->stage_key])) {
                $stage->name = $stageLabelMap[$stage->stage_key];
            }

            return $stage;
        });

    $currentFound = false;
    foreach ($stages as $stage) {
        if ($stage->stage_key === $row->current_stage_key) {
            $stage->state = 'current';
            $currentFound = true;
            continue;
        }

        if (!$currentFound) {
            $stage->state = 'completed';
        }
    }

    $timelinePayload = $timelineService->forProcedure(
        tenantId: $tenantId,
        procedureId: (int) $row->id,
        mode: 'full',
        limit: 200
    );

    $timeline = collect($timelinePayload['items'] ?? [])
        ->map(fn ($item) => is_array($item) ? (object) $item : $item)
        ->values();

    $stageDocuments = $documentIndex->documentsGroupedByStage($tenantId, (int) $row->id);
    $stageComments  = $documentIndex->stageCommentsGrouped((int) $row->id);

    $historyCounts = DB::table('procedure_histories')
        ->where('procedure_id', $row->id)
        ->selectRaw('
            SUM(CASE WHEN event = "submitted" THEN 1 ELSE 0 END) as submit_count,
            SUM(CASE WHEN event IN ("returned_to_applicant", "requirement_rejected", "requirement_observed") THEN 1 ELSE 0 END) as rejected_count,
            SUM(CASE WHEN event = "requirement_uploaded" THEN 1 ELSE 0 END) as upload_count,
            SUM(CASE WHEN event = "requirement_reused" THEN 1 ELSE 0 END) as reused_count
        ')
        ->first();

    $requiredApplicantRequirements = $requirements->filter(function ($req) {
        return (int) ($req->is_required ?? 1) === 1
            && (int) ($req->blocks_applicant_submission ?? 1) === 1;
    })->values();

    $completedTotal = $requiredApplicantRequirements->filter(function ($req) {
        $hasDirectAttachment = !empty($req->linkedAttachment);
        $hasReusable = collect($req->reusableDocs ?? [])->count() > 0;
        $hasAttachment = $hasDirectAttachment || $hasReusable;
        $isRejectedLike = in_array($req->status, ['observed', 'rejected'], true);

        return $hasAttachment && !$isRejectedLike;
    })->count();

    $requiredTotal = $requiredApplicantRequirements->count();
    $missingTotal = max(0, $requiredTotal - $completedTotal);

    $summary = [
        'required_total'  => $requiredTotal,
        'completed_total' => $completedTotal,
        'missing_total'   => $missingTotal,
        'submit_count'    => (int) ($historyCounts->submit_count ?? 0),
        'rejected_count'  => (int) ($historyCounts->rejected_count ?? 0),
        'upload_count'    => (int) ($historyCounts->upload_count ?? 0),
        'reused_count'    => (int) ($historyCounts->reused_count ?? 0),
    ];

    return view('applicant.procedures.show', [
        'procedure'      => $row,
        'requirements'   => $requirements,
        'stages'         => $stages,
        'timeline'       => $timeline,
        'summary'        => $summary,
        'stageDocuments' => $stageDocuments,
        'stageComments'  => $stageComments,
        'stageLabelMap'  => $stageLabelMap,
    ]);
}

private function loadApplicantProjectTypes(int $tenantId)
{
    return DB::table('project_types as pt')
        ->where('pt.tenant_id', $tenantId)
        ->where('pt.is_active', 1)
        ->orderByRaw("
            CASE pt.category
                WHEN 'construction' THEN 1
                WHEN 'remodelation' THEN 2
                WHEN 'regularization' THEN 3
                WHEN 'operation' THEN 4
                ELSE 99
            END
        ")
        ->orderBy('pt.name')
        ->get()
        ->map(function ($pt) use ($tenantId) {
            $procedures = DB::table('project_type_procedure_types as map')
                ->join('procedure_types as p', 'p.id', '=', 'map.procedure_type_id')
                ->where('map.project_type_id', $pt->id)
                ->where('p.tenant_id', $tenantId)
                ->where('p.is_active', 1)
                ->orderBy('map.sort_order')
                ->select('p.id', 'p.code', 'p.name', 'p.asset_type')
                ->get();

            $pt->procedures = $procedures;
            $pt->has_predefined_procedures = $procedures->count() > 0;

            return $pt;
        })
        ->values();
}

private function resolveProjectType(int $tenantId, int $projectTypeId): object
{
    $projectType = DB::table('project_types')
        ->where('tenant_id', $tenantId)
        ->where('id', $projectTypeId)
        ->where('is_active', 1)
        ->first();

    abort_if(!$projectType, 404, 'Tipo de proyecto no válido.');

    $projectType->procedures = DB::table('project_type_procedure_types as map')
        ->join('procedure_types as p', 'p.id', '=', 'map.procedure_type_id')
        ->where('map.project_type_id', $projectTypeId)
        ->where('p.tenant_id', $tenantId)
        ->where('p.is_active', 1)
        ->orderBy('map.sort_order')
        ->select('p.id', 'p.code', 'p.name', 'p.asset_type')
        ->get();

    $projectType->has_predefined_procedures = $projectType->procedures->count() > 0;

    return $projectType;
}

private function getMappedProcedureTypeIds(int $tenantId, int $projectTypeId): array
{
    return DB::table('project_type_procedure_types as map')
        ->join('procedure_types as p', 'p.id', '=', 'map.procedure_type_id')
        ->where('map.project_type_id', $projectTypeId)
        ->where('p.tenant_id', $tenantId)
        ->where('p.is_active', 1)
        ->orderBy('map.sort_order')
        ->pluck('p.id')
        ->map(fn ($v) => (int) $v)
        ->values()
        ->all();
}

private function isOperationCategory(?string $category): bool
{
    return strtolower(trim((string) $category)) === 'operation';
}

private function createDraftProcedure(
    int $tenantId,
    ?int $organizationId,
    int $projectId,
    int $procedureTypeId,
    string $procedureTypeName,
    string $projectDisplayName,
    int $userId
): int {
    $initialStage = $this->resolveInitialStage($procedureTypeId);
    $initialStageKey = $initialStage?->stage_key ?: 'request_submission';

    $procedureId = DB::table('procedures')->insertGetId([
        'tenant_id'         => $tenantId,
        'organization_id'   => $organizationId,
        'project_id'        => $projectId,
        'procedure_type_id' => $procedureTypeId,
        'folio'             => 'TRM-' . now()->format('Ymd-His') . '-' . $procedureTypeId . '-' . Str::upper(Str::random(4)),
        'title'             => $procedureTypeName . ' · ' . $projectDisplayName,
        'status'            => 'draft',
        'current_stage_key' => $initialStageKey,
        'requested_by'      => $userId,
        'priority'          => 'normal',
        'created_at'        => now(),
        'updated_at'        => now(),
    ]);

    $this->snapshotProcedureRequirements($procedureId, $procedureTypeId);

    return (int) $procedureId;
}

private function snapshotProcedureRequirements(int $procedureId, int $procedureTypeId): void
{
    $requirements = DB::table('procedure_type_requirements as ptr')
        ->where('ptr.procedure_type_id', $procedureTypeId)
        ->where('ptr.is_required', 1)
        ->orderBy('ptr.sort_order')
        ->select('ptr.requirement_definition_id')
        ->get();

    foreach ($requirements as $req) {
        DB::table('procedure_requirements')->insert([
            'procedure_id'              => $procedureId,
            'requirement_definition_id' => $req->requirement_definition_id,
            'status'                    => 'pending',
            'observation'               => null,
            'validated_by'              => null,
            'validated_at'              => null,
            'created_at'                => now(),
            'updated_at'                => now(),
        ]);
    }
}

private function buildApplicantRequirementsForProcedure(
    int $procedureId,
    int $procedureTypeId,
    int $projectId,
    int $tenantId
) {
    return DB::table('procedure_requirements as req')
        ->join('requirement_definitions as rd', 'rd.id', '=', 'req.requirement_definition_id')
        ->leftJoin('procedure_type_requirements as ptr', function ($join) use ($procedureTypeId) {
            $join->on('ptr.requirement_definition_id', '=', 'req.requirement_definition_id')
                ->where('ptr.procedure_type_id', '=', $procedureTypeId);
        })
        ->where('req.procedure_id', $procedureId)
        ->whereRaw("COALESCE(ptr.requested_from, 'applicant') = 'applicant'")
        ->orderBy('rd.name')
        ->select([
            'req.id',
            'req.status',
            'req.observation',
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
        ->map(function ($req) use ($projectId, $tenantId) {
            $req->linkedAttachment = DB::table('procedure_requirement_attachments as pra')
                ->join('attachments as a', 'a.id', '=', 'pra.attachment_id')
                ->where('pra.procedure_requirement_id', $req->id)
                ->where('a.tenant_id', $tenantId)
                ->orderByDesc('pra.id')
                ->select([
                    'a.id',
                    'a.file_name',
                    'a.file_path',
                    'a.mime_type',
                    'a.created_at',
                ])
                ->first();

            $req->reusableDocs = DB::table('project_reusable_documents as prd')
                ->join('attachments as a', 'a.id', '=', 'prd.attachment_id')
                ->where('prd.tenant_id', $tenantId)
                ->where('prd.project_id', $projectId)
                ->where('prd.requirement_definition_id', $req->requirement_definition_id)
                ->where('prd.status', 'active')
                ->orderByDesc('prd.id')
                ->select([
                    'prd.id',
                    'prd.attachment_id',
                    'a.file_name',
                    'a.file_path',
                    'a.mime_type',
                    'prd.created_at',
                ])
                ->get();

            $hasDirectAttachment = !empty($req->linkedAttachment);
            $hasReusable = collect($req->reusableDocs ?? [])->count() > 0;
            $hasAttachment = $hasDirectAttachment || $hasReusable;
            $isRejectedLike = in_array($req->status, ['observed', 'rejected'], true);

            $req->is_complete = $hasAttachment && !$isRejectedLike;

            return $req;
        });
}

private function resolveInitialStage(int $procedureTypeId): ?object
{
    $tenantId = $this->tenantId();

    $stages = DB::table('procedure_type_stages as s')
        ->join('procedure_types as pt', 'pt.id', '=', 's.procedure_type_id')
        ->where('pt.tenant_id', $tenantId)
        ->where('s.procedure_type_id', $procedureTypeId)
        ->orderByDesc('s.is_initial')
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
        ->get();

    if ($stages->isEmpty()) {
        return null;
    }

    $initial = $stages->firstWhere('is_initial', 1);

    if ($initial) {
        return $initial;
    }

    $fallback = $stages->first(function ($stage) {
        return in_array($stage->stage_key, [
            'request_submission',
            'requirements_upload',
        ], true);
    });

    return $fallback ?: $stages->first();
}


  public function submitProcedure(int $procedure, ProcedureHistoryService $history)
{
    $tenantId = $this->tenantId();
    $userId   = (int) auth()->id();
    $actor    = auth()->user();

    $row = DB::table('procedures as pr')
        ->join('projects as p', 'p.id', '=', 'pr.project_id')
        ->where('pr.id', $procedure)
        ->where('pr.tenant_id', $tenantId)
        ->where('p.tenant_id', $tenantId)
        ->where('p.requested_by', $userId)
        ->select([
            'pr.id',
            'pr.project_id',
            'pr.procedure_type_id',
            'pr.status',
            'pr.current_stage_key',
            'pr.title',
            'p.name as project_name',
        ])
        ->first();

    abort_if(!$row, 404, 'El trámite no existe o no pertenece al solicitante.');

    if (!in_array($row->status, ['draft', 'returned'], true)) {
        return back()->with('warning', 'Este trámite ya fue enviado o no puede enviarse en su estado actual.');
    }

    $submitState = $this->getProcedureSubmitStatus(
        (int) $row->id,
        (int) $row->project_id,
        $tenantId
    );

    if (!$submitState['can_submit']) {
        return back()->with('error', 'No puedes enviar este trámite porque aún faltan requisitos obligatorios.');
    }

    $nextStage = $this->resolveStageAfterSubmission((int) $row->procedure_type_id);
    abort_if(!$nextStage, 500, 'El trámite no tiene fases configuradas.');

    $oldStatus = $row->status;
    $oldStage  = $row->current_stage_key;

    DB::transaction(function () use ($row, $nextStage, $oldStatus, $oldStage, $history, $actor) {
        DB::table('procedures')
            ->where('id', $row->id)
            ->update([
                'status' => 'submitted',
                'current_stage_key' => $nextStage->stage_key,
                'updated_at' => now(),
            ]);

        $history->record(
            procedureId: (int) $row->id,
            event: 'submitted',
            data: [
                'title' => $oldStatus === 'returned'
                    ? 'Trámite reenviado por el solicitante'
                    : 'Trámite enviado por el solicitante',
                'notes' => $oldStatus === 'returned'
                    ? 'El solicitante corrigió observaciones y reenvió el trámite a validación.'
                    : 'El solicitante completó la carga inicial y envió el trámite a validación.',
                'from_stage_key' => $oldStage,
                'to_stage_key' => $nextStage->stage_key,
                'status_from' => $oldStatus,
                'status_to' => 'submitted',
                'actor_role' => 'applicant',
                'meta' => [
                    'project_id' => (int) $row->project_id,
                    'project_name' => $row->project_name,
                    'initial_stage_name' => $nextStage->name ?? null,
                ],
            ],
            actor: $actor
        );
    });

    return back()->with('ok', 'Trámite enviado correctamente.');
}

public function resubmit(int $procedure, ProcedureHistoryService $history)
{
    $tenantId = $this->tenantId();
    $userId   = (int) auth()->id();
    $actor    = auth()->user();

    $row = DB::table('procedures as pr')
        ->join('projects as p', 'p.id', '=', 'pr.project_id')
        ->where('pr.id', $procedure)
        ->where('pr.tenant_id', $tenantId)
        ->where('p.requested_by', $userId)
        ->select([
            'pr.id',
            'pr.project_id',
            'pr.procedure_type_id',
            'pr.status',
            'pr.current_stage_key',
        ])
        ->first();

    abort_if(!$row, 404, 'El trámite no existe o no pertenece al solicitante.');
    abort_if($row->status !== 'returned', 403, 'Solo se pueden reenviar trámites devueltos.');

    $requirements = DB::table('procedure_requirements as req')
        ->leftJoin('procedure_type_requirements as ptr', function ($join) use ($row) {
            $join->on('ptr.requirement_definition_id', '=', 'req.requirement_definition_id')
                ->where('ptr.procedure_type_id', '=', $row->procedure_type_id);
        })
        ->where('req.procedure_id', $row->id)
        ->whereRaw("COALESCE(ptr.requested_from, 'applicant') = 'applicant'")
        ->whereRaw('COALESCE(ptr.is_required, 1) = 1')
        ->whereRaw('COALESCE(ptr.blocks_applicant_submission, 1) = 1')
        ->select([
            'req.id',
            'req.status',
            'req.requirement_definition_id',
        ])
        ->get();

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

        $hasAttachment = $hasDirectAttachment || $hasReusable;

        if (!$hasAttachment || in_array($req->status, ['observed', 'rejected'], true)) {
            return back()->with('warning', 'Antes de reenviar, todos los requisitos del solicitante deben tener archivo y no deben quedar observados o rechazados.');
        }
    }

    DB::transaction(function () use ($row, $history, $actor) {
        DB::table('procedures')
            ->where('id', $row->id)
            ->update([
                'status' => 'submitted',
                'updated_at' => now(),
            ]);

        $history->record(
            procedureId: (int) $row->id,
            event: 'submitted',
            data: [
                'title' => 'Trámite reenviado',
                'notes' => 'El solicitante corrigió los documentos observados/rechazados y reenvió el trámite al gestor.',
                'from_stage_key' => $row->current_stage_key,
                'to_stage_key' => $row->current_stage_key,
                'status_from' => 'returned',
                'status_to' => 'submitted',
                'actor_role' => 'applicant',
                'meta' => [
                    'project_id' => (int) $row->project_id,
                    'resubmission' => true,
                ],
            ],
            actor: $actor
        );
    });

    return redirect()
        ->route('applicant.procedures.show', ['procedure' => $row->id])
        ->with('ok', 'Trámite reenviado correctamente.');
}


public function inProgress(Request $request)
{
    $tenantId = $this->tenantId();
    $userId   = (int) auth()->id();

    $rows = DB::table('procedures as pr')
        ->join('projects as p', 'p.id', '=', 'pr.project_id')
        ->leftJoin('procedure_types as pt', 'pt.id', '=', 'pr.procedure_type_id')
        ->where('pr.tenant_id', $tenantId)
        ->where('p.tenant_id', $tenantId)
        ->where('p.requested_by', $userId)
        ->whereNotIn('pr.status', ['draft'])
        ->orderByRaw("
            case
                when pr.status = 'returned' then 1
                when pr.status = 'submitted' then 2
                when pr.status = 'in_review' then 3
                when pr.status = 'approved' then 4
                when pr.status = 'rejected' then 5
                when pr.status = 'completed' then 6
                when pr.status = 'closed' then 7
                else 99
            end
        ")
        ->orderByDesc('pr.updated_at')
        ->select([
            'pr.id',
            'pr.project_id',
            'pr.folio',
            'pr.status',
            'pr.current_stage_key',
            'pr.updated_at',
            'p.code as project_code',
            'p.name as project_name',
            'pt.name as procedure_type_name',
        ])
        ->get();

    return view('applicant.procedures.in_progress', [
        'rows' => $rows,
    ]);
}

private function resolveStageAfterSubmission(int $procedureTypeId): ?object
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
        ->get();

    if ($stages->isEmpty()) {
        return null;
    }

    $preferredKeys = [
        'manager_validation',
        'document_validation',
        'validation',
        'biologist_review',
    ];

    foreach ($preferredKeys as $key) {
        $found = $stages->firstWhere('stage_key', $key);
        if ($found) {
            return $found;
        }
    }

    $found = $stages->first(function ($stage) {
        return !in_array($stage->stage_key, [
            'request_submission',
            'requirements_upload',
        ], true);
    });

    return $found ?: $stages->first();
}

protected function findOwnProcedureOrFail(int $procedureId): object
{
    $tenantId = $this->tenantId();
    $userId   = (int) auth()->id();

    $row = DB::table('procedures as pr')
        ->leftJoin('projects as pj', 'pj.id', '=', 'pr.project_id')
        ->leftJoin('procedure_types as pt', 'pt.id', '=', 'pr.procedure_type_id')
        ->where('pr.tenant_id', $tenantId)
        ->where('pr.id', $procedureId)
        ->where('pr.requested_by', $userId)
        ->select([
            'pr.id',
            'pr.project_id',
            'pr.procedure_type_id',
            'pr.requested_by',
            'pr.status',
            'pr.current_stage_key',
            'pr.folio',
            'pr.title',
            'pj.name as project_name',
            'pj.code as project_code',
            'pt.name as procedure_type_name',
        ])
        ->first();

    abort_if(!$row, 404, 'El trámite no existe o no pertenece al solicitante actual.');

    return $row;
}

public function record(int $procedure, ProcedureRecordService $service)
{
    $procedureRow = $this->findOwnProcedureOrFail($procedure);

    return view('applicant.procedures.record', [
        'data' => $service->build($this->tenantId(), (int) $procedureRow->id),
    ]);
}

public function printRecord(int $procedure, ProcedureRecordService $service)
{
    $procedureRow = $this->findOwnProcedureOrFail($procedure);

    return view('applicant.procedures.record_print', [
        'data' => $service->build($this->tenantId(), (int) $procedureRow->id),
    ]);
}

public function downloadRecordZip(int $procedure, ProcedureRecordExportService $exporter)
{
    $procedureRow = $this->findOwnProcedureOrFail($procedure);

    $zipPath = $exporter->buildZip(
        $this->tenantId(),
        (int) $procedureRow->id
    );

    return response()->download($zipPath)->deleteFileAfterSend(true);
}



}