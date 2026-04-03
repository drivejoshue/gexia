<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Procedure;
use App\Models\ProcedureRequirement;
use App\Models\ProcedureStageLog;
use App\Models\ProcedureType;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\Timeline\ProcedureTimelineService;

class ProcedureController extends Controller
{
    private function tenantId(): int
    {
        return (int) session('current_tenant_id');
    }

    private function currentOrgId(): ?int
    {
        return session('current_org_id') ? (int) session('current_org_id') : null;
    }

    public function index(Request $request)
    {
        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'project_id' => (int) $request->input('project_id', 0),
            'procedure_type_id' => (int) $request->input('procedure_type_id', 0),
            'status' => trim((string) $request->input('status', '')),
        ];

        $statusOptions = [
            'submitted' => 'Enviado',
            'returned'  => 'Devuelto',
            'in_review' => 'En revisión',
            'approved'  => 'Aprobado',
            'rejected'  => 'Rechazado',
            'closed'    => 'Cerrado',
        ];

        $projectsFilter = DB::table('projects')
            ->where('tenant_id', $this->tenantId())
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $procedureTypesFilter = ProcedureType::query()
            ->where('tenant_id', $this->tenantId())
            ->orderBy('name')
            ->get(['id', 'name']);

        $items = DB::table('procedures as pr')
            ->leftJoin('projects as p', 'p.id', '=', 'pr.project_id')
            ->leftJoin('procedure_types as pt', 'pt.id', '=', 'pr.procedure_type_id')
            ->leftJoin('sites as s', 's.id', '=', 'pr.site_id')
            ->leftJoin('users as ru', 'ru.id', '=', 'pr.requested_by')
            ->select([
                'pr.id',
                'pr.project_id',
                'pr.procedure_type_id',
                'pr.site_id',
                'pr.folio',
                'pr.title',
                'pr.status',
                'pr.current_stage_key',
                'pr.requested_by',
                'pr.created_at',
                'pr.updated_at',
                DB::raw("COALESCE(p.name, 'Sin proyecto') as project_name"),
                'p.code as project_code',
                'pt.name as procedure_type_name',
                's.name as site_name',
                'ru.name as requested_by_name',
            ])
            ->where('pr.tenant_id', $this->tenantId())
            ->where('pr.status', '<>', 'draft')
            ->when($filters['status'] !== '', function ($q) use ($filters) {
                $q->where('pr.status', $filters['status']);
            })
            ->when($filters['project_id'] > 0, function ($q) use ($filters) {
                $q->where('pr.project_id', $filters['project_id']);
            })
            ->when($filters['procedure_type_id'] > 0, function ($q) use ($filters) {
                $q->where('pr.procedure_type_id', $filters['procedure_type_id']);
            })
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $term = $filters['q'];

                $q->where(function ($inner) use ($term) {
                    $inner->where('pr.folio', 'like', "%{$term}%")
                        ->orWhere('pr.title', 'like', "%{$term}%")
                        ->orWhere('pr.current_stage_key', 'like', "%{$term}%")
                        ->orWhere('pr.status', 'like', "%{$term}%")
                        ->orWhere('p.name', 'like', "%{$term}%")
                        ->orWhere('p.code', 'like', "%{$term}%")
                        ->orWhere('pt.name', 'like', "%{$term}%")
                        ->orWhere('s.name', 'like', "%{$term}%")
                        ->orWhere('ru.name', 'like', "%{$term}%");
                });
            })
            ->orderByRaw("COALESCE(p.name, 'Sin proyecto') asc")
            ->orderBy('pr.status')
            ->orderByDesc('pr.updated_at')
            ->paginate(18)
            ->withQueryString();

        $groupedItems = $items->getCollection()
            ->groupBy(function ($item) {
                return $item->project_name ?: 'Sin proyecto';
            })
            ->map(function ($projectItems) {
                return $projectItems->groupBy('status');
            });

        return view('portal.procedures.index', compact(
            'items',
            'filters',
            'projectsFilter',
            'procedureTypesFilter',
            'statusOptions',
            'groupedItems'
        ));
    }

    public function create()
    {
        $sites = Site::query()
            ->where('tenant_id', $this->tenantId())
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $types = ProcedureType::query()
            ->where('tenant_id', $this->tenantId())
            ->where('is_active', 1)
            ->orderBy('name')
            ->get();

        return view('portal.procedures.create', compact('sites', 'types'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'procedure_type_id' => ['required', 'integer', 'exists:procedure_types,id'],
            'title' => ['nullable', 'string', 'max:220'],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
        ]);

        $site = Site::query()
            ->where('tenant_id', $this->tenantId())
            ->findOrFail($data['site_id']);

        $type = ProcedureType::query()
            ->where('tenant_id', $this->tenantId())
            ->findOrFail($data['procedure_type_id']);

        $typeRequirements = DB::table('procedure_type_requirements')
            ->where('procedure_type_id', $type->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        DB::transaction(function () use ($data, $site, $type, $typeRequirements, $request) {
            $procedure = Procedure::create([
                'tenant_id' => $this->tenantId(),
                'organization_id' => $this->currentOrgId(),
                'site_id' => $site->id,
                'project_id' => null,
                'procedure_type_id' => $type->id,
                'folio' => $this->generateFolio(),
                'title' => $data['title'] ?: ($type->name . ' · ' . $site->name),
                'status' => 'draft',
                'current_stage_key' => 'request_submission',
                'requested_by' => $request->user()->id,
                'assigned_to' => null,
                'priority' => $data['priority'] ?? 'normal',
                'submitted_at' => null,
                'due_at' => null,
                'concluded_at' => null,
            ]);

            foreach ($typeRequirements as $typeRequirement) {
                ProcedureRequirement::create([
                    'procedure_id' => $procedure->id,
                    'requirement_definition_id' => $typeRequirement->requirement_definition_id,
                    'status' => 'pending',
                    'observation' => null,
                    'validated_by' => null,
                    'validated_at' => null,
                ]);
            }

            ProcedureStageLog::create([
                'procedure_id' => $procedure->id,
                'from_stage_key' => null,
                'to_stage_key' => 'request_submission',
                'action_key' => 'created',
                'notes' => 'Trámite creado',
                'actor_id' => $request->user()->id,
            ]);
        });

        return redirect()
            ->route('portal.procedures.index')
            ->with('ok', 'Trámite creado correctamente.');
    }

    public function show($id)
    {
        $procedure = DB::table('procedures as pr')
            ->leftJoin('projects as p', 'p.id', '=', 'pr.project_id')
            ->leftJoin('procedure_types as pt', 'pt.id', '=', 'pr.procedure_type_id')
            ->leftJoin('sites as s', 's.id', '=', 'pr.site_id')
            ->leftJoin('users as ru', 'ru.id', '=', 'pr.requested_by')
            ->leftJoin('users as au', 'au.id', '=', 'pr.assigned_to')
            ->select([
                'pr.*',
                DB::raw("COALESCE(p.name, 'Sin proyecto') as project_name"),
                'p.code as project_code',
                'pt.name as procedure_type_name',
                's.name as site_name',
                'ru.name as requested_by_name',
                'au.name as assigned_to_name',
            ])
            ->where('pr.tenant_id', $this->tenantId())
            ->where('pr.id', $id)
            ->firstOrFail();

        $requirements = DB::table('procedure_requirements as prq')
            ->leftJoin('requirement_definitions as rd', 'rd.id', '=', 'prq.requirement_definition_id')
            ->leftJoin('users as vu', 'vu.id', '=', 'prq.validated_by')
            ->leftJoin('procedure_type_requirements as ptr', function ($join) use ($procedure) {
                $join->on('ptr.requirement_definition_id', '=', 'prq.requirement_definition_id')
                    ->where('ptr.procedure_type_id', '=', $procedure->procedure_type_id);
            })
            ->where('prq.procedure_id', $procedure->id)
            ->select([
                'prq.*',
                'rd.name as requirement_name',
                'rd.code as requirement_code',
                'rd.description as requirement_description',
                'rd.reusable_level',
                'rd.file_required',
                'rd.multiple_files',
                'ptr.requested_from',
                'ptr.reusable_source',
                'ptr.blocks_applicant_submission',
                'ptr.sort_order as type_sort_order',
                'vu.name as validated_by_name',
            ])
            ->orderBy('ptr.sort_order')
            ->orderBy('prq.id')
            ->get();

        $latestAttachments = collect();

        if ($requirements->isNotEmpty()) {
            $latestAttachments = DB::table('procedure_requirement_attachments as pra')
                ->join('attachments as a', 'a.id', '=', 'pra.attachment_id')
                ->leftJoin('users as up', 'up.id', '=', 'a.uploaded_by')
                ->leftJoin('users as lu', 'lu.id', '=', 'pra.linked_by')
                ->whereIn('pra.procedure_requirement_id', $requirements->pluck('id'))
                ->orderByDesc('pra.id')
                ->get([
                    'pra.procedure_requirement_id',
                    'pra.attachment_id',
                    'pra.linked_by',
                    'pra.notes as link_notes',
                    'pra.created_at as linked_at',
                    'a.file_name',
                    'a.file_path',
                    'a.mime_type',
                    'a.file_size',
                    'a.document_type',
                    'a.document_key',
                    'a.scope_type',
                    'a.uploaded_by',
                    'a.created_at',
                    'up.name as uploaded_by_name',
                    'lu.name as linked_by_name',
                ])
                ->groupBy('procedure_requirement_id')
                ->map(fn ($rows) => $rows->first());
        }

        $requirements = $requirements->map(function ($req) use ($latestAttachments) {
            $req->latest_attachment = $latestAttachments->get($req->id);
            return $req;
        });

        $stageLogs = DB::table('procedure_stage_logs as l')
            ->leftJoin('users as u', 'u.id', '=', 'l.actor_id')
            ->where('l.procedure_id', $procedure->id)
            ->orderByDesc('l.id')
            ->get([
                'l.id',
                'l.procedure_id',
                'l.from_stage_key',
                'l.to_stage_key',
                'l.action_key',
                'l.notes',
                'l.actor_id',
                'l.created_at',
                'u.name as actor_name',
            ]);

        $activityFeed = DB::table('procedure_histories')
            ->where('procedure_id', $procedure->id)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get([
                'id',
                'event',
                'title',
                'notes',
                'from_stage_key',
                'to_stage_key',
                'status_from',
                'status_to',
                'procedure_requirement_id',
                'requirement_definition_id',
                'attachment_id',
                'actor_user_id',
                'actor_name',
                'actor_role',
                'meta',
                'occurred_at',
            ]);

            $timeline = app(ProcedureTimelineService::class)->forProcedure(
    $this->tenantId(),
    (int) $procedure->id,
    'compact',
    18
);

       return view('portal.procedures.show', compact(
    'procedure',
    'requirements',
    'stageLogs',
    'activityFeed',
    'timeline'
));
    }

    private function generateFolio(): string
    {
        $date = now()->format('Ymd');

        $count = Procedure::query()
            ->whereDate('created_at', today())
            ->where('tenant_id', $this->tenantId())
            ->count() + 1;

        return sprintf('TRM-%s-%04d', $date, $count);
    }
}