<?php

namespace App\Services\Timeline;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProcedureTimelineService
{
    public function forProcedure(
        int $tenantId,
        int $procedureId,
        string $mode = 'compact',
        int $limit = 12
    ): array {
        $procedure = $this->loadProcedure($tenantId, $procedureId);
        $stageMap = $this->loadStageMap((int) $procedure->procedure_type_id);
        $stageStates = $this->loadStageStatesIndexed($procedureId);

        $historyRows = DB::table('procedure_histories as h')
            ->where('h.tenant_id', $tenantId)
            ->where('h.procedure_id', $procedureId)
            ->orderByDesc('h.occurred_at')
            ->orderByDesc('h.id')
            ->get();

        $items = collect($historyRows)
            ->map(fn ($row) => $this->normalizeHistoryRow($row, $procedure, $stageMap, $stageStates))
            ->filter()
            ->values();

        $items = $this->dedupe($items);

        if ($mode === 'compact') {
            $items = $this->compactify($items, $limit);
        }

        return [
            'scope' => 'procedure',
            'procedure_id' => (int) $procedure->id,
            'project_id' => (int) $procedure->project_id,
            'current_stage_key' => (string) $procedure->current_stage_key,
            'current_status' => (string) $procedure->status,
            'items' => $items->values()->all(),
        ];
    }

    public function forProject(
        int $tenantId,
        int $projectId,
        ?int $procedureId = null,
        string $mode = 'compact',
        int $limit = 18
    ): array {
        $query = DB::table('procedure_histories as h')
            ->join('procedures as p', 'p.id', '=', 'h.procedure_id')
            ->leftJoin('procedure_types as pt', 'pt.id', '=', 'p.procedure_type_id')
            ->where('h.tenant_id', $tenantId)
            ->where('h.project_id', $projectId);

        if ($procedureId) {
            $query->where('h.procedure_id', $procedureId);
        }

        $rows = $query
            ->orderByDesc('h.occurred_at')
            ->orderByDesc('h.id')
            ->select([
                'h.*',
                'p.folio',
                'p.title as procedure_title',
                'p.status as procedure_status',
                'p.current_stage_key',
                'p.procedure_type_id',
                'pt.name as procedure_type_name',
            ])
            ->get();

        $procedureCache = [];
        $stageMaps = [];
        $stageStatesCache = [];

        $items = collect($rows)
            ->map(function ($row) use (&$procedureCache, &$stageMaps, &$stageStatesCache, $tenantId) {
                if (!isset($procedureCache[$row->procedure_id])) {
                    $procedureCache[$row->procedure_id] = $this->loadProcedure($tenantId, (int) $row->procedure_id);
                }

                $procedure = $procedureCache[$row->procedure_id];
                $procedureTypeId = (int) $procedure->procedure_type_id;

                if (!isset($stageMaps[$procedureTypeId])) {
                    $stageMaps[$procedureTypeId] = $this->loadStageMap($procedureTypeId);
                }

                if (!isset($stageStatesCache[$row->procedure_id])) {
                    $stageStatesCache[$row->procedure_id] = $this->loadStageStatesIndexed((int) $row->procedure_id);
                }

                return $this->normalizeHistoryRow(
                    $row,
                    $procedure,
                    $stageMaps[$procedureTypeId],
                    $stageStatesCache[$row->procedure_id]
                );
            })
            ->filter()
            ->values();

        $items = $this->dedupe($items);

        if ($mode === 'compact') {
            $items = $this->compactify($items, $limit);
        }

        return [
            'scope' => 'project',
            'project_id' => $projectId,
            'items' => $items->values()->all(),
        ];
    }

    protected function loadProcedure(int $tenantId, int $procedureId): object
    {
        $row = DB::table('procedures as p')
            ->leftJoin('procedure_types as pt', 'pt.id', '=', 'p.procedure_type_id')
            ->where('p.tenant_id', $tenantId)
            ->where('p.id', $procedureId)
            ->select([
                'p.id',
                'p.tenant_id',
                'p.project_id',
                'p.procedure_type_id',
                'p.folio',
                'p.title',
                'p.status',
                'p.current_stage_key',
                'p.biologist_started_at',
                'p.biologist_due_at',
                'p.biologist_completed_at',
                'p.biologist_decision',
                'p.biologist_decision_notes',
                'p.biologist_dictamen_attachment_id',
                'p.created_at',
                'p.updated_at',
                'pt.name as procedure_type_name',
            ])
            ->first();

        abort_if(!$row, 404, 'El trámite no existe o no pertenece al tenant actual.');

        return $row;
    }

    protected function loadStageMap(int $procedureTypeId): array
    {
        return DB::table('procedure_type_stages')
            ->where('procedure_type_id', $procedureTypeId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get([
                'id',
                'stage_key',
                'name',
                'stage_type',
                'sort_order',
                'is_initial',
                'is_final',
            ])
            ->mapWithKeys(function ($row) {
                return [
                    (string) $row->stage_key => [
                        'id' => (int) $row->id,
                        'key' => (string) $row->stage_key,
                        'label' => (string) $row->name,
                        'type' => (string) $row->stage_type,
                        'sort_order' => (int) $row->sort_order,
                        'is_initial' => (bool) $row->is_initial,
                        'is_final' => (bool) $row->is_final,
                    ],
                ];
            })
            ->all();
    }

    protected function loadStageStatesIndexed(int $procedureId): array
    {
        $rows = DB::table('procedure_stage_states as s')
            ->leftJoin('procedure_type_stages as pts', 'pts.id', '=', 's.procedure_type_stage_id')
            ->where('s.procedure_id', $procedureId)
            ->orderBy('s.sort_order')
            ->orderByDesc('s.current_cycle')
            ->orderByDesc('s.id')
            ->select([
                's.id',
                's.procedure_id',
                's.procedure_type_stage_id',
                's.stage_key',
                's.stage_name',
                's.status',
                's.current_cycle',
                's.is_current',
                's.started_at',
                's.completed_at',
                's.sort_order',
                'pts.name as catalog_stage_name',
            ])
            ->get();

        $indexed = [];
        foreach ($rows as $row) {
            $key = (string) $row->stage_key;
            if (!isset($indexed[$key])) {
                $indexed[$key] = $row;
            }
        }

        return $indexed;
    }

    protected function normalizeHistoryRow(
        object $row,
        object $procedure,
        array $stageMap,
        array $stageStates
    ): ?array {
        $event = (string) $row->event;

        [$tag, $color, $icon, $group] = $this->visualMetaForEvent($event);

        $effectiveStageKey = $row->to_stage_key
            ?: $row->from_stage_key
            ?: $procedure->current_stage_key
            ?: null;

        $stageLabel = $effectiveStageKey && isset($stageMap[$effectiveStageKey])
            ? $stageMap[$effectiveStageKey]['label']
            : ($effectiveStageKey ? Str::headline(str_replace('_', ' ', (string) $effectiveStageKey)) : 'General');

        $occurredAt = $row->occurred_at ? Carbon::parse($row->occurred_at) : null;

        $title = $this->buildShortTitle($row, $event, $stageMap);
        $subtitle = $this->buildSubtitle($row, $event, $stageMap);

        if (!$title) {
            return null;
        }

        $meta = null;
        if (!empty($row->meta)) {
            try {
                $meta = is_array($row->meta) ? $row->meta : json_decode((string) $row->meta, true, 512, JSON_THROW_ON_ERROR);
            } catch (\Throwable) {
                $meta = null;
            }
        }

        $stateRow = $effectiveStageKey && isset($stageStates[$effectiveStageKey])
            ? $stageStates[$effectiveStageKey]
            : null;

       $meta = $this->decodeMeta($row->meta ?? null);

return [
    'id' => 'h-' . (int) $row->id,
    'history_id' => (int) $row->id,
    'procedure_id' => (int) $row->procedure_id,
    'project_id' => (int) $row->project_id,

    'attachment_id' => $row->attachment_id ? (int) $row->attachment_id : null,
    'procedure_requirement_id' => $row->procedure_requirement_id ? (int) $row->procedure_requirement_id : null,
    'requirement_definition_id' => $row->requirement_definition_id ? (int) $row->requirement_definition_id : null,

    'file_name' => $meta['file_name'] ?? null,
    'document_key' => $meta['document_key'] ?? null,
    'document_label' => $meta['document_label']
        ?? $meta['requirement_name']
        ?? null,

    'auto_reused' => (bool)($meta['auto_reused'] ?? false),
    'has_file' => !empty($row->attachment_id),

    'folio' => $procedure->folio ?? null,
    'procedure_type_name' => $procedure->procedure_type_name ?? null,

    'occurred_at' => $occurredAt?->toDateTimeString(),
    'date_short' => $occurredAt ? $occurredAt->format('d/m H:i') : '—',
    'date_full' => $occurredAt ? $occurredAt->format('d/m/Y H:i') : null,

    'event' => $event,
    'group' => $group,
    'tag' => $tag,
    'color' => $color,
    'icon' => $icon,

    'stage_key' => $effectiveStageKey,
    'stage_label' => $stageLabel,

    'title' => $title,
    'subtitle' => $subtitle,
    'description' => $row->notes ?: null,

    'actor_name' => $row->actor_name ?: null,
    'actor_role' => $row->actor_role ?: null,

    'status_from' => $row->status_from ?: null,
    'status_to' => $row->status_to ?: null,
    'from_stage_key' => $row->from_stage_key ?: null,
    'to_stage_key' => $row->to_stage_key ?: null,

    'meta' => $meta,
    'state_status' => $stateRow?->status,
    'state_cycle' => $stateRow?->current_cycle,
    'is_current_marker' => $effectiveStageKey === $procedure->current_stage_key,
];
    }

   protected function visualMetaForEvent(string $event): array
{
    return match ($event) {
        'stage_changed' => ['FASE', 'blue', 'git-branch', 'stage'],

        'validation_approved',
        'requirement_approved',
        'approved',
        'completed',
        'closed' => ['OK', 'green', 'circle-check', 'validation'],

        'requirement_uploaded',
        'requirement_reused',
        'requirement_resubmitted',
        'stage_document_uploaded',
        'biologist_support_document_uploaded',
        'biologist_dictamen_uploaded' => ['DOC', 'indigo', 'file-text', 'document'],

        'biologist_payment_recorded' => ['PAGO', 'amber', 'receipt-2', 'payment'],

        'returned',
        'returned_to_applicant' => ['DEV', 'orange', 'corner-down-left', 'rejection'],

        'rejected',
        'validation_rejected',
        'requirement_rejected',
        'biologist_review_rejected' => ['RECH', 'red', 'alert-circle', 'rejection'],

        'created',
        'submitted' => ['ALTA', 'gray', 'sparkles', 'creation'],

        default => ['MOV', 'gray', 'history', 'general'],
    };
}

    protected function buildShortTitle(object $row, string $event, array $stageMap): ?string
{
    return match ($event) {
        'stage_changed' => $this->formatStageTransition($row->from_stage_key, $row->to_stage_key, $stageMap),

        'validation_approved' => 'Validación documental concluida',
        'requirement_approved' => $this->metaRequirementName($row) ?: 'Documento aprobado',

        'requirement_uploaded' => $this->metaRequirementName($row)
            ? 'Archivo subido · ' . $this->metaRequirementName($row)
            : 'Archivo subido',

        'requirement_resubmitted' => $this->metaRequirementName($row)
            ? 'Archivo corregido · ' . $this->metaRequirementName($row)
            : 'Archivo corregido',

        'requirement_reused' => $this->metaRequirementName($row)
            ? 'Documento reusable · ' . $this->metaRequirementName($row)
            : 'Documento reusable',

        'stage_document_uploaded' => $this->metaSupportDocLabel($row) ?: 'Documento de etapa cargado',

        'returned_to_applicant' => $row->title ?: 'Trámite devuelto al solicitante',
        'returned' => $row->title ?: 'Trámite devuelto',
        'submitted' => $row->title ?: 'Solicitud enviada',
        'created' => $row->title ?: 'Trámite creado',

        'biologist_payment_recorded' => $this->metaPaymentLabel($row) ?: ($row->title ?: 'Pago registrado'),
        'biologist_support_document_uploaded' => $this->metaSupportDocLabel($row) ?: ($row->title ?: 'Documento complementario'),
        'biologist_dictamen_uploaded' => 'Dictamen biológico cargado',
        'biologist_review_approved' => 'Dictamen aprobado',
        'biologist_review_rejected' => 'Dictamen rechazado',

        default => $row->title ?: Str::headline(str_replace('_', ' ', $event)),
    };
}

    protected function buildSubtitle(object $row, string $event, array $stageMap): ?string
    {
        return match ($event) {
            'validation_approved' => $this->formatStageTransition($row->from_stage_key, $row->to_stage_key, $stageMap),
            'biologist_review_approved' => $this->formatStageTransition($row->from_stage_key, $row->to_stage_key, $stageMap),
            'stage_changed' => $row->notes ?: null,
            default => null,
        };
    }

    protected function formatStageTransition(?string $from, ?string $to, array $stageMap): ?string
    {
        if (!$from && !$to) {
            return null;
        }

        $fromLabel = $from && isset($stageMap[$from])
            ? $stageMap[$from]['label']
            : ($from ? Str::headline(str_replace('_', ' ', $from)) : '—');

        $toLabel = $to && isset($stageMap[$to])
            ? $stageMap[$to]['label']
            : ($to ? Str::headline(str_replace('_', ' ', $to)) : '—');

        if ($from === $to) {
            return $toLabel;
        }

        return $fromLabel . ' → ' . $toLabel;
    }

    protected function metaRequirementName(object $row): ?string
    {
        $meta = $this->decodeMeta($row->meta ?? null);
        return $meta['requirement_name'] ?? null;
    }

    protected function metaPaymentLabel(object $row): ?string
    {
        $meta = $this->decodeMeta($row->meta ?? null);
        return $meta['payment_label'] ?? null;
    }

    protected function metaSupportDocLabel(object $row): ?string
    {
        $meta = $this->decodeMeta($row->meta ?? null);
        if (!empty($meta['document_label'])) {
            return $meta['document_label'];
        }

        if (!empty($meta['document_key'])) {
            return Str::headline(str_replace('_', ' ', (string) $meta['document_key']));
        }

        return null;
    }

    protected function decodeMeta(mixed $meta): array
    {
        if (is_array($meta)) {
            return $meta;
        }

        if (!is_string($meta) || trim($meta) === '') {
            return [];
        }

        try {
            $decoded = json_decode($meta, true, 512, JSON_THROW_ON_ERROR);
            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable) {
            return [];
        }
    }

    protected function dedupe(Collection $items): Collection
    {
        $result = collect();

        foreach ($items as $item) {
            $prev = $result->last();

            if ($prev && $this->shouldCollapse($prev, $item)) {
                continue;
            }

            $result->push($item);
        }

        return $result->values();
    }

    protected function shouldCollapse(array $prev, array $current): bool
    {
        if ($prev['procedure_id'] !== $current['procedure_id']) {
            return false;
        }

        $pairA = [$prev['event'], $current['event']];
        $sameTransition = ($prev['from_stage_key'] === $current['from_stage_key'])
            && ($prev['to_stage_key'] === $current['to_stage_key']);

        if ($sameTransition && $pairA === ['stage_changed', 'validation_approved']) {
            return true;
        }

        if ($sameTransition && $pairA === ['validation_approved', 'stage_changed']) {
            return true;
        }

        if (
            $prev['event'] === $current['event']
            && $prev['title'] === $current['title']
            && $prev['date_short'] === $current['date_short']
        ) {
            return true;
        }

        return false;
    }

    protected function compactify(Collection $items, int $limit): Collection
    {
        return $items
            ->take($limit)
            ->map(function (array $item) {
                $item['compact_line'] = trim(
                    ($item['tag'] ? $item['tag'] . ' · ' : '')
                    . ($item['date_short'] ?: '')
                );

                return $item;
            })
            ->values();
    }
}