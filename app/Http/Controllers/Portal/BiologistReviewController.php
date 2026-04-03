<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Services\Timeline\ProcedureTimelineService;
use App\Models\Procedure;
use App\Services\Procedures\ProcedureStageResolver;
use App\Services\History\ProcedureHistoryService;
use App\Services\Attachments\AttachmentStorageService;


class BiologistReviewController extends Controller
{   
    public function __construct(
    private readonly AttachmentStorageService $attachments,
) {
}

    protected function tenantId(): int
    {
        $tenantId = (int) (session('tenant_id') ?: session('current_tenant_id') ?: (auth()->user()->tenant_id ?? 0));
        abort_if($tenantId <= 0, 500, 'No se pudo resolver el tenant actual.');
        return $tenantId;
    }

    protected function biologistPaymentCatalog(): array
{
    return [
        'BIOLOGIST_PAYMENT_1' => 'Pago de derechos',
        'BIOLOGIST_PAYMENT_2' => 'Pago de proveedor',
    ];
}

protected function biologistSupportDocumentMap(): array
{
    return [
        'RIGHTS_CAPTURE_LINE' => [
            'group' => 'rights',
            'group_label' => 'Pago de derechos',
            'label' => 'Archivo A · Línea de captura',
            'accept' => '.pdf',
            'kind' => 'pdf',
        ],
        'RIGHTS_PAYMENT_RECEIPT' => [
            'group' => 'rights',
            'group_label' => 'Pago de derechos',
            'label' => 'Archivo B · Comprobante de pago',
            'accept' => '.pdf',
            'kind' => 'pdf',
        ],
        'PROVIDER_INVOICE_PDF' => [
            'group' => 'provider',
            'group_label' => 'Pago de proveedor',
            'label' => 'Archivo A · Factura PDF',
            'accept' => '.pdf',
            'kind' => 'pdf',
        ],
        'PROVIDER_INVOICE_XML' => [
            'group' => 'provider',
            'group_label' => 'Pago de proveedor',
            'label' => 'Archivo B · XML',
            'accept' => '.xml,text/xml,application/xml',
            'kind' => 'xml',
        ],
        'PROVIDER_PAYMENT_RECEIPT' => [
            'group' => 'provider',
            'group_label' => 'Pago de proveedor',
            'label' => 'Archivo C · Comprobante de pago',
            'accept' => '.pdf',
            'kind' => 'pdf',
        ],
    ];
}

protected function attachmentDocumentTypeFromUpload(\Illuminate\Http\UploadedFile $file): string
{
    $mime = (string) $file->getClientMimeType();

    if (str_starts_with($mime, 'image/')) {
        return 'stage_image';
    }

    if (in_array($mime, ['application/xml', 'text/xml'], true)) {
        return 'stage_xml';
    }

    return 'stage_pdf';
}

    protected function nextOperationalThursday($from = null): Carbon
    {
        $dt = $from ? Carbon::parse($from) : now();
        return $dt->copy()
            ->startOfWeek(Carbon::MONDAY)
            ->addWeek()
            ->addDays(3)
            ->endOfDay();
    }

    protected function procedureBaseQuery(int $tenantId)
    {
        return DB::table('procedures as pr')
            ->join('projects as pj', 'pj.id', '=', 'pr.project_id')
            ->leftJoin('users as applicant', 'applicant.id', '=', 'pj.requested_by')
            ->leftJoin('procedure_types as pt', 'pt.id', '=', 'pr.procedure_type_id')
            ->where('pr.tenant_id', $tenantId);
    }

    protected function loadProcedureOrFail(int $procedureId, int $tenantId)
    {
        $row = $this->procedureBaseQuery($tenantId)
            ->where('pr.id', $procedureId)
            ->select([
                'pr.id',
                'pr.tenant_id',
                'pr.project_id',
                'pr.procedure_type_id',
                'pr.folio',
                'pr.title',
                'pr.status',
                'pr.current_stage_key',
                'pr.biologist_started_at',
                'pr.biologist_due_at',
                'pr.biologist_completed_at',
                'pr.biologist_decision',
                'pr.biologist_decision_notes',
                'pr.biologist_dictamen_attachment_id',
                'pr.created_at',
                'pr.updated_at',
                'pj.name as project_name',
                'pj.code as project_code',
                'applicant.name as applicant_name',
                'applicant.email as applicant_email',
                'pt.name as procedure_type_name',
            ])
            ->first();

        abort_if(!$row, 404, 'El trámite no existe o no pertenece al tenant actual.');

        return $row;
    }

    protected function resolveCurrentStage(int $procedureTypeId, string $stageKey)
    {
        return DB::table('procedure_type_stages')
            ->where('procedure_type_id', $procedureTypeId)
            ->where('stage_key', $stageKey)
            ->first();
    }

  

    protected function currentStageStateId(int $procedureId, int $procedureTypeId, string $stageKey): ?int
    {
        $stage = DB::table('procedure_type_stages')
            ->where('procedure_type_id', $procedureTypeId)
            ->where('stage_key', $stageKey)
            ->first();

        if (!$stage) {
            return null;
        }

        $pss = DB::table('procedure_stage_states')
            ->where('procedure_id', $procedureId)
            ->where('procedure_type_stage_id', $stage->id)
            ->orderByDesc('id')
            ->first();

        return $pss?->id ? (int) $pss->id : null;
    }

    protected function ensureBiologistWindow(object $procedure): object
    {
        if (empty($procedure->biologist_started_at) || empty($procedure->biologist_due_at)) {
            $startedAt = now();
            $dueAt = $this->nextOperationalThursday($startedAt);

            DB::table('procedures')
                ->where('id', $procedure->id)
                ->update([
                    'biologist_started_at' => $startedAt,
                    'biologist_due_at' => $dueAt,
                    'biologist_decision' => $procedure->biologist_decision ?: 'pending',
                    'updated_at' => now(),
                ]);

            $procedure->biologist_started_at = $startedAt;
            $procedure->biologist_due_at = $dueAt;
            $procedure->biologist_decision = $procedure->biologist_decision ?: 'pending';
        }

        return $procedure;
    }

   private function timerData($dueAt): ?array
{
    if (empty($dueAt)) {
        return null;
    }

    $due = \Illuminate\Support\Carbon::parse($dueAt);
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
   

public function index(Request $request)
{
    $tenantId = $this->tenantId();

    $filters = [
        'scope' => strtolower(trim((string) $request->input('scope', 'pending'))),
        'q' => trim((string) $request->input('q', '')),
        'project_id' => (int) $request->input('project_id', 0),
        'procedure_type_id' => (int) $request->input('procedure_type_id', 0),
    ];

    if (!in_array($filters['scope'], ['pending', 'all', 'dictaminados'], true)) {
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

    $query = $this->procedureBaseQuery($tenantId)
        ->leftJoin('procedure_type_stages as cstage', function ($join) {
            $join->on('cstage.procedure_type_id', '=', 'pr.procedure_type_id')
                 ->on('cstage.stage_key', '=', 'pr.current_stage_key');
        })
        ->whereNotNull('pr.biologist_started_at');

    if ($filters['scope'] === 'pending') {
        $query->where('pr.current_stage_key', 'biologist_review');
    } elseif ($filters['scope'] === 'dictaminados') {
        $query->where('pr.current_stage_key', '<>', 'biologist_review');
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

    $query->select([
        'pr.id',
        'pr.project_id',
        'pr.procedure_type_id',
        'pr.folio',
        'pr.title',
        'pr.status',
        'pr.current_stage_key',
        'pr.biologist_started_at',
        'pr.biologist_due_at',
        'pr.biologist_completed_at',
        'pr.biologist_decision',
        'pr.biologist_decision_notes',
        'pr.biologist_dictamen_attachment_id',
        'pr.updated_at',
        'pj.name as project_name',
        'pj.code as project_code',
        'applicant.name as applicant_name',
        'pt.name as procedure_type_name',
        'cstage.name as current_stage_name',
    ]);

    $query->selectSub(function ($sub) {
        $sub->from('procedure_payments as pp')
            ->selectRaw('COUNT(*)')
            ->whereColumn('pp.procedure_id', 'pr.id');
    }, 'payments_count');

    $query->orderByRaw("COALESCE(pj.name, 'Sin proyecto') asc");
    $query->orderByRaw("
        CASE
            WHEN pr.current_stage_key = 'biologist_review' THEN 0
            WHEN pr.biologist_decision = 'approved' THEN 1
            WHEN pr.biologist_decision = 'rejected' THEN 2
            ELSE 3
        END
    ");
    $query->orderByRaw("
        CASE
            WHEN pr.current_stage_key = 'biologist_review'
                 AND pr.biologist_due_at IS NOT NULL
                 AND pr.biologist_due_at < NOW() THEN 0
            WHEN pr.current_stage_key = 'biologist_review'
                 AND pr.biologist_due_at IS NOT NULL THEN 1
            ELSE 2
        END
    ");
    $query->orderBy('pr.biologist_due_at');
    $query->orderByDesc('pr.biologist_completed_at');
    $query->orderByDesc('pr.updated_at');

    $items = $query
        ->paginate(18)
        ->withQueryString();

    $items->getCollection()->transform(function ($row) {
        if (
            $row->current_stage_key === 'biologist_review'
            && (empty($row->biologist_started_at) || empty($row->biologist_due_at))
        ) {
            $startedAt = now();
            $dueAt = $this->nextOperationalThursday($startedAt);

            DB::table('procedures')
                ->where('id', $row->id)
                ->update([
                    'biologist_started_at' => $startedAt,
                    'biologist_due_at'     => $dueAt,
                    'biologist_decision'   => $row->biologist_decision ?: 'pending',
                    'updated_at'           => now(),
                ]);

            $row->biologist_started_at = $startedAt;
            $row->biologist_due_at = $dueAt;
            $row->biologist_decision = $row->biologist_decision ?: 'pending';
        }

        $row->timer = $row->current_stage_key === 'biologist_review'
            ? $this->timerData($row->biologist_due_at)
            : null;

        if ($row->current_stage_key === 'biologist_review') {
            $row->biologist_stage_badge = [
                'key' => 'review_pending',
                'label' => 'En revisión biológica',
                'class' => 'bg-blue-lt text-blue',
            ];
        } elseif ($row->biologist_decision === 'approved') {
            $row->biologist_stage_badge = [
                'key' => 'dictamen_approved',
                'label' => 'Dictamen aprobado',
                'class' => 'bg-green-lt text-green',
            ];
        } elseif ($row->biologist_decision === 'rejected') {
            $row->biologist_stage_badge = [
                'key' => 'dictamen_rejected',
                'label' => 'Dictamen rechazado',
                'class' => 'bg-red-lt text-red',
            ];
        } else {
            $row->biologist_stage_badge = [
                'key' => 'dictamen_tracking',
                'label' => 'Seguimiento',
                'class' => 'bg-secondary-lt text-secondary',
            ];
        }

        $row->current_stage_label = $row->current_stage_name
            ?: Str::headline(str_replace('_', ' ', (string) $row->current_stage_key));

        return $row;
    });

    $stateOrder = [
        'review_pending',
        'dictamen_approved',
        'dictamen_rejected',
        'dictamen_tracking',
    ];

    $groupedItems = $items->getCollection()
        ->groupBy(function ($row) {
            return $row->project_name ?: 'Sin proyecto';
        })
        ->map(function ($projectItems) use ($stateOrder) {
            $byState = $projectItems->groupBy(function ($row) {
                return $row->biologist_stage_badge['key'] ?? 'dictamen_tracking';
            });

            return collect($stateOrder)
                ->filter(fn ($stateKey) => $byState->has($stateKey))
                ->mapWithKeys(fn ($stateKey) => [$stateKey => $byState->get($stateKey)]);
        });

    return view('portal.biologist.index', [
        'items' => $items,
        'filters' => $filters,
        'groupedItems' => $groupedItems,
        'projectsFilter' => $projectsFilter,
        'procedureTypesFilter' => $procedureTypesFilter,
    ]);
}


    public function show(int $procedure)
{
    $tenantId = $this->tenantId();

    $procedure = $this->ensureBiologistWindow(
        $this->loadProcedureOrFail($procedure, $tenantId)
    );

    $currentStage = $this->resolveCurrentStage(
        (int) $procedure->procedure_type_id,
        (string) $procedure->current_stage_key
    );

    $timer = $this->timerData($procedure->biologist_due_at);

    $paymentCatalog = $this->biologistPaymentCatalog();
    $supportDocumentMap = $this->biologistSupportDocumentMap();

    $payments = DB::table('procedure_payments as pp')
        ->leftJoin('users as u', 'u.id', '=', 'pp.recorded_by')
        ->where('pp.procedure_id', $procedure->id)
        ->orderByDesc('pp.recorded_at')
        ->orderByDesc('pp.id')
        ->select([
            'pp.*',
            'u.name as recorded_by_name',
        ])
        ->get()
        ->map(function ($p) use ($paymentCatalog) {
            $p->display_label = $paymentCatalog[$p->payment_key] ?? $p->label;
            return $p;
        });

    $supportDocuments = collect();
    if ($currentStage) {
        $docKeys = array_keys($supportDocumentMap);

        $supportDocuments = DB::table('attachments')
            ->where('tenant_id', $tenantId)
            ->where('procedure_id', $procedure->id)
            ->where('scope_type', 'stage')
            ->whereIn('document_key', $docKeys)
            ->orderByDesc('id')
            ->get()
            ->groupBy('document_key')
            ->map(fn ($items) => $items->first());
    }

    $groupedSupportDocuments = [
        'rights' => [
            'title' => 'Pago de derechos',
            'payment_key' => 'BIOLOGIST_PAYMENT_1',
            'items' => [
                'RIGHTS_CAPTURE_LINE',
                'RIGHTS_PAYMENT_RECEIPT',
            ],
        ],
        'provider' => [
            'title' => 'Pago de proveedor',
            'payment_key' => 'BIOLOGIST_PAYMENT_2',
            'items' => [
                'PROVIDER_INVOICE_PDF',
                'PROVIDER_INVOICE_XML',
                'PROVIDER_PAYMENT_RECEIPT',
            ],
        ],
    ];

    $dictamen = null;
    if (!empty($procedure->biologist_dictamen_attachment_id)) {
        $dictamen = DB::table('attachments')
            ->where('id', $procedure->biologist_dictamen_attachment_id)
            ->where('tenant_id', $tenantId)
            ->first();
    }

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

    return view('portal.biologist.show', [
    'procedure' => $procedure,
    'currentStage' => $currentStage,
    'timer' => $timer,
    'payments' => $payments,
    'paymentCatalog' => $paymentCatalog,
    'supportDocumentMap' => $supportDocumentMap,
    'supportDocuments' => $supportDocuments,
    'groupedSupportDocuments' => $groupedSupportDocuments,
    'dictamen' => $dictamen,
    'stages' => $stages,
    'timeline' => $timeline,
]);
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




   public function storePayment(
    Request $request,
    int $procedure,
    ProcedureHistoryService $history
) {
    $tenantId = $this->tenantId();
    $actor = $request->user();

    $procedure = $this->loadProcedureOrFail($procedure, $tenantId);
    abort_if($procedure->current_stage_key !== 'biologist_review', 422, 'Este trámite no está en revisión biológica.');

    $data = $request->validate([
        'payment_key' => ['nullable', 'string', 'max:80'],
        'label' => ['required', 'string', 'max:180'],
        'amount' => ['nullable', 'numeric', 'min:0'],
        'recorded_at' => ['required', 'date'],
        'notes' => ['nullable', 'string'],
    ]);

    $paymentId = DB::table('procedure_payments')->insertGetId([
        'procedure_id' => $procedure->id,
        'procedure_stage_state_id' => $this->currentStageStateId($procedure->id, $procedure->procedure_type_id, 'biologist_review'),
        'payment_key' => $data['payment_key'] ?: null,
        'label' => $data['label'],
        'status' => 'recorded',
        'amount' => $data['amount'] !== null ? $data['amount'] : null,
        'currency' => 'MXN',
        'recorded_by' => auth()->id(),
        'recorded_at' => Carbon::parse($data['recorded_at']),
        'notes' => $data['notes'] ?? null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $history->record(
        procedureId: (int) $procedure->id,
        event: 'biologist_payment_recorded',
        data: [
            'title' => 'Pago registrado en revisión biológica',
            'notes' => $data['label'] . ($data['amount'] !== null ? ' · $' . number_format((float) $data['amount'], 2) : ''),
            'from_stage_key' => $procedure->current_stage_key,
            'to_stage_key' => $procedure->current_stage_key,
            'status_from' => $procedure->status,
            'status_to' => $procedure->status,
            'actor_role' => 'manager',
            'meta' => [
                'payment_id' => (int) $paymentId,
                'payment_key' => $data['payment_key'] ?? null,
                'label' => $data['label'],
                'amount' => $data['amount'] ?? null,
                'recorded_at' => Carbon::parse($data['recorded_at'])->toDateTimeString(),
            ],
        ],
        actor: $actor
    );

    return back()->with('ok', 'Pago registrado correctamente.');
}

public function uploadDictamen(
    Request $request,
    int $procedure,
    ProcedureHistoryService $history
) {
    $tenantId = $this->tenantId();
    $actor = $request->user();
    $userId = (int) auth()->id();

    $procedure = $this->loadProcedureOrFail($procedure, $tenantId);
    abort_if($procedure->current_stage_key !== 'biologist_review', 422, 'Este trámite no está en revisión biológica.');

    $request->validate([
        'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
    ]);

    $file = $request->file('file');
    $stageStateId = $this->currentStageStateId(
        (int) $procedure->id,
        (int) $procedure->procedure_type_id,
        'biologist_review'
    );

    $stored = null;

    DB::transaction(function () use ($tenantId, $userId, $procedure, $file, $stageStateId, &$stored) {
        $stored = $this->attachments->storeAttachment(
            tenantId: $tenantId,
            projectId: (int) $procedure->project_id,
            procedureId: (int) $procedure->id,
            procedureStageStateId: $stageStateId,
            procedureRequirementId: null,
            requirementDefinitionId: null,
            uploadedBy: $userId,
            ownerUserId: $userId,
            file: $file,
            directory: 'tenant_' . $tenantId . '/procedures/' . $procedure->id . '/biologist',
            documentKey: 'BIOLOGIST_DICTAMEN',
            documentType: 'biologist_dictamen',
            scopeType: 'stage',
            disk: 'local',
            visibility: 'private',
        );

        DB::table('procedures')
            ->where('id', $procedure->id)
            ->update([
                'biologist_dictamen_attachment_id' => $stored->id,
                'updated_at' => now(),
            ]);
    });

    $history->record(
        procedureId: (int) $procedure->id,
        event: 'biologist_dictamen_uploaded',
        data: [
            'title' => 'Dictamen biológico cargado',
            'notes' => 'Se cargó o reemplazó el dictamen de la fase biológica.',
            'from_stage_key' => 'biologist_review',
            'to_stage_key' => 'biologist_review',
            'status_from' => $procedure->status,
            'status_to' => $procedure->status,
            'attachment_id' => (int) $stored->id,
            'actor_role' => 'manager',
            'meta' => [
                'document_key' => 'BIOLOGIST_DICTAMEN',
                'file_name' => $stored->fileName,
                'original_name' => $stored->originalName ?: $stored->fileName,
            ],
        ],
        actor: $actor
    );

    return back()->with('ok', 'Dictamen cargado correctamente.');
}

protected function findProcedureModelOrFail(int $procedureId, int $tenantId): Procedure
{
    return Procedure::query()
        ->where('tenant_id', $tenantId)
        ->findOrFail($procedureId);
}

public function approve(
    Request $request,
    int $procedure,
    ProcedureStageResolver $resolver
) {
    $tenantId = $this->tenantId();

    $row = $this->loadProcedureOrFail($procedure, $tenantId);

    abort_if($row->current_stage_key !== 'biologist_review', 422, 'Este trámite no está en revisión biológica.');
    abort_if(empty($row->biologist_dictamen_attachment_id), 422, 'Debes cargar el dictamen antes de aprobar.');

    $data = $request->validate([
        'notes' => ['nullable', 'string'],
    ]);

    DB::table('procedures')
        ->where('id', $row->id)
        ->update([
            'biologist_completed_at'   => now(),
            'biologist_decision'       => 'approved',
            'biologist_decision_notes' => $data['notes'] ?? null,
            'updated_at'               => now(),
        ]);

    $procedureModel = $this->findProcedureModelOrFail((int) $row->id, $tenantId);

    $nextStage = $resolver->transitionToNext(
        procedure: $procedureModel,
        actor: $request->user(),
        notes: $data['notes'] ?? 'El trámite avanzó a la siguiente fase.',
        event: 'biologist_review_approved',
        title: 'Dictamen aprobado',
        statusTo: 'in_review'
    );

    return redirect()
        ->route($this->routeForStage($nextStage?->stage_key))
        ->with('ok', 'Dictamen aprobado y trámite avanzado a la siguiente fase.');
}




   public function reject(
    Request $request,
    int $procedure,
    ProcedureHistoryService $history
) {
    $tenantId = $this->tenantId();
    $actor = $request->user();

    $procedure = $this->loadProcedureOrFail($procedure, $tenantId);
    abort_if($procedure->current_stage_key !== 'biologist_review', 422, 'Este trámite no está en revisión biológica.');

    $data = $request->validate([
        'notes' => ['required', 'string'],
    ], [
        'notes.required' => 'Debes capturar el motivo del rechazo.',
    ]);

    $currentStage = $this->resolveCurrentStage($procedure->procedure_type_id, $procedure->current_stage_key);
    $returnStageKey = $currentStage?->reject_to_stage_key ?: 'requirements_upload';

    DB::table('procedures')
        ->where('id', $procedure->id)
        ->update([
            'biologist_completed_at' => now(),
            'biologist_decision' => 'rejected',
            'biologist_decision_notes' => $data['notes'],
            'current_stage_key' => $returnStageKey,
            'status' => 'returned',
            'updated_at' => now(),
        ]);

    $history->record(
        procedureId: (int) $procedure->id,
        event: 'biologist_review_rejected',
        data: [
            'title' => 'Dictamen rechazado',
            'notes' => $data['notes'],
            'from_stage_key' => 'biologist_review',
            'to_stage_key' => $returnStageKey,
            'status_from' => $procedure->status,
            'status_to' => 'returned',
            'actor_role' => 'manager',
            'meta' => [
                'biologist_decision' => 'rejected',
            ],
        ],
        actor: $actor
    );

    return redirect()
        ->route('portal.biologist.show', ['procedure' => $procedure->id])
        ->with('warning', 'Dictamen rechazado. El trámite regresó a corrección.');
}

public function uploadSupportDocument(
    Request $request,
    int $procedure,
    ProcedureHistoryService $history
) {
    $tenantId = $this->tenantId();
    $actor = $request->user();
    $userId = (int) auth()->id();

    $procedure = $this->loadProcedureOrFail($procedure, $tenantId);
    abort_if($procedure->current_stage_key !== 'biologist_review', 422, 'Este trámite no está en revisión biológica.');

    $docMap = $this->biologistSupportDocumentMap();

    $data = $request->validate([
        'document_key' => ['required', 'string', Rule::in(array_keys($docMap))],
        'file' => ['required', 'file', 'max:10240'],
    ]);

    $cfg = $docMap[$data['document_key']];
    $file = $request->file('file');
    $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');

    if ($cfg['kind'] === 'pdf' && $ext !== 'pdf') {
        return back()->withErrors(['file' => 'Este documento debe subirse en PDF.'])->withInput();
    }

    if ($cfg['kind'] === 'xml' && $ext !== 'xml') {
        return back()->withErrors(['file' => 'Este documento debe subirse en XML.'])->withInput();
    }

    $stageStateId = $this->currentStageStateId(
        (int) $procedure->id,
        (int) $procedure->procedure_type_id,
        'biologist_review'
    );

    $stored = null;

    DB::transaction(function () use ($tenantId, $userId, $procedure, $file, $data, $stageStateId, &$stored) {
        $stored = $this->attachments->storeAttachment(
            tenantId: $tenantId,
            projectId: (int) $procedure->project_id,
            procedureId: (int) $procedure->id,
            procedureStageStateId: $stageStateId,
            procedureRequirementId: null,
            requirementDefinitionId: null,
            uploadedBy: $userId,
            ownerUserId: $userId,
            file: $file,
            directory: 'tenant_' . $tenantId . '/procedures/' . $procedure->id . '/stages/biologist_review',
            documentKey: (string) $data['document_key'],
            documentType: $this->attachmentDocumentTypeFromUpload($file),
            scopeType: 'stage',
            disk: 'local',
            visibility: 'private',
        );
    });

    $history->record(
        procedureId: (int) $procedure->id,
        event: 'biologist_support_document_uploaded',
        data: [
            'title' => 'Documento complementario cargado',
            'notes' => 'Se cargó o reemplazó un documento complementario de la revisión biológica.',
            'from_stage_key' => 'biologist_review',
            'to_stage_key' => 'biologist_review',
            'status_from' => $procedure->status,
            'status_to' => $procedure->status,
            'attachment_id' => (int) $stored->id,
            'actor_role' => 'manager',
            'meta' => [
                'document_key' => $data['document_key'],
                'group' => $cfg['group'] ?? null,
                'group_label' => $cfg['group_label'] ?? null,
                'label' => $cfg['label'] ?? null,
                'file_name' => $stored->fileName,
                'original_name' => $stored->originalName ?: $stored->fileName,
            ],
        ],
        actor: $actor
    );

    return back()->with('ok', 'Documento complementario cargado correctamente.');
}



}