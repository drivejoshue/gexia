<?php

namespace App\Services\Procedures;

use App\Models\Attachment;
use App\Models\Procedure;
use App\Services\Procedures\ProcedureStageResolver;
use Illuminate\Support\Facades\Storage;
use App\Models\ProcedureStageState;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Services\History\ProcedureHistoryService;
use App\Services\Attachments\AttachmentStorageService;
use App\Services\Attachments\Data\StoredAttachmentData;


class FilingAndPaymentService
{
    public const STAGE_KEY = 'filing_and_payment';

    public const TOTAL_BUSINESS_DAYS = 60;
    public const PUBLICATIONS_BUSINESS_DAYS = 5;

   public const DOCUMENTS = [
    'PRESENTACION'  => 'Escrito de presentación',
    'ORDEN_PAGO'    => 'Orden de pago',
    'ACUSE_INGRESO' => 'Acuse de ingreso / presentación',
];

public function __construct(
    private readonly AttachmentStorageService $attachments,
) {
}

public const BIOLOGIST_INVOICE_DOCUMENT_KEY = 'BIOLOGIST_INVOICE';

public function getStageSnapshot(Procedure $procedure): array
{
    $stageState = $this->ensureStageBootstrapped($procedure);

    $documents = [];
    foreach (self::DOCUMENTS as $key => $label) {
        $attachment = $this->findLatestStageAttachment($procedure, $stageState, $key);

        $documents[$key] = [
            'key'         => $key,
            'label'       => $label,
            'uploaded'    => (bool) $attachment,
            'attachment'  => $attachment,
            'uploaded_at' => $attachment?->created_at,
        ];
    }

    return [
        'stage_state' => $stageState,
        'deadlines'   => [],
        'documents'   => $documents,
        'invoice'     => $this->getBiologistInvoiceSummary($procedure, $stageState),
        'readiness'   => [
            'filing_block_complete' =>
                $documents['PRESENTACION']['uploaded']
                && $documents['ORDEN_PAGO']['uploaded']
                && $documents['ACUSE_INGRESO']['uploaded'],
        ],
    ];
}

    public function ensureStageBootstrapped(Procedure $procedure): ProcedureStageState
    {
        $stageState = $this->getOrCreateStageState($procedure);

        $startedAt = $stageState->started_at
            ? Carbon::parse($stageState->started_at)
            : $this->inferStageStartedAt($procedure);

        $publicationDueAt = $this->addBusinessDays($startedAt, self::PUBLICATIONS_BUSINESS_DAYS)->endOfDay();
        $resolutionDueAt = $this->addBusinessDays($startedAt, self::TOTAL_BUSINESS_DAYS)->endOfDay();

        $meta = $this->normalizeMeta($stageState->meta ?? null);
        $meta['publication_due_at'] = $meta['publication_due_at'] ?? $publicationDueAt->toDateTimeString();
        $meta['resolution_due_at'] = $meta['resolution_due_at'] ?? $resolutionDueAt->toDateTimeString();
        $meta['publications_completed_at'] = $meta['publications_completed_at'] ?? null;
        $meta['resolution_uploaded_at'] = $meta['resolution_uploaded_at'] ?? null;

        $dirty = false;

        if (!$stageState->started_at) {
            $stageState->started_at = $startedAt;
            $dirty = true;
        }

        if (!$stageState->due_at) {
            $stageState->due_at = $resolutionDueAt;
            $dirty = true;
        }

        if ((int) $stageState->sla_days !== self::TOTAL_BUSINESS_DAYS) {
            $stageState->sla_days = self::TOTAL_BUSINESS_DAYS;
            $dirty = true;
        }

        if (!(bool) $stageState->use_business_days) {
            $stageState->use_business_days = 1;
            $dirty = true;
        }

        if ($procedure->current_stage_key === self::STAGE_KEY) {
            if ($stageState->status !== 'active') {
                $stageState->status = 'active';
                $dirty = true;
            }
            if (!(bool) $stageState->is_current) {
                $stageState->is_current = 1;
                $dirty = true;
            }
        }

        if ($this->normalizeMeta($stageState->meta ?? null) !== $meta) {
            $stageState->meta = $meta;
            $dirty = true;
        }

        if ($dirty) {
            $stageState->save();
        }

        return $stageState->fresh();
    }

 public function saveBiologistInvoiceStatus(
    Procedure $procedure,
    string $uiStatus,
    ?string $notes,
    User $actor,
      ProcedureHistoryService $history
): ProcedureStageState {
    return DB::transaction(function () use ($procedure, $uiStatus, $notes, $actor) {
        $stageState = $this->ensureStageBootstrapped($procedure);

        $meta = $this->normalizeMeta($stageState->meta ?? null);
        $meta['biologist_invoice_status'] = $uiStatus === 'paid' ? 'paid' : 'pending';
        $meta['biologist_invoice_notes'] = $this->cleanText($notes);

        $stageState->meta = $meta;
        $stageState->save();

        $this->writeHistory(
            $procedure,
            'biologist_invoice_status_updated',
            $uiStatus === 'paid'
                ? 'Factura del biólogo marcada como pagada'
                : 'Factura del biólogo marcada como pendiente',
            $meta['biologist_invoice_notes'],
            $actor,
            [
                'invoice_status' => $meta['biologist_invoice_status'],
                'document_key'   => self::BIOLOGIST_INVOICE_DOCUMENT_KEY,
            ]
        );

        return $stageState->fresh();
    });
}


public function saveStageDocument(
    Procedure $procedure,
    string $documentKey,
    UploadedFile $file,
    User $actor,
    ProcedureHistoryService $history
): Attachment {
    $allowedDocuments = self::DOCUMENTS + [
        self::BIOLOGIST_INVOICE_DOCUMENT_KEY => 'Factura del biólogo',
    ];

    if (!array_key_exists($documentKey, $allowedDocuments)) {
        throw ValidationException::withMessages([
            'document_key' => 'Documento de etapa no válido.',
        ]);
    }

    if (strtolower($file->getClientOriginalExtension()) !== 'pdf') {
        throw ValidationException::withMessages([
            'file' => 'Solo se permiten archivos PDF.',
        ]);
    }

    return DB::transaction(function () use (
        $procedure,
        $documentKey,
        $file,
        $actor,
        $allowedDocuments,
        $history
    ) {
        $stageState = $this->ensureStageBootstrapped($procedure);

        $stored = $this->attachments->storeStageDocument(
            tenantId: (int) $procedure->tenant_id,
            projectId: (int) $procedure->project_id,
            procedureId: (int) $procedure->id,
            procedureStageStateId: (int) $stageState->id,
            uploadedBy: (int) $actor->id,
            ownerUserId: (int) $actor->id,
            file: $file,
            stageKey: self::STAGE_KEY,
            documentKey: $documentKey,
            documentType: 'stage_pdf',
            scopeType: 'stage',
            disk: 'local',
            visibility: 'private',
        );

        $attachment = Attachment::query()->findOrFail($stored->id);

        $this->refreshStageMetaFromDocuments($procedure, $stageState);

        $history->record(
            procedureId: (int) $procedure->id,
            event: 'stage_document_uploaded',
            data: [
                'title' => $allowedDocuments[$documentKey] . ' cargado',
                'notes' => 'Se cargó o reemplazó el documento de etapa.',
                'to_stage_key' => self::STAGE_KEY,
                'attachment_id' => (int) $attachment->id,
                'actor_role' => 'manager',
                'meta' => [
                    'stage_key' => self::STAGE_KEY,
                    'document_key' => $documentKey,
                    'attachment_id' => (int) $attachment->id,
                    'file_name' => $attachment->file_name,
                ],
            ],
            actor: $actor
        );

        return $attachment;
    });
}



    protected function getOrCreateStageState(Procedure $procedure): ProcedureStageState
    {
        $stageState = ProcedureStageState::query()
            ->where('procedure_id', $procedure->id)
            ->where('stage_key', self::STAGE_KEY)
            ->orderByDesc('current_cycle')
            ->first();

        if ($stageState) {
            return $stageState;
        }

        $typeStage = DB::table('procedure_type_stages')
            ->where('procedure_type_id', $procedure->procedure_type_id)
            ->where('stage_key', self::STAGE_KEY)
            ->first([
                'id',
                'stage_key',
                'name',
                'sort_order',
                'responsible_role_id',
                'sla_days',
                'use_business_days',
            ]);

        if (!$typeStage) {
            throw ValidationException::withMessages([
                'stage' => "El trámite no tiene configurada la etapa '".self::STAGE_KEY."'.",
            ]);
        }

        return ProcedureStageState::query()->create([
            'procedure_id'            => $procedure->id,
            'procedure_type_stage_id' => $typeStage->id,
            'stage_key'               => $typeStage->stage_key,
            'stage_name'              => $typeStage->name,
            'sort_order'              => (int) $typeStage->sort_order,
            'responsible_role_id'     => $typeStage->responsible_role_id,
            'status'                  => $procedure->current_stage_key === self::STAGE_KEY ? 'active' : 'pending',
            'sla_days'                => $typeStage->sla_days ?: self::TOTAL_BUSINESS_DAYS,
            'use_business_days'       => 1,
            'due_at'                  => null,
            'started_at'              => null,
            'completed_at'            => null,
            'rejected_at'             => null,
            'rejected_reason'         => null,
            'current_cycle'           => 1,
            'is_current'              => $procedure->current_stage_key === self::STAGE_KEY ? 1 : 0,
            'meta'                    => null,
        ]);
    }

    protected function refreshStageMetaFromDocuments(
        Procedure $procedure,
        ProcedureStageState $stageState
    ): ProcedureStageState {
        $meta = $this->normalizeMeta($stageState->meta ?? null);

        $pub1 = $this->findLatestStageAttachment($procedure, $stageState, 'PUBLICACION_1');
        $pub2 = $this->findLatestStageAttachment($procedure, $stageState, 'PUBLICACION_2');
        $acusePub = $this->findLatestStageAttachment($procedure, $stageState, 'ACUSE_ENTREGA_PUBLICACION');
        $resolutivo = $this->findLatestStageAttachment($procedure, $stageState, 'RESOLUTIVO');

        if ($pub1 && $pub2 && $acusePub) {
            $latest = collect([$pub1, $pub2, $acusePub])
                ->sortByDesc(fn ($a) => $a->created_at)
                ->first();

            $meta['publications_completed_at'] = optional($latest?->created_at)->toDateTimeString();
        }

        if ($resolutivo) {
            $meta['resolution_uploaded_at'] = optional($resolutivo->created_at)->toDateTimeString();
        }

        $stageState->meta = $meta;
        $stageState->save();

        return $stageState->fresh();
    }

    protected function findLatestStageAttachment(
        Procedure $procedure,
        ProcedureStageState $stageState,
        string $documentKey
    ): ?Attachment {
        return Attachment::query()
            ->where('tenant_id', $procedure->tenant_id)
            ->where('procedure_id', $procedure->id)
            ->where('procedure_stage_state_id', $stageState->id)
            ->where('scope_type', 'stage')
            ->where('document_key', $documentKey)
            ->latest('id')
            ->first();
    }

 protected function getBiologistInvoiceSummary(Procedure $procedure, ProcedureStageState $stageState): array
{
    $meta = $this->normalizeMeta($stageState->meta ?? null);

    $attachment = $this->findLatestStageAttachment(
        $procedure,
        $stageState,
        self::BIOLOGIST_INVOICE_DOCUMENT_KEY
    );

    $status = ($meta['biologist_invoice_status'] ?? 'pending') === 'paid' ? 'paid' : 'pending';

    return [
        'uploaded'      => (bool) $attachment,
        'attachment'    => $attachment,
        'uploaded_at'   => $attachment?->created_at,
        'status'        => $status,
        'status_label'  => $status === 'paid' ? 'Pagada' : 'Pendiente',
        'badge_class'   => $status === 'paid' ? 'bg-success-lt text-success' : 'bg-warning-lt text-warning',
        'notes'         => $meta['biologist_invoice_notes'] ?? null,
    ];
}

   protected function ensureBiologistInvoicePayment(Procedure $procedure, ?User $actor = null): object
{
    $existing = DB::table('procedure_payments')
        ->where('procedure_id', $procedure->id)
        ->whereIn('payment_key', self::BIOLOGIST_PAYMENT_KEYS)
        ->orderByDesc('id')
        ->first();

    if ($existing) {
        return $existing;
    }

    $biologistState = DB::table('procedure_stage_states')
        ->where('procedure_id', $procedure->id)
        ->where('stage_key', 'biologist_review')
        ->orderByDesc('current_cycle')
        ->first(['id']);

    $id = DB::table('procedure_payments')->insertGetId([
        'procedure_id'             => $procedure->id,
        'procedure_stage_state_id' => $biologistState?->id,
        'payment_key'              => 'BIOLOGIST_INVOICE',
        'label'                    => 'Factura del biólogo',
        'status'                   => 'pending',
        'amount'                   => null,
        'currency'                 => 'MXN',
        'recorded_by'              => $actor?->id,
        'recorded_at'              => now(),
        'notes'                    => null,
        'created_at'               => now(),
        'updated_at'               => now(),
    ]);

    return DB::table('procedure_payments')->where('id', $id)->first();
}

   protected function inferStageStartedAt(Procedure $procedure): Carbon
{
    $history = DB::table('procedure_histories')
        ->where('procedure_id', $procedure->id)
        ->where('to_stage_key', self::STAGE_KEY)
        ->orderByDesc('occurred_at')
        ->first(['occurred_at']);

    if (!empty($history?->occurred_at)) {
        return Carbon::parse($history->occurred_at);
    }

    return now();
}

    protected function addBusinessDays(Carbon $from, int $days): Carbon
    {
        $date = $from->copy();
        $added = 0;

        while ($added < $days) {
            $date->addDay();

            if (!$date->isWeekend()) {
                $added++;
            }
        }

        return $date;
    }

    protected function businessDaysRemaining(Carbon $from, Carbon $to): int
    {
        $start = $from->copy()->startOfDay();
        $end = $to->copy()->startOfDay();

        if ($start->gt($end)) {
            return 0;
        }

        $count = 0;
        while ($start->lte($end)) {
            if (!$start->isWeekend()) {
                $count++;
            }
            $start->addDay();
        }

        return max(0, $count - 1);
    }



    protected function cleanText(?string $value): ?string
    {
        $value = trim((string) $value);
        return $value !== '' ? $value : null;
    }

    protected function normalizeMeta(mixed $meta): array
    {
        if (is_array($meta)) {
            return $meta;
        }

        if (is_string($meta) && trim($meta) !== '') {
            $decoded = json_decode($meta, true);
            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

public function completeStage(
    Procedure $procedure,
    User $actor,
    ProcedureStageResolver $resolver,
    ?string $notes = null
): ?object {
    return DB::transaction(function () use ($procedure, $actor, $resolver, $notes) {
        $this->ensureStageBootstrapped($procedure);
        $snapshot = $this->getStageSnapshot($procedure);

        if (empty($snapshot['readiness']['filing_block_complete'])) {
            throw ValidationException::withMessages([
                'stage' => 'Aún faltan documentos para concluir la fase de presentación / pago / acuse.',
            ]);
        }

        $procedure->refresh();

        return $resolver->transitionToNext(
            procedure: $procedure,
            actor: $actor,
            notes: $notes ?: 'Se completaron presentación, orden de pago y acuse de ingreso.',
            event: 'stage_completed',
            title: 'Fase de presentación / pago / acuse concluida',
            statusTo: 'in_review'
        );
    });
}
}