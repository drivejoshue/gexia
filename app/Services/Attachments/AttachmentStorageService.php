<?php

declare(strict_types=1);

namespace App\Services\Attachments;

use App\Services\Attachments\Data\StoredAttachmentData;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AttachmentStorageService
{
    public function __construct(
        private readonly AttachmentPathService $paths,
    ) {
    }

    public function storeRequirementPdf(
        int $tenantId,
        int $projectId,
        int $procedureId,
        int $requirementDefinitionId,
        int $uploadedBy,
        int $ownerUserId,
        UploadedFile $file,
        string $documentKey,
        string $documentType = 'requirement_pdf',
        string $scopeType = 'project_reusable',
        string $disk = 'local',
        string $visibility = 'private',
    ): StoredAttachmentData {
        $this->assertPdf($file);

        $directory = $this->paths->requirementDirectory($tenantId, $projectId);

        return $this->storeAttachment(
            tenantId: $tenantId,
            projectId: $projectId,
            procedureId: $procedureId,
            procedureStageStateId: null,
            procedureRequirementId: null,
            requirementDefinitionId: $requirementDefinitionId,
            uploadedBy: $uploadedBy,
            ownerUserId: $ownerUserId,
            file: $file,
            directory: $directory,
            documentKey: $documentKey,
            documentType: $documentType,
            scopeType: $scopeType,
            disk: $disk,
            visibility: $visibility,
        );
    }

public function storeStageDocument(
    int $tenantId,
    ?int $projectId,
    int $procedureId,
    ?int $procedureStageStateId,
    int $uploadedBy,
    int $ownerUserId,
    UploadedFile $file,
    string $stageKey,
    string $documentKey,
    string $documentType = 'stage_pdf',
    string $scopeType = 'stage',
    string $disk = 'local',
    string $visibility = 'private',
): StoredAttachmentData {
    $mime = $file->getClientMimeType() ?: $file->getMimeType();
    $ext = strtolower($file->getClientOriginalExtension() ?: '');
    $documentTypeLower = strtolower($documentType);

    $mustBePdf =
        str_ends_with($documentTypeLower, '_pdf')
        || $mime === 'application/pdf'
        || $ext === 'pdf';

    if ($mustBePdf) {
        $this->assertPdf($file);
    }

    $directory = $stageKey === 'biologist_review' && strtolower($documentKey) === 'biologist_dictamen'
        ? $this->paths->procedureBiologistDirectory($tenantId, $procedureId)
        : $this->paths->procedureStageDirectory($tenantId, $procedureId, $stageKey);

    return $this->storeAttachment(
        tenantId: $tenantId,
        projectId: $projectId,
        procedureId: $procedureId,
        procedureStageStateId: $procedureStageStateId,
        procedureRequirementId: null,
        requirementDefinitionId: null,
        uploadedBy: $uploadedBy,
        ownerUserId: $ownerUserId,
        file: $file,
        directory: $directory,
        documentKey: $documentKey,
        documentType: $documentType,
        scopeType: $scopeType,
        disk: $disk,
        visibility: $visibility,
    );
}

    public function storeReusableFile(
        int $tenantId,
        ?int $projectId,
        ?int $procedureId,
        ?int $requirementDefinitionId,
        int $uploadedBy,
        int $ownerUserId,
        UploadedFile $file,
        string $documentKey,
        string $scopeFolder = 'manager-reusable',
        string $documentType = 'manager_reusable',
        string $scopeType = 'user_reusable',
        string $disk = 'local',
        string $visibility = 'private',
    ): StoredAttachmentData {
        $directory = $this->paths->reusableDirectory($tenantId, $scopeFolder);

        return $this->storeAttachment(
            tenantId: $tenantId,
            projectId: $projectId,
            procedureId: $procedureId,
            procedureStageStateId: null,
            procedureRequirementId: null,
            requirementDefinitionId: $requirementDefinitionId,
            uploadedBy: $uploadedBy,
            ownerUserId: $ownerUserId,
            file: $file,
            directory: $directory,
            documentKey: $documentKey,
            documentType: $documentType,
            scopeType: $scopeType,
            disk: $disk,
            visibility: $visibility,
        );
    }

    public function storeAttachment(
        int $tenantId,
        ?int $projectId,
        ?int $procedureId,
        ?int $procedureStageStateId,
        ?int $procedureRequirementId,
        ?int $requirementDefinitionId,
        int $uploadedBy,
        int $ownerUserId,
        UploadedFile $file,
        string $directory,
        string $documentKey,
        string $documentType,
        string $scopeType,
        string $disk = 'local',
        string $visibility = 'private',
    ): StoredAttachmentData {
        $originalName = $file->getClientOriginalName();
        $fileName = $this->paths->buildStoredFileName($documentKey, $originalName);
        $relativePath = trim($directory, '/') . '/' . $fileName;
        $canonicalPath = $this->paths->canonicalizeForDatabase($relativePath, $disk);
        $stream = fopen($file->getRealPath(), 'rb');

        if ($stream === false) {
            throw new \RuntimeException('No se pudo abrir el archivo temporal para lectura.');
        }

        Storage::disk($disk)->writeStream($canonicalPath, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }

        $absolutePath = $this->paths->absolutePath($disk, $canonicalPath);
        $checksum = is_file($absolutePath) ? hash_file('sha256', $absolutePath) : null;

        $id = DB::table('attachments')->insertGetId([
            'tenant_id' => $tenantId,
            'project_id' => $projectId,
            'procedure_id' => $procedureId,
            'procedure_stage_state_id' => $procedureStageStateId,
            'procedure_requirement_id' => $procedureRequirementId,
            'requirement_definition_id' => $requirementDefinitionId,
            'uploaded_by' => $uploadedBy,
            'owner_user_id' => $ownerUserId,
            'file_name' => $fileName,
            'original_name' => $originalName,
            'file_path' => $canonicalPath,
            'disk' => $disk,
            'visibility' => $visibility,
            'mime_type' => $file->getClientMimeType() ?: $file->getMimeType(),
            'file_size' => $file->getSize(),
            'checksum_sha256' => $checksum,
            'document_type' => $documentType,
            'document_key' => $documentKey,
            'scope_type' => $scopeType,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $row = DB::table('attachments')->where('id', $id)->first();
        return StoredAttachmentData::fromRow($row);
    }

    public function linkAttachmentToRequirement(
        int $procedureRequirementId,
        int $attachmentId,
        ?int $linkedBy = null,
        bool $replaceExisting = true,
        ?string $notes = null,
    ): void {
        if ($replaceExisting) {
            DB::table('procedure_requirement_attachments')
                ->where('procedure_requirement_id', $procedureRequirementId)
                ->delete();
        }

        DB::table('procedure_requirement_attachments')->insert([
            'procedure_requirement_id' => $procedureRequirementId,
            'attachment_id' => $attachmentId,
            'linked_by' => $linkedBy,
            'is_primary' => 1,
            'notes' => $notes,
            'created_at' => now(),
        ]);
    }

    public function upsertProjectReusableDocument(
        int $tenantId,
        int $projectId,
        int $requirementDefinitionId,
        int $attachmentId,
        string $documentKey,
        string $label,
        int $uploadedBy,
    ): int {
        DB::table('project_reusable_documents')
            ->where('tenant_id', $tenantId)
            ->where('project_id', $projectId)
            ->where('requirement_definition_id', $requirementDefinitionId)
            ->where('status', 'active')
            ->update([
                'status' => 'inactive',
                'updated_at' => now(),
            ]);

        return (int) DB::table('project_reusable_documents')->insertGetId([
            'tenant_id' => $tenantId,
            'project_id' => $projectId,
            'requirement_definition_id' => $requirementDefinitionId,
            'attachment_id' => $attachmentId,
            'document_key' => $documentKey,
            'label' => $label,
            'uploaded_by' => $uploadedBy,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function assertPdf(UploadedFile $file): void
    {
        $mime = $file->getClientMimeType() ?: $file->getMimeType();
        $ext = strtolower($file->getClientOriginalExtension() ?: '');

        if ($mime !== 'application/pdf' && $ext !== 'pdf') {
            throw ValidationException::withMessages([
                'file' => 'Solo se permiten archivos PDF.',
            ]);
        }
    }
}
