<?php

declare(strict_types=1);

namespace App\Services\Attachments;

use App\Services\Attachments\Data\StoredAttachmentData;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AttachmentResponseService
{
    public function __construct(
        private readonly AttachmentPathService $paths,
    ) {
    }

    public function inlineResponse(StoredAttachmentData $attachment): BinaryFileResponse
    {
        $absolutePath = $this->paths->absolutePathFromData($attachment);
        abort_unless(is_file($absolutePath), 404, 'Archivo no encontrado.');

        return response()->file($absolutePath, [
            'Content-Type' => $attachment->mimeType ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . addslashes($attachment->fileName) . '"',
        ]);
    }

    public function downloadResponse(StoredAttachmentData $attachment): BinaryFileResponse
    {
        $absolutePath = $this->paths->absolutePathFromData($attachment);
        abort_unless(is_file($absolutePath), 404, 'Archivo no encontrado.');

        return response()->download(
            $absolutePath,
            $attachment->fileName,
            ['Content-Type' => $attachment->mimeType ?: 'application/octet-stream']
        );
    }
}