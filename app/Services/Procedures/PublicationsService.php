<?php

namespace App\Services\Procedures;

use App\Models\Attachment;
use App\Models\Procedure;
use App\Models\ProcedureStageState;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Services\Procedures\ProcedureStageResolver;
use App\Services\History\ProcedureHistoryService;
use App\Services\Attachments\AttachmentStorageService;




class PublicationsService
{
    public const STAGE_KEY = 'publications';
    public const BUSINESS_DAYS = 5;

    public const DOCUMENTS = [
        'PUBLICACION_1'             => 'Publicación de periódico 1',
        'PUBLICACION_2'             => 'Publicación de periódico 2',
        'ACUSE_ENTREGA_PUBLICACION' => 'Acuse de entrega de publicaciones',
    ];

    public function __construct(
    private readonly AttachmentStorageService $attachments,
) {
}

public function getStageSnapshot(Procedure $procedure): array
{
    $stageState = $this->ensureStageBootstrapped($procedure);

    $documents = [];
    foreach (self::DOCUMENTS as $key => $label) {
        $attachment = $this->findLatestStageAttachment($procedure, $stageState, $key);

        $documents[$key] = [
            'key'          => $key,
            'label'        => $label,
            'uploaded'     => (bool) $attachment,
            'attachment'   => $attachment,
            'uploaded_at'  => $attachment?->created_at,

            'upload_url'   => route('portal.procedures.publications.document.upload', [
                'procedure'   => $procedure->id,
                'documentKey' => $key,
            ]),

            'view_url'     => $attachment
                ? route('portal.attachments.view', [
                    'attachment' => $attachment->id,
                ])
                : null,

            'download_url' => $attachment
                ? route('portal.attachments.download', [
                    'attachment' => $attachment->id,
                ])
                : null,
        ];
    }

    $allRequiredUploaded =
        !empty($documents['PUBLICACION_1']['uploaded']) &&
        !empty($documents['PUBLICACION_2']['uploaded']) &&
        !empty($documents['ACUSE_ENTREGA_PUBLICACION']['uploaded']);

    return [
        'stage_state' => $stageState,
        'deadlines' => [
            'due_at' => $stageState->due_at ? Carbon::parse($stageState->due_at) : null,
            'remaining_business_days' => $stageState->due_at
                ? $this->businessDaysRemaining(now(), Carbon::parse($stageState->due_at))
                : null,
        ],
        'documents' => $documents,
        'readiness' => [
            'complete' => $allRequiredUploaded,
            'editable' => $procedure->current_stage_key === 'publications'
                && (($stageState->status ?? null) !== 'completed'),
            'all_required_uploaded' => $allRequiredUploaded,
        ],
        'comments' => [],
    ];
}




    public function ensureStageBootstrapped(Procedure $procedure): ProcedureStageState
    {
        $stageState = $this->getOrCreateStageState($procedure);

        $startedAt = $stageState->started_at
            ? Carbon::parse($stageState->started_at)
            : $this->inferStageStartedAt($procedure);

        $dueAt = $this->addBusinessDays($startedAt, self::BUSINESS_DAYS)->endOfDay();

        $dirty = false;

        if (!$stageState->started_at) {
            $stageState->started_at = $startedAt;
            $dirty = true;
        }

        if (!$stageState->due_at) {
            $stageState->due_at = $dueAt;
            $dirty = true;
        }

        if ((int) $stageState->sla_days !== self::BUSINESS_DAYS) {
            $stageState->sla_days = self::BUSINESS_DAYS;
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

        if ($dirty) {
            $stageState->save();
        }

        return $stageState->fresh();
    }

public function saveStageDocument(
    Procedure $procedure,
    string $documentKey,
    UploadedFile $file,
    User $actor,
    ProcedureHistoryService $history
): Attachment {
    $stageState = $this->ensureStageBootstrapped($procedure);

    if (!array_key_exists($documentKey, self::DOCUMENTS)) {
        throw ValidationException::withMessages([
            'document_key' => 'Documento de publicaciones no válido.',
        ]);
    }

    if ($procedure->current_stage_key !== self::STAGE_KEY || ($stageState->status ?? null) === 'completed') {
        abort(422, 'La fase de publicaciones ya no admite edición.');
    }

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

    $history->record(
        procedureId: (int) $procedure->id,
        event: 'stage_document_uploaded',
        data: [
            'title' => 'Documento cargado',
            'notes' => 'Publicaciones · ' . (self::DOCUMENTS[$documentKey] ?? $documentKey),
            'from_stage_key' => self::STAGE_KEY,
            'to_stage_key' => self::STAGE_KEY,
            'status_from' => $procedure->status,
            'status_to' => $procedure->status,
            'attachment_id' => (int) $attachment->id,
            'actor_name' => $actor->name,
            'actor_role' => 'manager',
            'meta' => [
                'stage_key' => self::STAGE_KEY,
                'document_key' => $documentKey,
                'document_label' => self::DOCUMENTS[$documentKey] ?? $documentKey,
                'file_name' => $attachment->file_name,
                'stored_path' => $attachment->file_path,
                'mime_type' => $attachment->mime_type,
            ],
        ],
        actor: $actor
    );

    return $attachment;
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

        if (empty($snapshot['readiness']['complete'])) {
            throw ValidationException::withMessages([
                'stage' => 'Aún faltan documentos de publicaciones para concluir esta fase.',
            ]);
        }

        $stageState = ProcedureStageState::query()
            ->where('procedure_id', $procedure->id)
            ->where('stage_key', self::STAGE_KEY)
            ->orderByDesc('current_cycle')
            ->first();

        if (!$stageState) {
            throw ValidationException::withMessages([
                'stage' => 'No se encontró el estado actual de la fase de publicaciones.',
            ]);
        }

        $fromStageKey = (string) $procedure->current_stage_key;
        $fromStatus = (string) $procedure->status;

        $stageState->status = 'completed';
        $stageState->completed_at = now();
        $stageState->is_current = 0;
        $stageState->save();

        $procedure->refresh();

        $nextStage = $resolver->nextStage(
            $procedure->procedure_type_id,
            $fromStageKey
        );

        $nextStatus = $nextStage ? 'in_review' : 'approved';

        return $resolver->transition(
            procedure: $procedure,
            targetStage: $nextStage,
            actor: $actor,
            notes: $notes ?: 'Se completaron las publicaciones y el acuse de entrega.',
            event: 'stage_completed',
            title: 'Fase de publicaciones concluida',
            statusTo: $nextStatus
        );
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
            'stage' => "El trámite no tiene configurada la etapa '" . self::STAGE_KEY . "'.",
        ]);
    }

    $isCurrent = $procedure->current_stage_key === self::STAGE_KEY;

    return ProcedureStageState::query()->create([
        'procedure_id'            => $procedure->id,
        'procedure_type_stage_id' => $typeStage->id,
        'stage_key'               => $typeStage->stage_key,
        'stage_name'              => $typeStage->name,
        'sort_order'              => (int) $typeStage->sort_order,
        'responsible_role_id'     => $typeStage->responsible_role_id,
        'status'                  => $isCurrent ? 'active' : 'pending',
        'sla_days'                => $typeStage->sla_days ?: self::BUSINESS_DAYS,
        'use_business_days'       => is_null($typeStage->use_business_days)
            ? 1
            : (int) $typeStage->use_business_days,
        'due_at'                  => null,
        'started_at'              => null,
        'completed_at'            => null,
        'rejected_at'             => null,
        'rejected_reason'         => null,
        'current_cycle'           => 1,
        'is_current'              => $isCurrent ? 1 : 0,
    ]);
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

   

    public function getDocumentAttachmentOrFail(Procedure $procedure, string $documentKey): Attachment
{
    if (!array_key_exists($documentKey, self::DOCUMENTS)) {
        throw ValidationException::withMessages([
            'document_key' => 'Documento de publicaciones no válido.',
        ]);
    }

    $stageState = $this->ensureStageBootstrapped($procedure);

    $attachment = $this->findLatestStageAttachment($procedure, $stageState, $documentKey);

    if (!$attachment) {
        throw ValidationException::withMessages([
            'document_key' => 'El documento solicitado aún no está cargado.',
        ]);
    }

    return $attachment;
}
}