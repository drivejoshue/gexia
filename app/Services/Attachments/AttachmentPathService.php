<?php

declare(strict_types=1);

namespace App\Services\Attachments;

use App\Services\Attachments\Data\StoredAttachmentData;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class AttachmentPathService
{
    public function canonicalizeForDatabase(string $path, string $disk = 'local'): string
    {
        $path = trim(str_replace('\\', '/', $path));
        $path = ltrim($path, '/');

        if ($path === '') {
            throw new RuntimeException('Ruta vacía no permitida para attachment.');
        }

        if ($disk === 'local') {
            $path = preg_replace('#^storage/app/private/#', '', $path);
            $path = preg_replace('#^app/private/#', '', $path);
            $path = preg_replace('#^private/#', '', $path);
        } elseif ($disk === 'public') {
            $path = preg_replace('#^storage/app/public/#', '', $path);
            $path = preg_replace('#^app/public/#', '', $path);
            $path = preg_replace('#^public/#', '', $path);
        }

        return ltrim((string) $path, '/');
    }

    public function absolutePath(string $disk, string $filePath): string
    {
        $normalized = $this->canonicalizeForDatabase($filePath, $disk);
        return Storage::disk($disk)->path($normalized);
    }

    public function absolutePathFromData(StoredAttachmentData $attachment): string
    {
        return $this->absolutePath($attachment->disk, $attachment->filePath);
    }

    public function requirementDirectory(int $tenantId, int $projectId): string
    {
        return "tenant_{$tenantId}/projects/{$projectId}/requirements";
    }

    public function reusableDirectory(int $tenantId, string $scope = 'manager-reusable'): string
    {
        return "tenant_{$tenantId}/{$scope}";
    }

    public function procedureStageDirectory(int $tenantId, int $procedureId, string $stageKey): string
    {
        return "tenant_{$tenantId}/procedures/{$procedureId}/stages/{$stageKey}";
    }

    public function procedureBiologistDirectory(int $tenantId, int $procedureId): string
    {
        return "tenant_{$tenantId}/procedures/{$procedureId}/biologist";
    }

    public function sanitizeExtension(string $originalName, string $fallback = 'pdf'): string
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION) ?: $fallback);
        return preg_replace('/[^a-z0-9]+/', '', $ext) ?: $fallback;
    }

    public function buildStoredFileName(string $documentKey, string $originalName): string
    {
        $ext = $this->sanitizeExtension($originalName);
        $safeKey = Str::upper(Str::slug($documentKey ?: 'DOCUMENTO', '_'));
        return now()->format('Ymd_His') . '_' . $safeKey . '_' . Str::upper(Str::random(6)) . '.' . $ext;
    }
}