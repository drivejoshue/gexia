<?php

namespace App\Services\History;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

class ProcedureHistoryService
{
    public function record(
        int $procedureId,
        string $event,
        array $data = [],
        ?Authenticatable $actor = null
    ): void {
        $this->recordMany([
            array_merge($data, [
                'procedure_id' => $procedureId,
                'event' => $event,
            ]),
        ], $actor);
    }

    public function recordMany(
        array $entries,
        ?Authenticatable $actor = null
    ): void {
        if (empty($entries)) {
            return;
        }

        $procedureIds = collect($entries)
            ->pluck('procedure_id')
            ->filter()
            ->unique()
            ->values();

        if ($procedureIds->isEmpty()) {
            return;
        }

        $procedures = DB::table('procedures')
            ->whereIn('id', $procedureIds)
            ->select([
                'id',
                'tenant_id',
                'project_id',
                'current_stage_key',
                'status',
            ])
            ->get()
            ->keyBy('id');

        $now = now();
        $rows = [];

        foreach ($entries as $entry) {
            $procedureId = (int) ($entry['procedure_id'] ?? 0);
            $procedure = $procedures->get($procedureId);

            if (!$procedure) {
                continue;
            }

            $rows[] = [
                'tenant_id' => (int) $procedure->tenant_id,
                'project_id' => $procedure->project_id,
                'procedure_id' => $procedure->id,

                'event' => (string) $entry['event'],
                'title' => $entry['title'] ?? null,
                'notes' => $entry['notes'] ?? null,

                'from_stage_key' => $entry['from_stage_key'] ?? null,
                'to_stage_key' => $entry['to_stage_key'] ?? null,

                'status_from' => $entry['status_from'] ?? null,
                'status_to' => $entry['status_to'] ?? null,

                'procedure_requirement_id' => $entry['procedure_requirement_id'] ?? null,
                'requirement_definition_id' => $entry['requirement_definition_id'] ?? null,
                'attachment_id' => $entry['attachment_id'] ?? null,

                'actor_user_id' => $entry['actor_user_id'] ?? ($actor?->id),
                'actor_name' => $entry['actor_name'] ?? ($actor?->name),
                'actor_role' => $entry['actor_role'] ?? null,

                'meta' => $this->encodeMeta($entry['meta'] ?? null),
                'occurred_at' => $entry['occurred_at'] ?? $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!empty($rows)) {
            DB::table('procedure_histories')->insert($rows);
        }
    }

    private function encodeMeta($meta): ?string
    {
        if (empty($meta)) {
            return null;
        }

        return json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}