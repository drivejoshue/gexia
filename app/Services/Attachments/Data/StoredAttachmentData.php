<?php

declare(strict_types=1);

namespace App\Services\Attachments\Data;

final class StoredAttachmentData
{
    public function __construct(
        public readonly int $id,
        public readonly int $tenantId,
        public readonly ?int $projectId,
        public readonly ?int $procedureId,
        public readonly ?int $procedureStageStateId,
        public readonly ?int $procedureRequirementId,
        public readonly ?int $requirementDefinitionId,
        public readonly string $disk,
        public readonly string $visibility,
        public readonly string $fileName,
        public readonly ?string $originalName,
        public readonly string $filePath,
        public readonly ?string $mimeType,
        public readonly ?int $fileSize,
        public readonly ?string $documentType,
        public readonly ?string $documentKey,
        public readonly string $scopeType,
        public readonly ?int $uploadedBy,
        public readonly ?int $ownerUserId,
        public readonly ?string $checksumSha256,
    ) {
    }

    public static function fromRow(object $row): self
    {
        return new self(
            id: (int) $row->id,
            tenantId: (int) $row->tenant_id,
            projectId: isset($row->project_id) ? (int) $row->project_id : null,
            procedureId: isset($row->procedure_id) ? (int) $row->procedure_id : null,
            procedureStageStateId: isset($row->procedure_stage_state_id) ? (int) $row->procedure_stage_state_id : null,
            procedureRequirementId: isset($row->procedure_requirement_id) ? (int) $row->procedure_requirement_id : null,
            requirementDefinitionId: isset($row->requirement_definition_id) ? (int) $row->requirement_definition_id : null,
            disk: (string) ($row->disk ?? 'local'),
            visibility: (string) ($row->visibility ?? 'private'),
            fileName: (string) $row->file_name,
            originalName: $row->original_name ?? null,
            filePath: (string) $row->file_path,
            mimeType: $row->mime_type ?? null,
            fileSize: isset($row->file_size) ? (int) $row->file_size : null,
            documentType: $row->document_type ?? null,
            documentKey: $row->document_key ?? null,
            scopeType: (string) ($row->scope_type ?? 'requirement'),
            uploadedBy: isset($row->uploaded_by) ? (int) $row->uploaded_by : null,
            ownerUserId: isset($row->owner_user_id) ? (int) $row->owner_user_id : null,
            checksumSha256: $row->checksum_sha256 ?? null,
        );
    }
}