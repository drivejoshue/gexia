<?php

namespace App\Services\Procedures;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Services\History\ProcedureHistoryService;
use App\Services\Procedures\ProcedureRecordService;

class RegistryClosureService
{   
    public function __construct(
    private readonly ProcedureRecordService $records,
) {
}


    private const STAGE_KEY = 'registry_closure';
    private const RETURN_STAGE_KEY = 'works_evidence';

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
                'p.concluded_at',
                'o.name as organization_name',
                'prj.name as project_name',
            ]);
    }

    public function buildStageSnapshot(int $tenantId, int $procedureId): array
    {
        $procedure = $this->getProcedureDetailOrFail($tenantId, $procedureId);
        $stageState = $this->ensureStageState($procedure);

        $comments = DB::table('procedure_stage_comments')
            ->where('procedure_stage_state_id', $stageState->id)
            ->orderByDesc('id')
            ->get();

        $timeline = DB::table('procedure_histories')
            ->where('procedure_id', $procedureId)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $meta = $this->decodeMeta($stageState->meta);

        return [
            'procedure' => $procedure,
            'stageState' => $stageState,
            'comments' => $comments,
            'timeline' => $timeline,
            'closure' => [
                'result' => $meta['closure_result'] ?? null,
                'annual_ready' => (bool) ($meta['annual_ready'] ?? false),
                'closed_by_name' => $meta['closed_by_name'] ?? null,
                'closed_at' => $meta['closed_at'] ?? null,
            ],
            'can_decide' => $procedure->current_stage_key === self::STAGE_KEY && $stageState->status !== 'completed',
        ];
    }

   public function closePositive(
    int $tenantId,
    int $procedureId,
    int $userId,
    string $userName,
    string $actorRole = 'manager',
    ?string $notes = null,
    ProcedureHistoryService $history,
): void {
    DB::transaction(function () use ($tenantId, $procedureId, $userId, $userName, $actorRole, $notes, $history) {
        $procedure = $this->getProcedureDetailOrFail($tenantId, $procedureId);
        $stageState = $this->ensureStageState($procedure);

        if ($procedure->current_stage_key !== self::STAGE_KEY) {
            abort(422, 'El trámite ya no está en la fase de cierre.');
        }

        if ($stageState->status === 'completed') {
            abort(422, 'La fase de cierre ya fue concluida.');
        }

        if ($notes !== null && trim($notes) !== '') {
            DB::table('procedure_stage_comments')->insert([
                'procedure_stage_state_id' => $stageState->id,
                'author_id' => $userId,
                'comment_type' => 'note',
                'body' => trim($notes),
                'created_at' => now(),
            ]);
        }

        $meta = $this->decodeMeta($stageState->meta);
        $meta['closure_result'] = 'positive';
        $meta['annual_ready'] = true;
        $meta['final_record_ready'] = true;
        $meta['closed_by_user_id'] = $userId;
        $meta['closed_by_name'] = $userName;
        $meta['closed_at'] = now()->toDateTimeString();
        $meta['actor_role'] = $actorRole;

        DB::table('procedure_stage_states')
            ->where('id', $stageState->id)
            ->update([
                'status' => 'completed',
                'completed_at' => now(),
                'is_current' => 1,
                'rejected_at' => null,
                'rejected_reason' => null,
                'meta' => json_encode($meta, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);

        DB::table('procedures')
            ->where('id', $procedure->id)
            ->update([
                'status' => 'closed',
                'current_stage_key' => self::STAGE_KEY,
                'concluded_at' => now(),
                'updated_at' => now(),
            ]);

        $history->recordMany([
            [
                'procedure_id' => (int) $procedureId,
                'event' => 'stage_completed',
                'title' => 'Cierre de registro aprobado',
                'notes' => $notes ?: 'Cierre positivo',
                'from_stage_key' => self::STAGE_KEY,
                'to_stage_key' => self::STAGE_KEY,
                'status_from' => $procedure->status,
                'status_to' => 'closed',
                'actor_user_id' => $userId,
                'actor_name' => $userName,
                'actor_role' => $actorRole,
                'meta' => [
                    'closure_result' => 'positive',
                    'annual_ready' => true,
                    'closed_at' => now()->toDateTimeString(),
                ],
            ],
            [
                'procedure_id' => (int) $procedureId,
                'event' => 'procedure_closed',
                'title' => 'Trámite cerrado en sentido positivo',
                'notes' => $notes ?: 'Listo para ficha completa y ciclo anual',
                'from_stage_key' => self::STAGE_KEY,
                'to_stage_key' => self::STAGE_KEY,
                'status_from' => $procedure->status,
                'status_to' => 'closed',
                'actor_user_id' => $userId,
                'actor_name' => $userName,
                'actor_role' => $actorRole,
                'meta' => [
                    'closure_result' => 'positive',
                    'annual_ready' => true,
                    'closed_by_name' => $userName,
                    'closed_at' => now()->toDateTimeString(),
                ],
            ],
        ]);

        DB::table('procedure_stage_logs')->insert([
            'procedure_id' => $procedureId,
            'from_stage_key' => self::STAGE_KEY,
            'to_stage_key' => self::STAGE_KEY,
            'action_key' => 'closure_positive',
            'notes' => $notes ?: 'Cierre positivo.',
            'actor_id' => $userId,
            'created_at' => now(),
        ]);
    });
}

   public function returnToWorksEvidence(
    int $tenantId,
    int $procedureId,
    int $userId,
    string $userName,
    string $actorRole = 'manager',
    string $notes,
    ProcedureHistoryService $history,
): void {
    DB::transaction(function () use ($tenantId, $procedureId, $userId, $userName, $actorRole, $notes, $history) {
        $procedure = $this->getProcedureDetailOrFail($tenantId, $procedureId);
        $stageState = $this->ensureStageState($procedure);

        if ($procedure->current_stage_key !== self::STAGE_KEY) {
            abort(422, 'El trámite ya no está en la fase de cierre.');
        }

        if (trim($notes) === '') {
            abort(422, 'Debes indicar el motivo del retorno.');
        }

        DB::table('procedure_stage_comments')->insert([
            'procedure_stage_state_id' => $stageState->id,
            'author_id' => $userId,
            'comment_type' => 'note',
            'body' => trim($notes),
            'created_at' => now(),
        ]);

        $meta = $this->decodeMeta($stageState->meta);
        $meta['closure_result'] = 'negative';
        $meta['returned_to_stage_key'] = self::RETURN_STAGE_KEY;
        $meta['closed_by_user_id'] = $userId;
        $meta['closed_by_name'] = $userName;
        $meta['closed_at'] = now()->toDateTimeString();
        $meta['actor_role'] = $actorRole;

        DB::table('procedure_stage_states')
            ->where('id', $stageState->id)
            ->update([
                'status' => 'rejected',
                'rejected_at' => now(),
                'rejected_reason' => trim($notes),
                'is_current' => 0,
                'meta' => json_encode($meta, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);

        $this->createNextCycleStage($procedure, self::RETURN_STAGE_KEY);

        DB::table('procedures')
            ->where('id', $procedure->id)
            ->update([
                'status' => 'returned',
                'current_stage_key' => self::RETURN_STAGE_KEY,
                'concluded_at' => null,
                'updated_at' => now(),
            ]);

        $history->recordMany([
            [
                'procedure_id' => (int) $procedureId,
                'event' => 'stage_rejected',
                'title' => 'Cierre de registro rechazado',
                'notes' => trim($notes),
                'from_stage_key' => self::STAGE_KEY,
                'to_stage_key' => self::RETURN_STAGE_KEY,
                'status_from' => $procedure->status,
                'status_to' => 'returned',
                'actor_user_id' => $userId,
                'actor_name' => $userName,
                'actor_role' => $actorRole,
                'meta' => [
                    'closure_result' => 'negative',
                    'returned_to_stage_key' => self::RETURN_STAGE_KEY,
                    'reason' => trim($notes),
                ],
            ],
            [
                'procedure_id' => (int) $procedureId,
                'event' => 'stage_changed',
                'title' => 'Trámite devuelto a evidencias de obra',
                'notes' => trim($notes),
                'from_stage_key' => self::STAGE_KEY,
                'to_stage_key' => self::RETURN_STAGE_KEY,
                'status_from' => $procedure->status,
                'status_to' => 'returned',
                'actor_user_id' => $userId,
                'actor_name' => $userName,
                'actor_role' => $actorRole,
                'meta' => [
                    'closure_result' => 'negative',
                    'returned_to_stage_key' => self::RETURN_STAGE_KEY,
                    'reason' => trim($notes),
                ],
            ],
        ]);

        DB::table('procedure_stage_logs')->insert([
            'procedure_id' => $procedureId,
            'from_stage_key' => self::STAGE_KEY,
            'to_stage_key' => self::RETURN_STAGE_KEY,
            'action_key' => 'closure_negative',
            'notes' => trim($notes),
            'actor_id' => $userId,
            'created_at' => now(),
        ]);
    });
}

  public function buildFullRecord(int $tenantId, int $procedureId): array
{
    return $this->records->build($tenantId, $procedureId);
}

    private function ensureStageState(object $procedure): object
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
            abort(500, 'No existe configuración para la fase de cierre.');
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

    private function createNextCycleStage(object $procedure, string $stageKey): object
    {
        DB::table('procedure_stage_states')
            ->where('procedure_id', $procedure->id)
            ->where('stage_key', $stageKey)
            ->update([
                'is_current' => 0,
                'updated_at' => now(),
            ]);

        $stageConfig = DB::table('procedure_type_stages')
            ->where('procedure_type_id', $procedure->procedure_type_id)
            ->where('stage_key', $stageKey)
            ->first();

        if (!$stageConfig) {
            abort(500, "No existe configuración para la fase de retorno: {$stageKey}");
        }

        $lastCycle = (int) (DB::table('procedure_stage_states')
            ->where('procedure_id', $procedure->id)
            ->where('stage_key', $stageKey)
            ->max('current_cycle') ?: 0);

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
            'current_cycle' => $lastCycle + 1,
            'is_current' => 1,
            'meta' => json_encode([
                'reopened_from_stage_key' => self::STAGE_KEY,
                'reopened_at' => now()->toDateTimeString(),
            ], JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('procedure_stage_states')->where('id', $id)->first();
    }

    private function getProcedureDetailOrFail(int $tenantId, int $procedureId): object
    {
        $procedure = DB::table('procedures as p')
            ->leftJoin('organizations as o', 'o.id', '=', 'p.organization_id')
            ->leftJoin('projects as prj', 'prj.id', '=', 'p.project_id')
            ->where('p.tenant_id', $tenantId)
            ->where('p.id', $procedureId)
            ->first([
                'p.*',
                'o.name as organization_name',
                'prj.name as project_name',
            ]);

        if (!$procedure) {
            throw (new ModelNotFoundException())->setModel('procedures');
        }

        return $procedure;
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