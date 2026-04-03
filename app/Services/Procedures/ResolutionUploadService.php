<?php

namespace App\Services\Procedures;

use App\Models\Attachment;
use App\Models\Procedure;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Services\Procedures\ProcedureStageResolver;
use App\Services\History\ProcedureHistoryService;
use App\Services\Attachments\AttachmentStorageService;

class ResolutionUploadService
{   
    public function __construct(
    private readonly AttachmentStorageService $attachments,
) {
}


    private const STAGE_KEY = 'resolution_upload';
   public const DOCUMENTS = [
    'RESOLUTIVO' => 'Resolutivo',
];

    public function listForIndex(int $tenantId): Collection
    {
        return DB::table('procedures as p')
            ->leftJoin('organizations as o', 'o.id', '=', 'p.organization_id')
            ->leftJoin('projects as prj', 'prj.id', '=', 'p.project_id')
            ->where('p.tenant_id', $tenantId)
            ->where('p.current_stage_key', self::STAGE_KEY)
            ->orderByDesc('p.id')
            ->get([
                'p.id',
                'p.folio',
                'p.title',
                'p.status',
                'p.current_stage_key',
                'p.project_id',
                'p.organization_id',
                'o.name as organization_name',
                'prj.name as project_name',
            ]);
    }



public function buildStageSnapshot(int $tenantId, int $procedureId): array
{
    $procedure = $this->getProcedureOrFail($tenantId, $procedureId);
    $stageState = $this->ensureStageBootstrapped($procedure);
    $documentsConfig = $this->getStageDocuments((int) $stageState->procedure_type_stage_id);

    $attachments = DB::table('attachments')
        ->where('tenant_id', $tenantId)
        ->where('procedure_id', $procedureId)
        ->where('procedure_stage_state_id', $stageState->id)
        ->orderByDesc('id')
        ->get()
        ->groupBy('document_key');

    $documents = $documentsConfig->map(function ($doc) use ($attachments, $procedureId) {
        $attachment = $attachments->get($doc->document_key)?->first();

        return [
            'document_key' => (string) $doc->document_key,
            'key'          => (string) $doc->document_key,
            'name'         => $doc->name,
            'is_required'  => (bool) $doc->is_required,
            'visibility'   => $doc->visibility ?? null,
            'allowed_mime' => $doc->allowed_mime ?? null,
            'attachment'   => $attachment,
            'uploaded'     => (bool) $attachment,
            'uploaded_at'  => $attachment->created_at ?? null,

            'view_url' => $attachment
                ? route('portal.attachments.view', [
                    'attachment' => $attachment->id,
                ])
                : null,

            'download_url' => $attachment
                ? route('portal.attachments.download', [
                    'attachment' => $attachment->id,
                ])
                : null,

            'upload_url' => route('portal.procedures.resolution.document.upload', [
                'procedure'   => $procedureId,
                'documentKey' => $doc->document_key,
            ]),
        ];
    })->values()->all();

    $comments = DB::table('procedure_stage_comments')
        ->where('procedure_stage_state_id', $stageState->id)
        ->orderByDesc('id')
        ->get();

    $meta = $this->decodeMeta($stageState->meta);

    return [
        'procedure' => $procedure,
        'stageState' => $stageState,
        'documents' => $documents,
        'comments' => $comments,
        'can_edit' => $procedure->current_stage_key === self::STAGE_KEY && $stageState->status !== 'completed',
        'can_complete' => $procedure->current_stage_key === self::STAGE_KEY && $stageState->status !== 'completed',
        'deadline' => [
            'due_at' => $stageState->due_at,
            'use_business_days' => (bool) $stageState->use_business_days,
            'sla_days' => $stageState->sla_days,
            'meta' => $meta,
            'resolution_due_at' => $meta['resolution_due_at'] ?? null,
        ],
    ];
}


public function uploadStageDocument(
    int $tenantId,
    int $procedureId,
    string $documentKey,
    UploadedFile $file,
    int $userId,
    string $userName,
    string $actorRole = 'manager',
    ProcedureHistoryService $history,
): object {
    $procedure = $this->getProcedureOrFail($tenantId, $procedureId);
    $actor = User::query()->findOrFail($userId);

    return $this->saveStageDocument(
        procedure: $procedure,
        documentKey: $documentKey,
        file: $file,
        actor: $actor,
        history: $history,
    );
}



public function saveStageDocument(
    Procedure $procedure,
    string $documentKey,
    UploadedFile $file,
    User $actor,
    ProcedureHistoryService $history
): Attachment {
    if (!array_key_exists($documentKey, self::DOCUMENTS)) {
        throw ValidationException::withMessages([
            'document_key' => 'Documento de resolutivo no válido.',
        ]);
    }

    if (strtolower($file->getClientOriginalExtension()) !== 'pdf') {
        throw ValidationException::withMessages([
            'file' => 'Solo se permiten archivos PDF.',
        ]);
    }

    return DB::transaction(function () use ($procedure, $documentKey, $file, $actor, $history) {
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

        $history->record(
            procedureId: (int) $procedure->id,
            event: 'stage_document_uploaded',
            data: [
                'title' => 'Documento cargado',
                'notes' => 'Resolutivo · ' . self::DOCUMENTS[$documentKey],
                'from_stage_key' => self::STAGE_KEY,
                'to_stage_key' => self::STAGE_KEY,
                'status_from' => $procedure->status,
                'status_to' => $procedure->status,
                'attachment_id' => (int) $attachment->id,
                'actor_role' => 'manager',
                'meta' => [
                    'stage_key' => self::STAGE_KEY,
                    'document_key' => $documentKey,
                    'document_label' => self::DOCUMENTS[$documentKey],
                    'file_name' => $attachment->file_name,
                    'stored_path' => $attachment->file_path,
                    'mime_type' => $attachment->mime_type,
                ],
            ],
            actor: $actor
        );

        return $attachment;
    });
}




    public function getDocumentAttachmentOrFail(int $tenantId, int $procedureId, string $documentKey): object
    {
        $procedure = $this->getProcedureOrFail($tenantId, $procedureId);
        $stageState = $this->ensureStageState($procedure);

        $docConfig = $this->getDocumentConfigOrFail((int) $stageState->procedure_type_stage_id, $documentKey);

        $attachment = DB::table('attachments')
            ->where('tenant_id', $tenantId)
            ->where('procedure_id', $procedureId)
            ->where('procedure_stage_state_id', $stageState->id)
            ->where('document_key', $docConfig->document_key)
            ->orderByDesc('id')
            ->first();

        if (!$attachment) {
            throw (new ModelNotFoundException())->setModel('attachments');
        }

        return $attachment;
    }

  public function completeStage(
    int $tenantId,
    int $procedureId,
    User $actor,
    ProcedureStageResolver $resolver,
    ?string $notes = null,
): ?object {
    return DB::transaction(function () use ($tenantId, $procedureId, $actor, $resolver, $notes) {
        $procedure = $this->getProcedureOrFail($tenantId, $procedureId);
        $stageState = $this->ensureStageState($procedure);

        if ($procedure->current_stage_key !== self::STAGE_KEY) {
            abort(422, 'El trámite ya no está en la fase de resolutivo.');
        }

        if ($stageState->status === 'completed') {
            abort(422, 'La fase de resolutivo ya está concluida.');
        }

        $requiredDocuments = $this->getStageDocuments((int) $stageState->procedure_type_stage_id)
            ->where('is_required', 1)
            ->pluck('document_key')
            ->values();

        foreach ($requiredDocuments as $requiredKey) {
            $exists = DB::table('attachments')
                ->where('tenant_id', $tenantId)
                ->where('procedure_id', $procedureId)
                ->where('procedure_stage_state_id', $stageState->id)
                ->where('document_key', $requiredKey)
                ->exists();

            if (!$exists) {
                abort(422, "Falta cargar el documento requerido: {$requiredKey}");
            }
        }

        if ($notes !== null && trim($notes) !== '') {
            DB::table('procedure_stage_comments')->insert([
                'procedure_stage_state_id' => $stageState->id,
                'author_id' => $actor->id,
                'comment_type' => 'note',
                'body' => trim($notes),
                'created_at' => now(),
            ]);
        }

        $meta = $this->decodeMeta($stageState->meta);
        $meta['resolution_uploaded_at'] = now()->toDateTimeString();

        DB::table('procedure_stage_states')
            ->where('id', $stageState->id)
            ->update([
                'status' => 'completed',
                'completed_at' => now(),
                'is_current' => 0,
                'meta' => json_encode($meta, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);

        $procedureModel = Procedure::query()
            ->where('tenant_id', $tenantId)
            ->findOrFail($procedureId);

        $fromStageKey = (string) $procedureModel->current_stage_key;

        $nextStage = $resolver->nextStage(
            $procedureModel->procedure_type_id,
            $fromStageKey
        );

        $nextStatus = $nextStage ? 'in_review' : 'approved';

        return $resolver->transition(
            procedure: $procedureModel,
            targetStage: $nextStage,
            actor: $actor,
            notes: $notes ?: 'Se concluyó la fase de resolutivo.',
            event: 'stage_completed',
            title: 'Fase de resolutivo concluida',
            statusTo: $nextStatus
        );
    });
}



public function ensureStageBootstrapped(Procedure $procedure): object
{
    return $this->ensureStageState($procedure);
}

private function getProcedureOrFail(int $tenantId, int $procedureId): Procedure
{
    return Procedure::query()
        ->where('tenant_id', $tenantId)
        ->findOrFail($procedureId);
}

private function ensureStageState(Procedure $procedure): object
{
    $stageState = DB::table('procedure_stage_states')
        ->where('procedure_id', $procedure->id)
        ->where('stage_key', self::STAGE_KEY)
        ->orderByDesc('is_current')
        ->orderByDesc('id')
        ->first();

    if ($stageState) {
        return $stageState;
    }

    $stageConfig = DB::table('procedure_type_stages')
        ->where('procedure_type_id', $procedure->procedure_type_id)
        ->where('stage_key', self::STAGE_KEY)
        ->first();

    if (!$stageConfig) {
        abort(500, 'No existe configuración para la fase de resolutivo.');
    }

    $startedAt = now();
    $dueAt = $this->calculateDueAt($startedAt, $stageConfig->sla_days, (bool) $stageConfig->use_business_days);

    $id = DB::table('procedure_stage_states')->insertGetId([
        'procedure_id' => $procedure->id,
        'procedure_type_stage_id' => $stageConfig->id,
        'stage_key' => $stageConfig->stage_key,
        'stage_name' => $stageConfig->name,
        'sort_order' => $stageConfig->sort_order ?? 0,
        'responsible_role_id' => $stageConfig->responsible_role_id,
        'status' => 'active',
        'sla_days' => $stageConfig->sla_days,
        'use_business_days' => (int) $stageConfig->use_business_days,
        'due_at' => $dueAt,
        'started_at' => $startedAt,
        'completed_at' => null,
        'rejected_at' => null,
        'rejected_reason' => null,
        'current_cycle' => 1,
        'is_current' => 1,
        'meta' => json_encode([], JSON_UNESCAPED_UNICODE),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('procedure_stage_states')->where('id', $id)->first();
}


 

   

    private function getStageDocuments(int $procedureTypeStageId): Collection
    {
        return DB::table('procedure_type_stage_documents')
            ->where('procedure_type_stage_id', $procedureTypeStageId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    private function getDocumentConfigOrFail(int $procedureTypeStageId, string $documentKey): object
    {
        $doc = DB::table('procedure_type_stage_documents')
            ->where('procedure_type_stage_id', $procedureTypeStageId)
            ->where('document_key', $documentKey)
            ->first();

        if (!$doc) {
            abort(404, 'El documento solicitado no pertenece a esta fase.');
        }

        return $doc;
    }

    private function decodeMeta($meta): array
    {
        if (is_array($meta)) {
            return $meta;
        }

        if (!is_string($meta) || trim($meta) === '') {
            return [];
        }

        $decoded = json_decode($meta, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function calculateDueAt(Carbon|string|null $startedAt, $slaDays, bool $useBusinessDays): ?string
    {
        if (!$slaDays) {
            return null;
        }

        $date = $startedAt instanceof Carbon ? $startedAt->copy() : Carbon::parse($startedAt ?: now());

        $date = $useBusinessDays
            ? $date->addWeekdays((int) $slaDays)
            : $date->addDays((int) $slaDays);

        return $date->endOfDay()->toDateTimeString();
    }

   
}