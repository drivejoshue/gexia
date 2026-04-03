<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Procedure;
use App\Services\Procedures\PublicationsService;
use App\Services\Procedures\ProcedureStageResolver;
use App\Services\Timeline\ProcedureTimelineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Services\History\ProcedureHistoryService;

class PublicationsController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = $this->tenantId();

        $scope = strtolower(trim((string) $request->input('scope', 'pending')));
        if (!in_array($scope, ['pending', 'all', 'concluidos'], true)) {
            $scope = 'pending';
        }

        $q = trim((string) $request->input('q', ''));
        $projectId = (int) $request->integer('project_id');
        $procedureTypeId = (int) $request->integer('procedure_type_id');

        $query = DB::table('procedures as pr')
            ->leftJoin('projects as pj', 'pj.id', '=', 'pr.project_id')
            ->leftJoin('users as applicant', 'applicant.id', '=', 'pr.requested_by')
            ->leftJoin('procedure_types as pt', 'pt.id', '=', 'pr.procedure_type_id')
            ->leftJoin('procedure_type_stages as cstage', function ($join) {
                $join->on('cstage.procedure_type_id', '=', 'pr.procedure_type_id')
                    ->on('cstage.stage_key', '=', 'pr.current_stage_key');
            })
            ->where('pr.tenant_id', $tenantId);

        if ($scope === 'pending') {
            $query->where('pr.current_stage_key', 'publications');
        } elseif ($scope === 'concluidos') {
            $query->where('pr.current_stage_key', '<>', 'publications')
                ->whereExists(function ($sub) {
                    $sub->selectRaw('1')
                        ->from('procedure_stage_states as pss')
                        ->whereColumn('pss.procedure_id', 'pr.id')
                        ->where('pss.stage_key', 'publications');
                });
        } else {
            $query->where(function ($w) {
                $w->where('pr.current_stage_key', 'publications')
                    ->orWhereExists(function ($sub) {
                        $sub->selectRaw('1')
                            ->from('procedure_stage_states as pss')
                            ->whereColumn('pss.procedure_id', 'pr.id')
                            ->where('pss.stage_key', 'publications');
                    });
            });
        }

        if ($projectId > 0) {
            $query->where('pr.project_id', $projectId);
        }

        if ($procedureTypeId > 0) {
            $query->where('pr.procedure_type_id', $procedureTypeId);
        }

        if ($q !== '') {
            $like = '%' . $q . '%';

            $query->where(function ($w) use ($like) {
                $w->where('pr.folio', 'like', $like)
                    ->orWhere('pr.title', 'like', $like)
                    ->orWhere('pj.name', 'like', $like)
                    ->orWhere('pj.code', 'like', $like)
                    ->orWhere('pt.name', 'like', $like)
                    ->orWhere('applicant.name', 'like', $like);
            });
        }

        $items = $query
            ->select([
                'pr.id',
                'pr.folio',
                'pr.title',
                'pr.status',
                'pr.current_stage_key',
                'pr.updated_at',
                'pj.name as project_name',
                'pj.code as project_code',
                'applicant.name as applicant_name',
                'pt.name as procedure_type_name',
                'cstage.name as current_stage_name',
            ])
            ->orderByRaw("
                CASE
                    WHEN pr.current_stage_key = 'publications' THEN 0
                    ELSE 1
                END
            ")
            ->orderBy('pj.name')
            ->orderByDesc('pr.updated_at')
            ->paginate(20)
            ->withQueryString();

        $groupedItems = $items->getCollection()
            ->groupBy(fn ($row) => $row->project_name ?: 'Sin proyecto')
            ->map(function ($projectRows) {
                return $projectRows->groupBy(function ($row) {
                    return $row->current_stage_key ?: 'sin_estado';
                });
            });

        $projectsFilter = DB::table('projects')
            ->where('tenant_id', $tenantId)
            ->select(['id', 'name', 'code'])
            ->orderBy('name')
            ->get();

        $procedureTypesFilter = DB::table('procedure_types as pt')
            ->join('procedures as pr', function ($join) use ($tenantId) {
                $join->on('pr.procedure_type_id', '=', 'pt.id')
                    ->where('pr.tenant_id', '=', $tenantId);
            })
            ->distinct()
            ->select(['pt.id', 'pt.name'])
            ->orderBy('pt.name')
            ->get();

        return view('portal.publications.index', [
            'items' => $items,
            'scope' => $scope,
            'q' => $q,
            'filters' => [
                'q' => $q,
                'scope' => $scope,
                'project_id' => $projectId,
                'procedure_type_id' => $procedureTypeId,
            ],
            'groupedItems' => $groupedItems,
            'projectsFilter' => $projectsFilter,
            'procedureTypesFilter' => $procedureTypesFilter,
        ]);
    }

    public function show(
        int $procedure,
        PublicationsService $service
    ) {
        $tenantId = $this->tenantId();

        $procedure = $this->findProcedureOrFail($procedure);

        $service->ensureStageBootstrapped($procedure);

        $summary = DB::table('procedures as pr')
            ->leftJoin('projects as pj', 'pj.id', '=', 'pr.project_id')
            ->leftJoin('procedure_types as pt', 'pt.id', '=', 'pr.procedure_type_id')
            ->where('pr.id', $procedure->id)
            ->select([
                'pr.id',
                'pr.folio',
                'pr.title',
                'pr.status',
                'pr.current_stage_key',
                'pj.name as project_name',
                'pj.code as project_code',
                'pt.name as procedure_type_name',
            ])
            ->first();

        $snapshot = $service->getStageSnapshot($procedure);

        $timer = $snapshot['timer']
            ?? ($snapshot['deadlines']['timer'] ?? null);

        $currentStage = DB::table('procedure_type_stages')
            ->where('procedure_type_id', $procedure->procedure_type_id)
            ->where('stage_key', $procedure->current_stage_key)
            ->first();

        $stages = DB::table('procedure_type_stages')
            ->where('procedure_type_id', $procedure->procedure_type_id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $currentFound = false;
        foreach ($stages as $stage) {
            $stage->state = 'pending';

            if ($stage->stage_key === $procedure->current_stage_key) {
                $stage->state = 'current';
                $currentFound = true;
                continue;
            }

            if (!$currentFound) {
                $stage->state = 'completed';
            }
        }

        $timeline = app(ProcedureTimelineService::class)->forProcedure(
            $tenantId,
            (int) $procedure->id,
            'compact',
            18
        );

        return view('portal.procedures.stages.publications', [
            'procedure' => $procedure,
            'summary' => $summary,
            'snapshot' => $snapshot,
            'timer' => $timer,
            'currentStage' => $currentStage,
            'stages' => $stages,
            'timeline' => $timeline,
        ]);
    }

public function uploadDocument(
    Request $request,
    int $procedure,
    string $documentKey,
    PublicationsService $service,
    ProcedureHistoryService $history
) {
    $procedureModel = $this->findProcedureOrFail($procedure);

    $request->validate([
        'file' => ['required', 'file', 'mimes:pdf', 'max:20480'],
    ], [
        'file.required' => 'Debes seleccionar un archivo PDF.',
        'file.file'     => 'El archivo enviado no es válido.',
        'file.mimes'    => 'Solo se permiten archivos PDF.',
        'file.max'      => 'El archivo excede el tamaño máximo permitido.',
    ]);

    $service->saveStageDocument(
        procedure: $procedureModel,
        documentKey: $documentKey,
        file: $request->file('file'),
        actor: $request->user(),
        history: $history,
    );

    return back()->with('ok', 'Documento cargado correctamente.');
}
   

    public function complete(
        Request $request,
        int $procedure,
        PublicationsService $service,
        ProcedureStageResolver $resolver
    ) {
        $procedure = $this->findProcedureOrFail($procedure);

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:4000'],
        ]);

        $nextStage = $service->completeStage(
            $procedure,
            $request->user(),
            $resolver,
            $data['notes'] ?? null
        );

        $message = $nextStage
            ? 'La fase de publicaciones quedó concluida y el trámite avanzó a ' . $nextStage->name . '.'
            : 'La fase de publicaciones quedó concluida y el trámite llegó a su etapa final.';

        return redirect()
            ->route($this->routeForStage($nextStage?->stage_key))
            ->with('ok', $message);
    }

    protected function routeForStage(?string $stageKey): string
    {
        return match ($stageKey) {
            'manager_validation' => 'portal.validation.index',
            'biologist_review' => 'portal.biologist.index',
            'filing_and_payment' => 'portal.filing-and-payment.index',
            'publications' => 'portal.publications.index',
            'resolution_upload' => 'portal.resolution.index',
            'guarantee_policy' => 'portal.guarantee-policy.index',
            'works_evidence' => 'portal.works-evidence.index',
            'conditional_compliance' => 'portal.conditional-compliance.index',
            'registry_closure' => 'portal.registry-closure.index',
            default => 'portal.procedures.index',
        };
    }

    private function attachmentAbsolutePath(object $attachment): string
    {
        $relativePath = ltrim((string) $attachment->file_path, '/\\');

        return Storage::disk('local')->path($relativePath);
    }

    private function tenantId(): int
    {
        $tenantId = (int) session('tenant_id', 0);
        if ($tenantId > 0) {
            return $tenantId;
        }

        $user = auth()->user();
        abort_unless($user, 403, 'Sesión no válida.');

        $tenantId = (int) DB::table('tenant_user_memberships')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->orderBy('id')
            ->value('tenant_id');

        abort_if($tenantId <= 0, 403, 'No se encontró tenant activo.');

        return $tenantId;
    }

    private function findProcedureOrFail(int $procedureId): Procedure
    {
        return Procedure::query()
            ->where('tenant_id', $this->tenantId())
            ->findOrFail($procedureId);
    }
}