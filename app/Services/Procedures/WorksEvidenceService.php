<?php

namespace App\Services\Procedures;

use App\Models\Attachment;
use App\Models\Procedure;
use App\Models\User;
use App\Services\Attachments\AttachmentStorageService;
use App\Services\History\ProcedureHistoryService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Storage;

class WorksEvidenceService
{   

    public function __construct(
    private readonly AttachmentStorageService $attachments,
) {
}


    private const STAGE_KEY = 'works_evidence';
   // private const NEXT_STAGE_KEY = 'conditional_compliance';

    private const ATTACHMENT_SCOPE_TYPE = 'stage';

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
    $stageState = $this->ensureStageState($procedure);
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
        $accept = $this->buildAcceptAttr($doc->allowed_mime);

        return [
            'document_key' => (string) $doc->document_key,
            'key'          => (string) $doc->document_key,
            'name'         => $doc->name,
            'description'  => $doc->description ?? null,
            'is_required'  => (bool) $doc->is_required,
            'visibility'   => $doc->visibility,
            'allowed_mime' => $doc->allowed_mime,
            'accept'       => $accept,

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

            'upload_url' => route('portal.procedures.works-evidence.document.upload', [
                'procedure'   => $procedureId,
                'documentKey' => $doc->document_key,
            ]),
        ];
    })->values();

    $comments = DB::table('procedure_stage_comments')
        ->where('procedure_stage_state_id', $stageState->id)
        ->orderByDesc('id')
        ->get();

    $meta = $this->decodeMeta($stageState->meta);

    $requiredCount = $documents->where('is_required', true)->count();
    $completedRequiredCount = $documents->filter(function ($doc) {
        return $doc['is_required'] && !empty($doc['attachment']);
    })->count();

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
            'works_due_at' => $meta['works_due_at'] ?? $stageState->due_at,
        ],
        'progress' => [
            'required_total' => $requiredCount,
            'required_done' => $completedRequiredCount,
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
): array {
    $procedure = $this->getProcedureOrFail($tenantId, $procedureId);
    $actor = User::query()->findOrFail($userId);

    $attachment = $this->saveStageDocument(
        procedure: $procedure,
        documentKey: $documentKey,
        file: $file,
        actor: $actor,
        history: $history,
    );

    return [
        'attachment_id' => $attachment->id,
        'file_name' => $attachment->file_name,
        'file_path' => $attachment->file_path,
    ];
}

public function saveStageDocument(
    Procedure $procedure,
    string $documentKey,
    UploadedFile $file,
    User $actor,
    ProcedureHistoryService $history
): Attachment {
    return DB::transaction(function () use ($procedure, $documentKey, $file, $actor, $history) {
        $stageState = $this->ensureStageState($procedure);

        if ($procedure->current_stage_key !== self::STAGE_KEY || $stageState->status === 'completed') {
            abort(422, 'La fase de evidencias de obra ya no admite edición.');
        }

        $docConfig = $this->getDocumentConfigOrFail((int) $stageState->procedure_type_stage_id, $documentKey);

        $this->assertAllowedMime($file, $docConfig->allowed_mime);

        $stored = $this->attachments->storeStageDocument(
            tenantId: (int) $procedure->tenant_id,
            projectId: (int) $procedure->project_id,
            procedureId: (int) $procedure->id,
            procedureStageStateId: (int) $stageState->id,
            uploadedBy: (int) $actor->id,
            ownerUserId: (int) $actor->id,
            file: $file,
            stageKey: self::STAGE_KEY,
            documentKey: (string) $docConfig->document_key,
            documentType: $this->resolveDocumentType($file),
            scopeType: self::ATTACHMENT_SCOPE_TYPE,
            disk: 'local',
            visibility: 'private',
        );

        $attachment = Attachment::query()->findOrFail($stored->id);

        $meta = $this->decodeMeta($stageState->meta);
        $meta['last_evidence_upload_at'] = now()->toDateTimeString();
        $meta['works_due_at'] = $meta['works_due_at'] ?? $stageState->due_at;

        DB::table('procedure_stage_states')
            ->where('id', $stageState->id)
            ->update([
                'meta' => json_encode($meta, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);

        $history->record(
            procedureId: (int) $procedure->id,
            event: 'stage_document_uploaded',
            data: [
                'title' => 'Documento cargado',
                'notes' => 'Evidencias de obra · ' . ($docConfig->name ?? $docConfig->document_key),
                'from_stage_key' => self::STAGE_KEY,
                'to_stage_key' => self::STAGE_KEY,
                'status_from' => $procedure->status,
                'status_to' => $procedure->status,
                'attachment_id' => (int) $attachment->id,
                'actor_name' => $actor->name,
                'actor_role' => 'manager',
                'meta' => [
                    'stage_key' => self::STAGE_KEY,
                    'document_key' => (string) $docConfig->document_key,
                    'document_label' => $docConfig->name ?? $docConfig->document_key,
                    'file_name' => $attachment->file_name,
                    'stored_path' => $attachment->file_path,
                    'mime_type' => $attachment->mime_type,
                ],
            ],
            actor: $actor
        );

        DB::table('procedure_stage_logs')->insert([
            'procedure_id' => $procedure->id,
            'from_stage_key' => self::STAGE_KEY,
            'to_stage_key' => self::STAGE_KEY,
            'action_key' => 'document_uploaded',
            'notes' => ($docConfig->name ?? $docConfig->document_key) . ' cargado o reemplazado.',
            'actor_id' => $actor->id,
            'created_at' => now(),
        ]);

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
            abort(422, 'El trámite ya no está en la fase de evidencias de obra.');
        }

        if ($stageState->status === 'completed') {
            abort(422, 'La fase de evidencias de obra ya está concluida.');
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

        DB::table('procedure_stage_states')
            ->where('id', $stageState->id)
            ->update([
                'status' => 'completed',
                'completed_at' => now(),
                'is_current' => 0,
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
            notes: $notes ?: 'Se concluyó la fase de evidencias de obra.',
            event: 'stage_completed',
            title: 'Fase de evidencias de obra concluida',
            statusTo: $nextStatus
        );
    });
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
            abort(500, 'No existe configuración para la fase de evidencias de obra.');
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



private function getProcedureOrFail(int $tenantId, int $procedureId): Procedure
{
    return Procedure::query()
        ->where('tenant_id', $tenantId)
        ->findOrFail($procedureId);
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

   

    private function resolveDocumentType(UploadedFile $file): string
    {
        $mime = strtolower((string) ($file->getMimeType() ?: ''));

        if (str_starts_with($mime, 'image/')) {
            return 'stage_image';
        }

        return 'stage_pdf';
    }

    private function assertAllowedMime(UploadedFile $file, ?string $allowedMime): void
    {
        if (!$allowedMime || trim($allowedMime) === '') {
            return;
        }

        $current = strtolower((string) ($file->getMimeType() ?: ''));
        $allowed = collect(preg_split('/[,;|]+/', strtolower($allowedMime)))
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->values();

        if ($allowed->isEmpty()) {
            return;
        }

        $matches = $allowed->contains(function (string $rule) use ($current) {
            if ($rule === '*/*') {
                return true;
            }

            if (str_ends_with($rule, '/*')) {
                $prefix = substr($rule, 0, strpos($rule, '/'));
                return str_starts_with($current, $prefix . '/');
            }

            return $current === $rule;
        });

        abort_if(!$matches, 422, 'El tipo de archivo no está permitido para este documento.');
    }

    private function buildAcceptAttr(?string $allowedMime): string
    {
        if (!$allowedMime || trim($allowedMime) === '') {
            return 'image/*,.pdf,application/pdf';
        }

        return collect(preg_split('/[,;|]+/', strtolower($allowedMime)))
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->implode(',');
    }


    public function ensurePublicUploadLink(int $tenantId, int $procedureId, int $actorId): ?array
{
    $procedure = $this->getProcedureOrFail($tenantId, $procedureId);
    $stageState = $this->ensureStageState($procedure);

    if ($procedure->current_stage_key !== self::STAGE_KEY || ($stageState->status ?? null) === 'completed') {
        return null;
    }

    $stageConfig = DB::table('procedure_type_stages')
        ->where('id', $stageState->procedure_type_stage_id)
        ->first([
            'id',
            'name',
            'auto_create_public_link',
        ]);

    if (!$stageConfig || (int) ($stageConfig->auto_create_public_link ?? 0) !== 1) {
        return null;
    }

    $existing = DB::table('public_upload_links')
        ->where('tenant_id', $tenantId)
        ->where('procedure_id', $procedure->id)
        ->where('procedure_stage_state_id', $stageState->id)
        ->where('status', 'active')
        ->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        })
        ->orderByDesc('id')
        ->first();

    if ($existing) {
        return $this->mapPublicLinkRow($existing);
    }

    $id = DB::table('public_upload_links')->insertGetId([
        'tenant_id' => $tenantId,
        'project_id' => $procedure->project_id ?: null,
        'procedure_id' => $procedure->id,
        'procedure_stage_state_id' => $stageState->id,
        'token' => Str::random(64),
        'label' => 'Carga pública · Evidencias de obra · '.($procedure->folio ?: ('TRM-'.$procedure->id)),
        'status' => 'active',
        'expires_at' => now()->addDays(15),
        'max_uploads' => 20,
        'created_by' => $actorId ?: null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $row = DB::table('public_upload_links')->where('id', $id)->first();

    return $row ? $this->mapPublicLinkRow($row) : null;
}

public function getPublicUploadLinkOrFail(string $token): object
{
    $row = DB::table('public_upload_links as pul')
        ->join('procedures as pr', 'pr.id', '=', 'pul.procedure_id')
        ->leftJoin('projects as pj', 'pj.id', '=', 'pul.project_id')
        ->leftJoin('procedure_stage_states as pss', 'pss.id', '=', 'pul.procedure_stage_state_id')
        ->where('pul.token', $token)
        ->where('pul.status', 'active')
        ->where(function ($q) {
            $q->whereNull('pul.expires_at')
              ->orWhere('pul.expires_at', '>', now());
        })
        ->select([
            'pul.id',
            'pul.tenant_id',
            'pul.project_id',
            'pul.procedure_id',
            'pul.procedure_stage_state_id',
            'pul.token',
            'pul.label',
            'pul.status',
            'pul.expires_at',
            'pul.max_uploads',
            'pr.folio',
            'pr.title',
            'pul.created_by',
            'pr.current_stage_key',
            'pr.procedure_type_id',
            'pj.name as project_name',
            'pj.code as project_code',
            'pss.procedure_type_stage_id',
            'pss.status as stage_status',
        ])
        ->first();

    if (!$row) {
        throw ValidationException::withMessages([
            'link' => 'El enlace público no existe, expiró o ya no está disponible.',
        ]);
    }

    if ((string) $row->current_stage_key !== self::STAGE_KEY) {
        throw ValidationException::withMessages([
            'link' => 'La etapa de evidencias de obra ya no está activa para este trámite.',
        ]);
    }

    if ((string) ($row->stage_status ?? '') === 'completed') {
        throw ValidationException::withMessages([
            'link' => 'La etapa de evidencias de obra ya fue cerrada.',
        ]);
    }

    return $row;
}

public function savePublicStageDocumentFromLink(
    string $token,
    string $documentKey,
    UploadedFile $file,
    ProcedureHistoryService $history
): Attachment {
    return DB::transaction(function () use ($token, $documentKey, $file, $history) {
        $link = $this->getPublicUploadLinkOrFail($token);

        $actorId = (int) ($link->created_by ?? 0);
        if ($actorId <= 0) {
            throw ValidationException::withMessages([
                'link' => 'El enlace público no tiene un gestor responsable asignado.',
            ]);
        }

        $actor = User::query()->findOrFail($actorId);
        $procedure = $this->getProcedureOrFail((int) $link->tenant_id, (int) $link->procedure_id);

        $usedUploads = (int) DB::table('attachments')
            ->where('uploaded_via_link_id', $link->id)
            ->count();

        if ($usedUploads >= (int) $link->max_uploads) {
            throw ValidationException::withMessages([
                'file' => 'Este enlace ya alcanzó el número máximo de cargas permitidas.',
            ]);
        }

        $docConfig = $this->resolvePublicDocumentConfigOrFail(
            (int) $link->procedure_type_stage_id,
            $documentKey
        );

        $this->assertAllowedMime($file, $docConfig->allowed_mime);

        $stored = $this->attachments->storeStageDocument(
            tenantId: (int) $link->tenant_id,
            projectId: (int) $link->project_id,
            procedureId: (int) $link->procedure_id,
            procedureStageStateId: (int) $link->procedure_stage_state_id,
            uploadedBy: (int) $actor->id,
            ownerUserId: (int) $actor->id,
            file: $file,
            stageKey: self::STAGE_KEY,
            documentKey: (string) $docConfig->document_key,
            documentType: $this->resolveDocumentType($file),
            scopeType: self::ATTACHMENT_SCOPE_TYPE,
            disk: 'local',
            visibility: 'private',
        );

        $attachment = Attachment::query()->findOrFail($stored->id);

        $attachment->uploaded_via_link_id = (int) $link->id;
        $attachment->save();

        $meta = $this->decodeMeta(
            DB::table('procedure_stage_states')
                ->where('id', $link->procedure_stage_state_id)
                ->value('meta')
        );

        $meta['last_public_evidence_upload_at'] = now()->toDateTimeString();

        DB::table('procedure_stage_states')
            ->where('id', $link->procedure_stage_state_id)
            ->update([
                'meta' => json_encode($meta, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);

        $history->record(
            procedureId: (int) $procedure->id,
            event: 'stage_document_uploaded',
            data: [
                'title' => 'Documento cargado',
                'notes' => 'Evidencias de obra · carga recibida por enlace público',
                'from_stage_key' => self::STAGE_KEY,
                'to_stage_key' => self::STAGE_KEY,
                'status_from' => $procedure->status,
                'status_to' => $procedure->status,
                'attachment_id' => (int) $attachment->id,
                'actor_name' => $actor->name,
                'actor_role' => 'manager',
                'meta' => [
                    'stage_key' => self::STAGE_KEY,
                    'document_key' => (string) $docConfig->document_key,
                    'document_label' => $docConfig->name ?? $docConfig->document_key,
                    'file_name' => $attachment->file_name,
                    'stored_path' => $attachment->file_path,
                    'mime_type' => $attachment->mime_type,
                    'origin' => 'public_link',
                    'public_upload_link_id' => (int) $link->id,
                    'public_upload_token' => (string) $link->token,
                ],
            ],
            actor: $actor
        );

        DB::table('procedure_stage_logs')->insert([
            'procedure_id' => $link->procedure_id,
            'from_stage_key' => self::STAGE_KEY,
            'to_stage_key' => self::STAGE_KEY,
            'action_key' => 'public_document_uploaded',
            'notes' => 'Carga pública recibida · '.($docConfig->name ?? $docConfig->document_key),
            'actor_id' => $actor->id,
            'created_at' => now(),
        ]);

        return $attachment;
    });
}
private function resolvePublicDocumentConfigOrFail(
    int $procedureTypeStageId,
    string $documentKey
): object {
    $doc = DB::table('procedure_type_stage_documents')
        ->where('procedure_type_stage_id', $procedureTypeStageId)
        ->where('visibility', 'public_link')
        ->where('document_key', $documentKey)
        ->first();

    if (!$doc) {
        throw ValidationException::withMessages([
            'link' => 'El documento solicitado no está habilitado para carga pública en esta etapa.',
        ]);
    }

    return $doc;
}

private function mapPublicLinkRow(object $row): array
{
    return [
        'id' => (int) $row->id,
        'token' => (string) $row->token,
        'label' => (string) $row->label,
        'status' => (string) $row->status,
        'expires_at' => $row->expires_at,
        'max_uploads' => (int) ($row->max_uploads ?? 20),
        'public_url' => route('public.works-evidence.show', ['token' => $row->token]),
    ];
}

public function getPublicUploadPayloadOrFail(string $token): array
{
    $link = $this->getPublicUploadLinkOrFail($token);

    $attachments = DB::table('attachments')
        ->where('tenant_id', $link->tenant_id)
        ->where('procedure_id', $link->procedure_id)
        ->where('procedure_stage_state_id', $link->procedure_stage_state_id)
        ->orderByDesc('id')
        ->get()
        ->groupBy('document_key');

    $documents = DB::table('procedure_type_stage_documents')
        ->where('procedure_type_stage_id', $link->procedure_type_stage_id)
        ->where('visibility', 'public_link')
        ->orderBy('sort_order')
        ->orderBy('id')
        ->get([
            'document_key',
            'name',
            'is_required',
            'allowed_mime',
            'visibility',
            'sort_order',
        ])
        ->map(function ($doc) use ($attachments, $link) {
            $currentAttachment = $attachments->get($doc->document_key)?->first();

            return [
                'document_key' => (string) $doc->document_key,
                'name' => (string) $doc->name,
                'description' => null,
                'is_required' => (bool) $doc->is_required,
                'allowed_mime' => $doc->allowed_mime,
                'visibility' => $doc->visibility,
                'sort_order' => (int) ($doc->sort_order ?? 0),
                'accept' => $this->buildAcceptAttr($doc->allowed_mime),

                'uploaded' => (bool) $currentAttachment,
                'current_attachment' => $currentAttachment,
                'uploaded_by_this_link' => $currentAttachment
                    ? (int) ($currentAttachment->uploaded_via_link_id ?? 0) === (int) $link->id
                    : false,
            ];
        })
        ->values()
        ->all();

    return [
        'link' => $link,
        'documents' => $documents,
    ];
}

public function getPublicUploadPayloadForView(string $token): array
{
    $link = $this->getPublicUploadLinkForViewOrFail($token);

    $attachments = DB::table('attachments')
        ->where('tenant_id', $link->tenant_id)
        ->where('procedure_id', $link->procedure_id)
        ->where('procedure_stage_state_id', $link->procedure_stage_state_id)
        ->orderByDesc('id')
        ->get()
        ->groupBy('document_key');

    $documents = DB::table('procedure_type_stage_documents')
        ->where('procedure_type_stage_id', $link->procedure_type_stage_id)
        ->where('visibility', 'public_link')
        ->orderBy('sort_order')
        ->orderBy('id')
        ->get([
            'document_key',
            'name',
            'is_required',
            'allowed_mime',
            'visibility',
            'sort_order',
        ])
        ->map(function ($doc) use ($attachments, $link) {
            $currentAttachment = $attachments->get($doc->document_key)?->first();

            return [
                'document_key' => (string) $doc->document_key,
                'name' => (string) $doc->name,
                'description' => null,
                'is_required' => (bool) $doc->is_required,
                'allowed_mime' => $doc->allowed_mime,
                'visibility' => $doc->visibility,
                'sort_order' => (int) ($doc->sort_order ?? 0),
                'accept' => $this->buildAcceptAttr($doc->allowed_mime),
                'uploaded' => (bool) $currentAttachment,
                'current_attachment' => $currentAttachment,
                'uploaded_by_this_link' => $currentAttachment
                    ? (int) ($currentAttachment->uploaded_via_link_id ?? 0) === (int) $link->id
                    : false,
            ];
        })
        ->values()
        ->all();

    $requiredPending = collect($documents)
        ->filter(fn ($doc) => !empty($doc['is_required']) && empty($doc['uploaded']))
        ->count();

    $isClosed = (string) ($link->status ?? '') !== 'active'
        || (!empty($link->expires_at) && now()->greaterThan(\Carbon\Carbon::parse($link->expires_at)));

    return [
        'link' => $link,
        'documents' => $documents,
        'required_pending' => $requiredPending,
        'all_required_uploaded' => $requiredPending === 0,
        'can_upload' => !$isClosed,
        'is_closed' => $isClosed,
    ];
}

public function getPublicUploadLinkForViewOrFail(string $token): object
{
    $row = DB::table('public_upload_links as pul')
        ->join('procedures as pr', 'pr.id', '=', 'pul.procedure_id')
        ->leftJoin('projects as pj', 'pj.id', '=', 'pul.project_id')
        ->leftJoin('procedure_stage_states as pss', 'pss.id', '=', 'pul.procedure_stage_state_id')
        ->where('pul.token', $token)
        ->select([
            'pul.id',
            'pul.tenant_id',
            'pul.project_id',
            'pul.procedure_id',
            'pul.procedure_stage_state_id',
            'pul.token',
            'pul.label',
            'pul.status',
            'pul.expires_at',
            'pul.max_uploads',
            'pul.created_by',
            'pr.folio',
            'pr.title',
            'pr.current_stage_key',
            'pr.procedure_type_id',
            'pj.name as project_name',
            'pj.code as project_code',
            'pss.procedure_type_stage_id',
            'pss.status as stage_status',
        ])
        ->first();

    if (!$row) {
        throw ValidationException::withMessages([
            'link' => 'El enlace público no existe o ya no está disponible.',
        ]);
    }

    return $row;
}

public function finishPublicUploadLink(string $token, ProcedureHistoryService $history): void
{
    DB::transaction(function () use ($token, $history) {
        $payload = $this->getPublicUploadPayloadOrFail($token);
        $link = $payload['link'];
        $documents = collect($payload['documents']);

        $requiredPending = $documents
            ->filter(fn ($doc) => !empty($doc['is_required']) && empty($doc['uploaded']))
            ->count();

        if ($requiredPending > 0) {
            throw ValidationException::withMessages([
                'link' => "Aún faltan {$requiredPending} documentos requeridos por subir antes de finalizar.",
            ]);
        }

        $actorId = (int) ($link->created_by ?? 0);
        if ($actorId <= 0) {
            throw ValidationException::withMessages([
                'link' => 'El enlace no tiene un gestor responsable asignado.',
            ]);
        }

        $actor = User::query()->findOrFail($actorId);
        $procedure = $this->getProcedureOrFail((int) $link->tenant_id, (int) $link->procedure_id);

      DB::table('public_upload_links')
    ->where('id', $link->id)
    ->update([
        'status' => 'used',
        'expires_at' => now(),
        'updated_at' => now(),
    ]);

        $history->record(
            procedureId: (int) $procedure->id,
            event: 'public_upload_link_closed',
            data: [
                'title' => 'Enlace público cerrado',
                'notes' => 'El responsable terminó la carga pública de evidencias de obra.',
                'from_stage_key' => self::STAGE_KEY,
                'to_stage_key' => self::STAGE_KEY,
                'status_from' => $procedure->status,
                'status_to' => $procedure->status,
                'actor_name' => $actor->name,
                'actor_role' => 'manager',
                'meta' => [
                    'origin' => 'public_link',
                    'public_upload_link_id' => (int) $link->id,
                    'public_upload_token' => (string) $link->token,
                ],
            ],
            actor: $actor
        );

        DB::table('procedure_stage_logs')->insert([
            'procedure_id' => $procedure->id,
            'from_stage_key' => self::STAGE_KEY,
            'to_stage_key' => self::STAGE_KEY,
            'action_key' => 'public_upload_finished',
            'notes' => 'El enlace público fue cerrado después de completar la carga.',
            'actor_id' => $actor->id,
            'created_at' => now(),
        ]);
    });
}



}