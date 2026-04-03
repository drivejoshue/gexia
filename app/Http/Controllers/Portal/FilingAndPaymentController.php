<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Procedure;
use App\Services\Procedures\FilingAndPaymentService;
use App\Services\Timeline\ProcedureTimelineService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Services\Procedures\ProcedureStageResolver;
use App\Services\History\ProcedureHistoryService;


class FilingAndPaymentController extends Controller
{   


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
            $query->where('pr.current_stage_key', 'filing_and_payment');
        } elseif ($filters['scope'] === 'concluidos') {
            $query->where('pr.current_stage_key', '<>', 'filing_and_payment')
                  ->whereExists(function ($sub) {
                      $sub->selectRaw('1')
                          ->from('procedure_stage_states as pss')
                          ->whereColumn('pss.procedure_id', 'pr.id')
                          ->where('pss.stage_key', 'filing_and_payment');
                  });
        } else {
            $query->where(function ($w) {
                $w->where('pr.current_stage_key', 'filing_and_payment')
                  ->orWhereExists(function ($sub) {
                      $sub->selectRaw('1')
                          ->from('procedure_stage_states as pss')
                          ->whereColumn('pss.procedure_id', 'pr.id')
                          ->where('pss.stage_key', 'filing_and_payment');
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
            $like = '%'.$filters['q'].'%';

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
                'pj.name as project_name',
                'pj.code as project_code',
                'applicant.name as applicant_name',
                'pt.name as procedure_type_name',
                'cstage.name as current_stage_name',
            ])
            ->selectSub(function ($sub) {
                $sub->from('procedure_payments as pp')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('pp.procedure_id', 'pr.id');
            }, 'payments_count')
            ->selectSub(function ($sub) {
                $sub->from('procedure_stage_states as fpss')
                    ->select('fpss.started_at')
                    ->whereColumn('fpss.procedure_id', 'pr.id')
                    ->where('fpss.stage_key', 'filing_and_payment')
                    ->orderByDesc('fpss.current_cycle')
                    ->orderByDesc('fpss.id')
                    ->limit(1);
            }, 'filing_started_at')
            ->selectSub(function ($sub) {
                $sub->from('procedure_stage_states as fpss')
                    ->select('fpss.due_at')
                    ->whereColumn('fpss.procedure_id', 'pr.id')
                    ->where('fpss.stage_key', 'filing_and_payment')
                    ->orderByDesc('fpss.current_cycle')
                    ->orderByDesc('fpss.id')
                    ->limit(1);
            }, 'filing_due_at')
            ->orderByRaw("COALESCE(pj.name, 'Sin proyecto') asc")
            ->orderByRaw("
                CASE
                    WHEN pr.current_stage_key = 'filing_and_payment' THEN 0
                    ELSE 1
                END
            ")
            ->orderByRaw("
                CASE
                    WHEN pr.current_stage_key = 'filing_and_payment'
                         AND (
                             SELECT fpss.due_at
                             FROM procedure_stage_states fpss
                             WHERE fpss.procedure_id = pr.id
                               AND fpss.stage_key = 'filing_and_payment'
                             ORDER BY fpss.current_cycle DESC, fpss.id DESC
                             LIMIT 1
                         ) IS NOT NULL
                         AND (
                             SELECT fpss.due_at
                             FROM procedure_stage_states fpss
                             WHERE fpss.procedure_id = pr.id
                               AND fpss.stage_key = 'filing_and_payment'
                             ORDER BY fpss.current_cycle DESC, fpss.id DESC
                             LIMIT 1
                         ) < NOW()
                    THEN 0
                    WHEN pr.current_stage_key = 'filing_and_payment' THEN 1
                    ELSE 2
                END
            ")
            ->orderBy('filing_due_at')
            ->orderByDesc('pr.updated_at')
            ->paginate(18)
            ->withQueryString();

        $items->getCollection()->transform(function ($row) {
            $row->timer = $row->current_stage_key === 'filing_and_payment'
                ? $this->timerData($row->filing_due_at ?? null)
                : null;

            if ($row->current_stage_key === 'filing_and_payment') {
                $row->filing_stage_badge = [
                    'key' => 'current',
                    'label' => 'En presentación / pago / acuse',
                    'class' => 'bg-blue-lt text-blue',
                ];
            } else {
                $row->filing_stage_badge = [
                    'key' => 'completed',
                    'label' => 'Etapa concluida / seguimiento',
                    'class' => 'bg-green-lt text-green',
                ];
            }

            $row->current_stage_label = $row->current_stage_name
                ?: Str::headline(str_replace('_', ' ', (string) $row->current_stage_key));

            return $row;
        });

        $groupedItems = $items->getCollection()
            ->groupBy(function ($row) {
                return $row->project_name ?: 'Sin proyecto';
            })
            ->map(function ($projectItems) {
                return $projectItems->groupBy(function ($row) {
                    return $row->filing_stage_badge['key'] ?? 'completed';
                });
            });

        return view('portal.filing-and-payment.index', [
            'items' => $items,
            'filters' => $filters,
            'groupedItems' => $groupedItems,
            'projectsFilter' => $projectsFilter,
            'procedureTypesFilter' => $procedureTypesFilter,
        ]);
    }

  public function show(
    int $procedure,
    FilingAndPaymentService $service,
    ProcedureTimelineService $timelineService
) {
    $procedure = $this->findProcedureOrFail($procedure);

    $service->ensureStageBootstrapped($procedure);
    $snapshot = $service->getStageSnapshot($procedure);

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

    $stageState = $snapshot['stage_state'] ?? null;
    $timer = $this->timerData($stageState->due_at ?? null);

    $timeline = $timelineService->forProcedure(
        $this->tenantId(),
        (int) $procedure->id,
        'compact',
        18
    );

    return view('portal.procedures.stages.filing_and_payment', [
        'procedure' => $procedure,
        'snapshot'  => $snapshot,
        'stages'    => $stages,
        'timer'     => $timer,
        'timeline'  => $timeline,
    ]);
}

  public function saveBiologistInvoice(
    Request $request,
    int $procedure,
    FilingAndPaymentService $service,
    ProcedureHistoryService $history
) {
    $procedure = $this->findProcedureOrFail($procedure);

    $data = $request->validate([
        'status' => ['required', Rule::in(['pending', 'paid'])],
        'notes'  => ['nullable', 'string', 'max:2000'],
    ]);

    $service->saveBiologistInvoiceStatus(
        procedure: $procedure,
        uiStatus: $data['status'],
        notes: $data['notes'] ?? null,
        actor: $request->user(),
        history: $history
    );

    return back()->with('ok', 'Factura del biólogo actualizada.');
}

   public function uploadStageDocument(
    Request $request,
    int $procedure,
    FilingAndPaymentService $service,
    ProcedureHistoryService $history
) {
    $procedure = $this->findProcedureOrFail($procedure);

    $data = $request->validate([
        'document_key' => ['required', 'string'],
        'file'         => ['required', 'file', 'mimes:pdf', 'max:20480'],
    ]);

    $service->saveStageDocument(
        procedure: $procedure,
        documentKey: $data['document_key'],
        file: $request->file('file'),
        actor: $request->user(),
        history: $history
    );

    return back()->with('ok', 'Documento de etapa cargado correctamente.');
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

public function complete(
    Request $request,
    int $procedure,
    FilingAndPaymentService $service,
    ProcedureStageResolver $resolver
) {
    $procedure = $this->findProcedureOrFail($procedure);

    $nextStage = $service->completeStage($procedure, $request->user(), $resolver);

    return redirect()
        ->route($this->routeForStage($nextStage?->stage_key))
        ->with('ok', 'La fase de presentación / pago / acuse quedó concluida y el trámite avanzó a la siguiente etapa configurada.');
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
            $parts[] = $days.' día'.($days === 1 ? '' : 's');
        }

        if ($hours > 0) {
            $parts[] = $hours.' hora'.($hours === 1 ? '' : 's');
        }

        if ($days === 0 && $minutes > 0) {
            $parts[] = $minutes.' min';
        }

        if (empty($parts)) {
            $parts[] = 'menos de 1 min';
        }

        $human = implode(' y ', array_slice($parts, 0, 2));

        if ($diffMinutes < 0) {
            return [
                'label' => 'Vencido',
                'class' => 'bg-red-lt text-red',
                'text'  => 'Vencido hace '.$human,
            ];
        }

        if ($diffMinutes <= 60 * 24) {
            return [
                'label' => 'Por vencer',
                'class' => 'bg-warning-lt text-warning',
                'text'  => 'Vence en '.$human,
            ];
        }

        return [
            'label' => 'En tiempo',
            'class' => 'bg-green-lt text-green',
            'text'  => 'Vence en '.$human,
        ];
    }




    protected function routeForStage(?string $stageKey): string
{
    return match ($stageKey) {
        'manager_validation'      => 'portal.validation.index',
        'biologist_review'        => 'portal.biologist.index',
        'filing_and_payment'      => 'portal.filing-and-payment.index',
        'publications'            => 'portal.publications.index',
        'resolution_upload'       => 'portal.resolution.index',
        'guarantee_policy'        => 'portal.guarantee-policy.index',
        'works_evidence'          => 'portal.works-evidence.index',
        'conditional_compliance'  => 'portal.conditional-compliance.index',
        'registry_closure'        => 'portal.registry-closure.index',
        default                   => 'portal.procedures.index',
    };
}






}