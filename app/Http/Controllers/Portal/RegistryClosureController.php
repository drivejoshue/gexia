<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Procedure;
use App\Services\History\ProcedureHistoryService;
use App\Services\Procedures\RegistryClosureService;
use App\Services\Timeline\ProcedureTimelineService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\Procedures\ProcedureRecordService;
use App\Services\Procedures\ProcedureRecordExportService;

class RegistryClosureController extends Controller
{
    protected function tenantId(): int
    {
        $tenantId = (int) (session('tenant_id') ?: session('current_tenant_id') ?: 0);
        if ($tenantId > 0) {
            return $tenantId;
        }

        $user = auth()->user();
        abort_unless($user, 403, 'Sesión no válida.');

        if (!empty($user->tenant_id)) {
            return (int) $user->tenant_id;
        }

        $tenantId = (int) DB::table('tenant_user_memberships')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->orderBy('id')
            ->value('tenant_id');

        abort_if($tenantId <= 0, 403, 'No se encontró tenant activo.');

        return $tenantId;
    }

    protected function findProcedureOrFail(int $procedureId): Procedure
    {
        return Procedure::query()
            ->where('tenant_id', $this->tenantId())
            ->findOrFail($procedureId);
    }

    public function index(Request $request)
    {
        $tenantId = $this->tenantId();

        $filters = [
            'scope' => strtolower(trim((string) $request->input('scope', 'pending'))),
            'q' => trim((string) $request->input('q', '')),
            'project_id' => (int) $request->input('project_id', 0),
            'procedure_type_id' => (int) $request->input('procedure_type_id', 0),
        ];

        if (!in_array($filters['scope'], ['pending', 'all', 'concluidos'], true)) {
            $filters['scope'] = 'pending';
        }

        $projectsFilter = DB::table('projects')
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $procedureTypesFilter = DB::table('procedure_types')
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->get(['id', 'name']);

        $query = DB::table('procedures as pr')
            ->leftJoin('projects as pj', 'pj.id', '=', 'pr.project_id')
            ->leftJoin('users as applicant', 'applicant.id', '=', 'pr.requested_by')
            ->leftJoin('procedure_types as pt', 'pt.id', '=', 'pr.procedure_type_id')
            ->leftJoin('procedure_type_stages as cstage', function ($join) {
                $join->on('cstage.procedure_type_id', '=', 'pr.procedure_type_id')
                    ->on('cstage.stage_key', '=', 'pr.current_stage_key');
            })
            ->where('pr.tenant_id', $tenantId);

        if ($filters['scope'] === 'pending') {
            $query->where('pr.current_stage_key', 'registry_closure')
                ->where('pr.status', '<>', 'closed');
        } elseif ($filters['scope'] === 'concluidos') {
            $query->whereExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('procedure_stage_states as pss')
                    ->whereColumn('pss.procedure_id', 'pr.id')
                    ->where('pss.stage_key', 'registry_closure');
            })->where(function ($w) {
                $w->where('pr.status', 'closed')
                    ->orWhere('pr.concluded_at', 'is not', null);
            });
        } else {
            $query->where(function ($w) {
                $w->where('pr.current_stage_key', 'registry_closure')
                    ->orWhereExists(function ($sub) {
                        $sub->selectRaw('1')
                            ->from('procedure_stage_states as pss')
                            ->whereColumn('pss.procedure_id', 'pr.id')
                            ->where('pss.stage_key', 'registry_closure');
                    });
            });
        }

        if ($filters['project_id'] > 0) {
            $query->where('pr.project_id', $filters['project_id']);
        }

        if ($filters['procedure_type_id'] > 0) {
            $query->where('pr.procedure_type_id', $filters['procedure_type_id']);
        }

        if ($filters['q'] !== '') {
            $like = '%' . $filters['q'] . '%';

            $query->where(function ($w) use ($like) {
                $w->where('pr.folio', 'like', $like)
                    ->orWhere('pr.title', 'like', $like)
                    ->orWhere('pj.name', 'like', $like)
                    ->orWhere('pj.code', 'like', $like)
                    ->orWhere('pt.name', 'like', $like)
                    ->orWhere('applicant.name', 'like', $like)
                    ->orWhere('pr.current_stage_key', 'like', $like)
                    ->orWhere('pr.status', 'like', $like);
            });
        }

        $items = $query
            ->select([
                'pr.id',
                'pr.project_id',
                'pr.procedure_type_id',
                'pr.folio',
                'pr.title',
                'pr.status',
                'pr.current_stage_key',
                'pr.updated_at',
                'pr.concluded_at',
                'pj.name as project_name',
                'pj.code as project_code',
                'applicant.name as applicant_name',
                'pt.name as procedure_type_name',
                'cstage.name as current_stage_name',
            ])
            ->selectSub(function ($sub) {
                $sub->from('procedure_stage_states as rcs')
                    ->select('rcs.started_at')
                    ->whereColumn('rcs.procedure_id', 'pr.id')
                    ->where('rcs.stage_key', 'registry_closure')
                    ->orderByDesc('rcs.current_cycle')
                    ->orderByDesc('rcs.id')
                    ->limit(1);
            }, 'registry_started_at')
            ->selectSub(function ($sub) {
                $sub->from('procedure_stage_states as rcs')
                    ->select('rcs.due_at')
                    ->whereColumn('rcs.procedure_id', 'pr.id')
                    ->where('rcs.stage_key', 'registry_closure')
                    ->orderByDesc('rcs.current_cycle')
                    ->orderByDesc('rcs.id')
                    ->limit(1);
            }, 'registry_due_at')
            ->orderByRaw("COALESCE(pj.name, 'Sin proyecto') asc")
            ->orderByRaw("
                CASE
                    WHEN pr.current_stage_key = 'registry_closure' AND pr.status <> 'closed' THEN 0
                    WHEN pr.status = 'closed' THEN 2
                    ELSE 1
                END
            ")
            ->orderBy('registry_due_at')
            ->orderByDesc('pr.updated_at')
            ->paginate(18)
            ->withQueryString();

        $items->getCollection()->transform(function ($row) {
            $row->timer = $row->current_stage_key === 'registry_closure' && $row->status !== 'closed'
                ? $this->timerData($row->registry_due_at ?? null)
                : null;

            if ($row->status === 'closed') {
                $row->closure_stage_badge = [
                    'key' => 'closed',
                    'label' => 'Cierre positivo',
                    'class' => 'bg-green-lt text-green',
                ];
            } elseif ($row->current_stage_key === 'registry_closure') {
                $row->closure_stage_badge = [
                    'key' => 'current',
                    'label' => 'En cierre de registro',
                    'class' => 'bg-blue-lt text-blue',
                ];
            } else {
                $row->closure_stage_badge = [
                    'key' => 'completed',
                    'label' => 'Etapa registrada',
                    'class' => 'bg-secondary-lt text-secondary',
                ];
            }

            $row->current_stage_label = $row->current_stage_name
                ?: Str::headline(str_replace('_', ' ', (string) $row->current_stage_key));

            return $row;
        });

        $groupedItems = $items->getCollection()
            ->groupBy(fn ($row) => $row->project_name ?: 'Sin proyecto')
            ->map(function ($projectItems) {
                return $projectItems->groupBy(function ($row) {
                    return $row->closure_stage_badge['key'] ?? 'completed';
                });
            });

        return view('portal.registry-closure.index', [
            'items' => $items,
            'filters' => $filters,
            'groupedItems' => $groupedItems,
            'projectsFilter' => $projectsFilter,
            'procedureTypesFilter' => $procedureTypesFilter,
        ]);
    }

    public function show(
        int $procedure,
        RegistryClosureService $service,
        ProcedureTimelineService $timelineService
    ) {
        $procedure = $this->findProcedureOrFail($procedure);
        $data = $service->buildStageSnapshot($this->tenantId(), $procedure->id);

        $meta = DB::table('procedures as pr')
            ->leftJoin('projects as pj', 'pj.id', '=', 'pr.project_id')
            ->leftJoin('users as applicant', 'applicant.id', '=', 'pr.requested_by')
            ->leftJoin('procedure_types as pt', 'pt.id', '=', 'pr.procedure_type_id')
            ->where('pr.id', $procedure->id)
            ->select([
                'pj.name as project_name',
                'pj.code as project_code',
                'applicant.name as applicant_name',
                'pt.name as procedure_type_name',
            ])
            ->first();

        $procedure->project_name = $meta->project_name ?? '—';
        $procedure->project_code = $meta->project_code ?? '—';
        $procedure->applicant_name = $meta->applicant_name ?? '—';
        $procedure->procedure_type_name = $meta->procedure_type_name ?? '—';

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

        $stageConfig = DB::table('procedure_type_stages')
            ->where('procedure_type_id', $procedure->procedure_type_id)
            ->where('stage_key', 'registry_closure')
            ->first([
                'id',
                'stage_key',
                'name',
                'sla_days',
                'use_business_days',
                'deadline_alert_days',
            ]);

        $stageState = $data['stageState'] ?? null;

        $latestStageState = DB::table('procedure_stage_states')
            ->where('procedure_id', $procedure->id)
            ->where('stage_key', 'registry_closure')
            ->orderByDesc('current_cycle')
            ->orderByDesc('id')
            ->first();

        if (!$stageState && $latestStageState) {
            $stageState = $latestStageState;
        } elseif ($stageState && $latestStageState) {
            $stageState->started_at = $stageState->started_at ?? $latestStageState->started_at ?? null;
            $stageState->due_at = $stageState->due_at ?? $latestStageState->due_at ?? null;
            $stageState->status = $stageState->status ?? $latestStageState->status ?? null;
            $stageState->stage_name = $stageState->stage_name ?? ($stageConfig->name ?? 'Cierre de registro');
        }

        $closure = (array) ($data['closure'] ?? []);
        $comments = $data['comments'] ?? collect();
        $canDecide = (bool) ($data['can_decide'] ?? false);

        $dueAt = $stageState->due_at ?? null;
        $timer = $this->timerData($dueAt);

        $timeline = $timelineService->forProcedure(
            $this->tenantId(),
            (int) $procedure->id,
            'compact',
            18
        );

        return view('portal.procedures.stages.registry_closure', [
            'procedure' => $procedure,
            'stageState' => $stageState,
            'closure' => $closure,
            'comments' => $comments,
            'canDecide' => $canDecide,
            'stages' => $stages,
            'timer' => $timer,
            'timeline' => $timeline,
        ]);
    }

    public function closePositive(
        Request $request,
        int $procedure,
        RegistryClosureService $service,
        ProcedureHistoryService $history
    ) {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $service->closePositive(
            tenantId: $this->tenantId(),
            procedureId: $procedure,
            userId: (int) $request->user()->id,
            userName: (string) ($request->user()->name ?? 'Usuario'),
            actorRole: 'manager',
            notes: $validated['notes'] ?? null,
            history: $history,
        );

        return redirect()
            ->route('portal.procedures.record.show', ['procedure' => $procedure])
            ->with('ok', 'Trámite cerrado en sentido positivo. Ya está listo para ficha completa y ciclo anual.');
    }

    public function returnToWorksEvidence(
        Request $request,
        int $procedure,
        RegistryClosureService $service,
        ProcedureHistoryService $history
    ) {
        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:5000'],
        ], [
            'notes.required' => 'Debes indicar el motivo del retorno.',
        ]);

        $service->returnToWorksEvidence(
            tenantId: $this->tenantId(),
            procedureId: $procedure,
            userId: (int) $request->user()->id,
            userName: (string) ($request->user()->name ?? 'Usuario'),
            actorRole: 'manager',
            notes: $validated['notes'],
            history: $history,
        );

        return redirect()
            ->route('portal.procedures.works-evidence.show', ['procedure' => $procedure])
            ->with('ok', 'El trámite fue devuelto a evidencias de obra para corrección.');
    }

    public function record(int $procedure, ProcedureRecordService $service)
{
    return view('portal.procedures.record', [
        'data' => $service->build($this->tenantId(), $procedure),
    ]);
}

public function printRecord(int $procedure, ProcedureRecordExportService $exporter)
{
    return view('portal.procedures.record_print', [
        'data' => $exporter->buildPrintPayload($this->tenantId(), $procedure),
    ]);
}

public function downloadRecordZip(int $procedure, ProcedureRecordExportService $exporter)
{
    $zipPath = $exporter->buildZip($this->tenantId(), $procedure);

    return response()->download($zipPath)->deleteFileAfterSend(true);
}




    private function timerData($dueAt): ?array
    {
        if (empty($dueAt)) {
            return null;
        }

        $due = Carbon::parse($dueAt);
        $now = now();

        $diffMinutes = $now->diffInMinutes($due, false);
        $absMinutes = abs($diffMinutes);

        $days = intdiv($absMinutes, 1440);
        $hours = intdiv($absMinutes % 1440, 60);
        $minutes = $absMinutes % 60;

        $parts = [];

        if ($days > 0) {
            $parts[] = $days . ' día' . ($days === 1 ? '' : 's');
        }

        if ($hours > 0) {
            $parts[] = $hours . ' hora' . ($hours === 1 ? '' : 's');
        }

        if ($days === 0 && $minutes > 0) {
            $parts[] = $minutes . ' min';
        }

        if (empty($parts)) {
            $parts[] = 'menos de 1 min';
        }

        $human = implode(' y ', array_slice($parts, 0, 2));

        if ($diffMinutes < 0) {
            return [
                'label' => 'Vencido',
                'class' => 'bg-red-lt text-red',
                'text'  => 'Vencido hace ' . $human,
            ];
        }

        if ($diffMinutes <= 60 * 24) {
            return [
                'label' => 'Por vencer',
                'class' => 'bg-warning-lt text-warning',
                'text'  => 'Vence en ' . $human,
            ];
        }

        return [
            'label' => 'En tiempo',
            'class' => 'bg-green-lt text-green',
            'text'  => 'Vence en ' . $human,
        ];
    }
}