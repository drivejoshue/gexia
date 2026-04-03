<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Procedure;
use App\Services\History\ProcedureHistoryService;
use App\Services\Procedures\ProcedureStageResolver;
use App\Services\Procedures\WorksEvidenceService;
use App\Services\Timeline\ProcedureTimelineService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WorksEvidenceController extends Controller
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
            $query->where('pr.current_stage_key', 'works_evidence');
        } elseif ($filters['scope'] === 'concluidos') {
            $query->where('pr.current_stage_key', '<>', 'works_evidence')
                ->whereExists(function ($sub) {
                    $sub->selectRaw('1')
                        ->from('procedure_stage_states as pss')
                        ->whereColumn('pss.procedure_id', 'pr.id')
                        ->where('pss.stage_key', 'works_evidence');
                });
        } else {
            $query->where(function ($w) {
                $w->where('pr.current_stage_key', 'works_evidence')
                    ->orWhereExists(function ($sub) {
                        $sub->selectRaw('1')
                            ->from('procedure_stage_states as pss')
                            ->whereColumn('pss.procedure_id', 'pr.id')
                            ->where('pss.stage_key', 'works_evidence');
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
                'pj.name as project_name',
                'pj.code as project_code',
                'applicant.name as applicant_name',
                'pt.name as procedure_type_name',
                'cstage.name as current_stage_name',
            ])
            ->selectSub(function ($sub) {
                $sub->from('procedure_stage_states as wss')
                    ->select('wss.started_at')
                    ->whereColumn('wss.procedure_id', 'pr.id')
                    ->where('wss.stage_key', 'works_evidence')
                    ->orderByDesc('wss.current_cycle')
                    ->orderByDesc('wss.id')
                    ->limit(1);
            }, 'works_started_at')
            ->selectSub(function ($sub) {
                $sub->from('procedure_stage_states as wss')
                    ->select('wss.due_at')
                    ->whereColumn('wss.procedure_id', 'pr.id')
                    ->where('wss.stage_key', 'works_evidence')
                    ->orderByDesc('wss.current_cycle')
                    ->orderByDesc('wss.id')
                    ->limit(1);
            }, 'works_due_at')
            ->orderByRaw("COALESCE(pj.name, 'Sin proyecto') asc")
            ->orderByRaw("
                CASE
                    WHEN pr.current_stage_key = 'works_evidence' THEN 0
                    ELSE 1
                END
            ")
            ->orderBy('works_due_at')
            ->orderByDesc('pr.updated_at')
            ->paginate(18)
            ->withQueryString();

        $items->getCollection()->transform(function ($row) {
            $row->timer = $row->current_stage_key === 'works_evidence'
                ? $this->timerData($row->works_due_at ?? null)
                : null;

            $row->works_stage_badge = $row->current_stage_key === 'works_evidence'
                ? [
                    'key' => 'current',
                    'label' => 'En evidencias de obra',
                    'class' => 'bg-blue-lt text-blue',
                ]
                : [
                    'key' => 'completed',
                    'label' => 'Etapa concluida / seguimiento',
                    'class' => 'bg-green-lt text-green',
                ];

            $row->current_stage_label = $row->current_stage_name
                ?: Str::headline(str_replace('_', ' ', (string) $row->current_stage_key));

            return $row;
        });

        $groupedItems = $items->getCollection()
            ->groupBy(fn ($row) => $row->project_name ?: 'Sin proyecto')
            ->map(function ($projectItems) {
                return $projectItems->groupBy(function ($row) {
                    return $row->works_stage_badge['key'] ?? 'completed';
                });
            });

        return view('portal.works-evidence.index', [
            'items' => $items,
            'filters' => $filters,
            'groupedItems' => $groupedItems,
            'projectsFilter' => $projectsFilter,
            'procedureTypesFilter' => $procedureTypesFilter,
        ]);
    }

    public function show(
        int $procedure,
        WorksEvidenceService $service,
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
            ->where('stage_key', 'works_evidence')
            ->first([
                'id',
                'stage_key',
                'name',
                'sla_days',
                'use_business_days',
                'requires_attachment',
                'deadline_alert_days',
            ]);

        $stageState = $data['stageState'] ?? null;

        $latestStageState = DB::table('procedure_stage_states')
            ->where('procedure_id', $procedure->id)
            ->where('stage_key', 'works_evidence')
            ->orderByDesc('current_cycle')
            ->orderByDesc('id')
            ->first();

        if (!$stageState && $latestStageState) {
            $stageState = $latestStageState;
        } elseif ($stageState && $latestStageState) {
            $stageState->started_at = $stageState->started_at ?? $latestStageState->started_at ?? null;
            $stageState->due_at = $stageState->due_at ?? $latestStageState->due_at ?? null;
            $stageState->status = $stageState->status ?? $latestStageState->status ?? null;
            $stageState->stage_name = $stageState->stage_name ?? ($stageConfig->name ?? 'Evidencias de obra');
        }

        $deadlineData = (array) ($data['deadline'] ?? []);

        $startedAt = $deadlineData['started_at']
            ?? ($stageState->started_at ?? null);

        $dueAt = $deadlineData['works_due_at']
            ?? $deadlineData['due_at']
            ?? ($stageState->due_at ?? null);

        $slaDays = (int) ($deadlineData['sla_days']
            ?? $stageConfig->sla_days
            ?? 0);

        $useBusinessDays = (bool) ($deadlineData['use_business_days']
            ?? $stageConfig->use_business_days
            ?? false);

        if (!$dueAt && $startedAt && $slaDays > 0) {
            $dueAt = $useBusinessDays
                ? $this->addBusinessDays(Carbon::parse($startedAt), $slaDays)->endOfDay()->toDateTimeString()
                : Carbon::parse($startedAt)->addDays($slaDays)->endOfDay()->toDateTimeString();
        }

        $remainingBusinessDays = null;
        if ($dueAt && $useBusinessDays) {
            $remainingBusinessDays = $this->remainingWeekdaysTo($dueAt);
        }

        $deadlineData['started_at'] = $startedAt;
        $deadlineData['works_due_at'] = $dueAt;
        $deadlineData['due_at'] = $dueAt;
        $deadlineData['sla_days'] = $slaDays;
        $deadlineData['use_business_days'] = $useBusinessDays;
        $deadlineData['deadline_alert_days'] = $deadlineData['deadline_alert_days']
            ?? ($stageConfig->deadline_alert_days ?? null);
        $deadlineData['remaining_business_days'] = $remainingBusinessDays;
        $deadlineData['remaining_calendar_days'] = $dueAt
            ? now()->startOfDay()->diffInDays(Carbon::parse($dueAt)->startOfDay(), false)
            : null;

        $deadlineData['timer'] = $deadlineData['timer']
            ?? $this->timerData($dueAt);

       $documents = collect($data['documents'] ?? [])->map(function ($doc) {
    $attachment = $doc['attachment'] ?? null;
    $key = (string) ($doc['document_key'] ?? $doc['key'] ?? '');

    return [
        'key' => $key,
        'document_key' => $key,
        'name' => $doc['name'] ?? Str::headline(str_replace('_', ' ', $key)),
        'description' => $doc['description'] ?? null,
        'is_required' => (bool) ($doc['is_required'] ?? true),
        'visibility' => $doc['visibility'] ?? null,
        'allowed_mime' => $doc['allowed_mime'] ?? null,
        'accept' => $doc['accept'] ?? 'image/*,.pdf,application/pdf',
        'attachment' => $attachment,
        'uploaded' => !empty($attachment),
        'uploaded_at' => data_get($attachment, 'created_at'),
        'upload_url' => $doc['upload_url'] ?? null,
        'view_url' => $doc['view_url'] ?? null,
        'download_url' => $doc['download_url'] ?? null,
    ];
})->values()->all();

        $progress = (array) ($data['progress'] ?? []);
        $requiredDocs = collect($documents)->filter(fn ($doc) => !empty($doc['is_required']));
        $stageRequiresAttachment = (bool) ($stageConfig->requires_attachment ?? false);

        if ($requiredDocs->isNotEmpty()) {
            $allRequiredUploaded = $requiredDocs->every(fn ($doc) => !empty($doc['uploaded']));
        } else {
            $allRequiredUploaded = !$stageRequiresAttachment;
        }

        $canEdit = (bool) ($data['can_edit'] ?? true);
        $canComplete = $allRequiredUploaded && (bool) ($data['can_complete'] ?? true);

        $snapshot = [
            'stage_state' => $stageState,
            'deadlines' => $deadlineData,
            'documents' => $documents,
            'progress' => [
                'required_total' => (int) ($progress['required_total'] ?? $requiredDocs->count()),
                'required_done' => (int) ($progress['required_done'] ?? $requiredDocs->filter(fn ($doc) => !empty($doc['uploaded']))->count()),
            ],
            'readiness' => [
                'complete' => $canComplete,
                'editable' => $canEdit,
                'all_required_uploaded' => $allRequiredUploaded,
            ],
            'comments' => $data['comments'] ?? [],
        ];

        $timer = $deadlineData['timer'] ?? null;

        $timeline = $timelineService->forProcedure(
            $this->tenantId(),
            (int) $procedure->id,
            'compact',
            18
        );

        $publicLink = $service->ensurePublicUploadLink(
    tenantId: $this->tenantId(),
    procedureId: (int) $procedure->id,
    actorId: (int) auth()->id(),
);

return view('portal.procedures.stages.works_evidence', [
    'procedure' => $procedure,
    'snapshot' => $snapshot,
    'stages' => $stages,
    'timer' => $timer,
    'timeline' => $timeline,
    'publicLink' => $publicLink,
]);
    }

  public function uploadDocument(
    Request $request,
    int $procedure,
    string $documentKey,
    WorksEvidenceService $service,
    ProcedureHistoryService $history
) {
    $procedureModel = $this->findProcedureOrFail($procedure);

    $request->validate([
        'file' => ['required', 'file', 'max:30720'],
    ], [
        'file.required' => 'Debes seleccionar un archivo.',
        'file.file'     => 'El archivo enviado no es válido.',
        'file.max'      => 'El archivo excede el tamaño máximo permitido.',
    ]);

    $service->saveStageDocument(
        procedure: $procedureModel,
        documentKey: $documentKey,
        file: $request->file('file'),
        actor: $request->user(),
        history: $history,
    );

    return back()->with('ok', 'Evidencia cargada correctamente.');
}

    public function viewDocument(
        Request $request,
        int $procedure,
        string $documentKey,
        WorksEvidenceService $service
    ) {
        $this->findProcedureOrFail($procedure);

        $attachment = $service->getDocumentAttachmentOrFail(
            $this->tenantId(),
            $procedure,
            $documentKey
        );

        $relativePath = str_replace('\\', '/', (string) $attachment->file_path);
        $relativePath = ltrim($relativePath, '/');
        $relativePath = preg_replace('#^(private/)+#', '', $relativePath);

        $candidatePaths = [
            storage_path('app/private/' . $relativePath),
            storage_path('app/private/private/' . $relativePath),
            storage_path('app/' . $relativePath),
        ];

        $absolutePath = null;
        foreach ($candidatePaths as $candidate) {
            if (is_file($candidate)) {
                $absolutePath = $candidate;
                break;
            }
        }

        abort_unless($absolutePath, 404, 'Archivo físico no encontrado.');

        return response()->file($absolutePath, [
            'Content-Type' => $attachment->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . addslashes($attachment->file_name ?: basename($absolutePath)) . '"',
        ]);
    }

    public function complete(
        Request $request,
        int $procedure,
        WorksEvidenceService $service,
        ProcedureStageResolver $resolver
    ) {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $nextStage = $service->completeStage(
            tenantId: $this->tenantId(),
            procedureId: $procedure,
            actor: $request->user(),
            resolver: $resolver,
            notes: $validated['notes'] ?? null,
        );

        $message = $nextStage
            ? 'Evidencias concluidas. El trámite avanzó a ' . $nextStage->name . '.'
            : 'Evidencias concluidas. El trámite llegó a su etapa final.';

        return redirect()
            ->route($this->routeForStage($nextStage?->stage_key))
            ->with('ok', $message);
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

    private function addBusinessDays(Carbon $date, int $days): Carbon
    {
        $cursor = $date->copy();
        $added = 0;

        while ($added < $days) {
            $cursor->addDay();
            if ($cursor->isWeekday()) {
                $added++;
            }
        }

        return $cursor;
    }

    private function remainingWeekdaysTo(string $dueAt): int
    {
        $today = now()->startOfDay();
        $end = Carbon::parse($dueAt)->startOfDay();

        if ($today->equalTo($end)) {
            return 0;
        }

        $cursor = $today->copy();
        $count = 0;

        if ($today->lt($end)) {
            while ($cursor->lt($end)) {
                $cursor->addDay();
                if ($cursor->isWeekday()) {
                    $count++;
                }
            }

            return $count;
        }

        while ($cursor->gt($end)) {
            if ($cursor->isWeekday()) {
                $count--;
            }
            $cursor->subDay();
        }

        return $count;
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