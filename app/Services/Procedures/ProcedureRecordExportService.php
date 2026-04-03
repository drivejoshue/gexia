<?php

declare(strict_types=1);

namespace App\Services\Procedures;

use Illuminate\Support\Facades\Storage;
use ZipArchive;

class ProcedureRecordExportService
{
    public function __construct(
        private readonly ProcedureRecordService $records,
    ) {
    }

    public function buildPrintPayload(int $tenantId, int $procedureId): array
    {
        return $this->records->build($tenantId, $procedureId);
    }

    public function buildZip(int $tenantId, int $procedureId): string
    {
        $data = $this->records->build($tenantId, $procedureId);
        $procedure = $data['procedure'];

        $safeFolio = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($procedure->folio ?? 'tramite'));
        $zipRelative = 'exports/procedures/' . $safeFolio . '_' . $procedureId . '.zip';
        $zipAbsolute = storage_path('app/private/' . $zipRelative);

        if (!is_dir(dirname($zipAbsolute))) {
            mkdir(dirname($zipAbsolute), 0775, true);
        }

        if (file_exists($zipAbsolute)) {
            @unlink($zipAbsolute);
        }

        $zip = new ZipArchive();
        if ($zip->open($zipAbsolute, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            abort(500, 'No se pudo generar el ZIP del expediente.');
        }

        $summaryHtml = view('portal.procedures.record_print', [
            'data' => $data,
            'forExport' => true,
        ])->render();

        $timelineHtml = view('portal.procedures.record_timeline_export', [
            'data' => $data,
        ])->render();

        $zip->addFromString('00_ficha.html', $summaryHtml);
        $zip->addFromString('01_timeline.html', $timelineHtml);

        foreach ($data['stageStates'] as $stage) {
            $stageKey = (string) ($stage->stage_key ?? 'stage');
            $stageFolder = '02_etapas/' . $stageKey;

            $comments = $data['stageComments']->get($stage->id) ?? collect();
            if ($comments->count()) {
                $commentLines = [];
                foreach ($comments as $comment) {
                    $commentLines[] = '[' . ($comment->created_at ?? '—') . '] '
                        . ($comment->comment_type ?? 'nota') . ': '
                        . ($comment->body ?? '');
                }

                $zip->addFromString($stageFolder . '/comentarios.txt', implode(PHP_EOL . PHP_EOL, $commentLines));
            }

            $files = $data['stageAttachments']->get($stage->id) ?? collect();
            foreach ($files as $file) {
                $this->addAttachmentToZip($zip, $file, $stageFolder . '/archivos');
            }
        }

        foreach ($data['requirementAttachments'] as $file) {
            $this->addAttachmentToZip($zip, $file, '03_requisitos');
        }

        $zip->close();

        return $zipAbsolute;
    }

    protected function addAttachmentToZip(ZipArchive $zip, object $file, string $folder): void
    {
        $relativePath = ltrim(str_replace('\\', '/', (string) ($file->file_path ?? '')), '/');
        if ($relativePath === '') {
            return;
        }

        $absolutePath = Storage::disk('local')->path($relativePath);
        if (!is_file($absolutePath)) {
            return;
        }

        $baseName = basename((string) ($file->file_name ?: $relativePath));
        $safeName = preg_replace('/[^A-Za-z0-9\.\-_]/', '_', $baseName) ?: ('archivo_' . ($file->id ?? uniqid()));

        $zip->addFile($absolutePath, $folder . '/' . $safeName);
    }
}