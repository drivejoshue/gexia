<?php

declare(strict_types=1);

namespace App\Services\Attachments;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class ProcedureDocumentIndexService
{
    public function documentsGroupedByStage(int $tenantId, int $procedureId): array
    {
        $documentNameMap = $this->documentNameMap($tenantId, $procedureId);

        $genericDocs = DB::table('attachments as a')
            ->leftJoin('procedure_stage_states as pss', 'pss.id', '=', 'a.procedure_stage_state_id')
            ->where('a.tenant_id', $tenantId)
            ->where(function ($q) use ($procedureId) {
                $q->where('a.procedure_id', $procedureId)
                  ->orWhere('pss.procedure_id', $procedureId);
            })
            ->whereIn('a.scope_type', ['stage', 'deliverable', 'public_upload'])
            ->orderBy('a.id')
            ->select([
                DB::raw('COALESCE(pss.stage_key, "") as stage_key'),
                'a.id',
                'a.document_key',
                'a.file_name',
                'a.original_name',
                'a.created_at',
            ])
            ->get()
            ->map(function ($row) use ($documentNameMap) {
                $stageKey = (string) ($row->stage_key ?? '');

                $label = $documentNameMap[$stageKey][$row->document_key]
                    ?? $this->fallbackDocumentLabel($stageKey, (string) $row->document_key);

                return (object) [
                    'stage_key' => $stageKey,
                    'attachment_id' => (int) $row->id,
                    'document_key' => (string) $row->document_key,
                    'label' => $label,
                    'file_name' => $row->file_name,
                    'original_name' => $row->original_name,
                    'uploaded_at' => $row->created_at,
                    'view_url' => $this->attachmentViewUrl((int) $row->id),
                    'download_url' => $this->attachmentDownloadUrl((int) $row->id),
                ];
            });

        $biologistDocs = $this->biologistDocuments($tenantId, $procedureId);

        $docs = $genericDocs
            ->merge($biologistDocs)
            ->filter(fn ($doc) => !empty($doc->stage_key));

        return $docs
            ->groupBy('stage_key')
            ->map(fn (Collection $items) => $items
                ->unique(fn ($doc) => implode('|', [
                    $doc->attachment_id,
                    $doc->stage_key,
                    $doc->document_key,
                    $doc->file_name,
                ]))
                ->values()
            )
            ->toArray();
    }

    public function stageCommentsGrouped(int $procedureId): array
    {
        if (!DB::getSchemaBuilder()->hasTable('procedure_stage_comments')) {
            return [];
        }

        return DB::table('procedure_stage_comments as c')
            ->join('procedure_stage_states as s', 's.id', '=', 'c.procedure_stage_state_id')
            ->where('s.procedure_id', $procedureId)
            ->orderByDesc('c.created_at')
            ->select([
                's.stage_key',
                'c.comment_type',
                'c.body',
                'c.created_at',
            ])
            ->get()
            ->map(fn ($comment) => (object) [
                'stage_key' => $comment->stage_key,
                'title' => null,
                'body' => $comment->body,
                'created_at' => $comment->created_at,
                'comment_type' => $comment->comment_type,
            ])
            ->groupBy('stage_key')
            ->map(fn (Collection $items) => $items
                ->unique(fn ($comment) => implode('|', [
                    $comment->created_at,
                    $comment->comment_type,
                    $comment->body,
                ]))
                ->values()
            )
            ->toArray();
    }

    private function biologistDocuments(int $tenantId, int $procedureId): Collection
    {
        $procedure = DB::table('procedures')
            ->where('tenant_id', $tenantId)
            ->where('id', $procedureId)
            ->select([
                'id',
                'biologist_dictamen_attachment_id',
            ])
            ->first();

        if (!$procedure) {
            return collect();
        }

        $biologistKeys = array_keys($this->biologistDocumentMap());

        return DB::table('attachments as a')
            ->where('a.tenant_id', $tenantId)
            ->where('a.procedure_id', $procedureId)
            ->where('a.scope_type', 'stage')
            ->where(function ($q) use ($procedure, $biologistKeys) {
                $q->whereIn('a.document_key', $biologistKeys);

                if (!empty($procedure->biologist_dictamen_attachment_id)) {
                    $q->orWhere('a.id', (int) $procedure->biologist_dictamen_attachment_id);
                }
            })
            ->orderBy('a.id')
            ->select([
                'a.id',
                'a.document_key',
                'a.file_name',
                'a.original_name',
                'a.created_at',
            ])
            ->get()
            ->map(function ($row) {
                $stageKey = 'biologist_review';
                $label = $this->fallbackDocumentLabel($stageKey, (string) $row->document_key);

                return (object) [
                    'stage_key' => $stageKey,
                    'attachment_id' => (int) $row->id,
                    'document_key' => (string) $row->document_key,
                    'label' => $label,
                    'file_name' => $row->file_name,
                    'original_name' => $row->original_name,
                    'uploaded_at' => $row->created_at,
                    'view_url' => $this->attachmentViewUrl((int) $row->id),
                    'download_url' => $this->attachmentDownloadUrl((int) $row->id),
                ];
            });
    }

    private function attachmentViewUrl(int $attachmentId): ?string
    {
        if (request()?->routeIs('portal.*') && Route::has('portal.attachments.view')) {
            return route('portal.attachments.view', ['attachment' => $attachmentId]);
        }

        if (request()?->routeIs('applicant.*') && Route::has('applicant.attachments.view')) {
            return route('applicant.attachments.view', ['attachment' => $attachmentId]);
        }

        if (Route::has('portal.attachments.view')) {
            return route('portal.attachments.view', ['attachment' => $attachmentId]);
        }

        if (Route::has('applicant.attachments.view')) {
            return route('applicant.attachments.view', ['attachment' => $attachmentId]);
        }

        if (Route::has('portal.validation.attachments.view')) {
            return route('portal.validation.attachments.view', ['attachment' => $attachmentId]);
        }

        return url('/solicitante/attachments/' . $attachmentId . '/view');
    }

    private function attachmentDownloadUrl(int $attachmentId): ?string
    {
        if (request()?->routeIs('portal.*') && Route::has('portal.attachments.download')) {
            return route('portal.attachments.download', ['attachment' => $attachmentId]);
        }

        if (request()?->routeIs('applicant.*') && Route::has('applicant.attachments.download')) {
            return route('applicant.attachments.download', ['attachment' => $attachmentId]);
        }

        if (Route::has('portal.attachments.download')) {
            return route('portal.attachments.download', ['attachment' => $attachmentId]);
        }

        if (Route::has('applicant.attachments.download')) {
            return route('applicant.attachments.download', ['attachment' => $attachmentId]);
        }

        return url('/solicitante/attachments/' . $attachmentId . '/download');
    }

    private function documentNameMap(int $tenantId, int $procedureId): array
    {
        $rows = DB::table('procedure_stage_states as pss')
            ->join('procedure_type_stage_documents as ptsd', 'ptsd.procedure_type_stage_id', '=', 'pss.procedure_type_stage_id')
            ->join('procedures as pr', 'pr.id', '=', 'pss.procedure_id')
            ->where('pss.procedure_id', $procedureId)
            ->where('pr.tenant_id', $tenantId)
            ->orderBy('ptsd.sort_order')
            ->select([
                'pss.stage_key',
                'ptsd.document_key',
                'ptsd.name',
            ])
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[$row->stage_key][$row->document_key] = $row->name;
        }

        foreach ($this->biologistDocumentMap() as $documentKey => $label) {
            $map['biologist_review'][$documentKey] = $map['biologist_review'][$documentKey] ?? $label;
        }

        return $map;
    }

    private function fallbackDocumentLabel(string $stageKey, string $documentKey): string
    {
        if ($stageKey === 'biologist_review') {
            return $this->biologistDocumentMap()[$documentKey]
                ?? Str::of($documentKey ?: 'DOCUMENTO')->replace('_', ' ')->lower()->title()->toString();
        }

        return Str::of($documentKey ?: 'DOCUMENTO')
            ->replace('_', ' ')
            ->lower()
            ->title()
            ->toString();
    }

    private function biologistDocumentMap(): array
    {
        return [
            'BIOLOGIST_DICTAMEN' => 'Dictamen / certificación técnica',
            'RIGHTS_CAPTURE_LINE' => 'Pago de derechos · Línea de captura',
            'RIGHTS_PAYMENT_RECEIPT' => 'Pago de derechos · Comprobante de pago',
            'PROVIDER_INVOICE_PDF' => 'Pago de proveedor · Factura PDF',
            'PROVIDER_INVOICE_XML' => 'Pago de proveedor · XML',
            'PROVIDER_PAYMENT_RECEIPT' => 'Pago de proveedor · Comprobante de pago',
        ];
    }
}