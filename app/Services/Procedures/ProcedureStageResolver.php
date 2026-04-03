<?php

namespace App\Services\Procedures;

use App\Models\Procedure;
use App\Models\ProcedureStageState;
use App\Models\User;
use App\Services\History\ProcedureHistoryService;
use Illuminate\Support\Facades\DB;

class ProcedureStageResolver
{
    public function __construct(
        protected ProcedureHistoryService $history
    ) {}

    public function currentStage(int $procedureTypeId, ?string $stageKey): ?object
    {
        if (!$stageKey) {
            return null;
        }

        return DB::table('procedure_type_stages')
            ->where('procedure_type_id', $procedureTypeId)
            ->where('stage_key', $stageKey)
            ->first();
    }

    public function nextStage(int $procedureTypeId, ?string $currentStageKey): ?object
    {
        $current = $this->currentStage($procedureTypeId, $currentStageKey);

        if (!$current) {
            return DB::table('procedure_type_stages')
                ->where('procedure_type_id', $procedureTypeId)
                ->where('is_initial', 1)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->first();
        }

        if ((int) ($current->is_final ?? 0) === 1) {
            return null;
        }

        return DB::table('procedure_type_stages')
            ->where('procedure_type_id', $procedureTypeId)
            ->where(function ($q) use ($current) {
                $q->where('sort_order', '>', $current->sort_order)
                    ->orWhere(function ($qq) use ($current) {
                        $qq->where('sort_order', '=', $current->sort_order)
                           ->where('id', '>', $current->id);
                    });
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();
    }

    public function rejectTargetStage(int $procedureTypeId, ?string $currentStageKey): ?object
    {
        $current = $this->currentStage($procedureTypeId, $currentStageKey);

        if (!$current || empty($current->reject_to_stage_key)) {
            return null;
        }

        return DB::table('procedure_type_stages')
            ->where('procedure_type_id', $procedureTypeId)
            ->where('stage_key', $current->reject_to_stage_key)
            ->first();
    }

    public function transitionToNext(
        Procedure $procedure,
        ?User $actor = null,
        ?string $notes = null,
        ?string $event = 'stage_changed',
        ?string $title = 'Trámite avanzado a la siguiente fase',
        ?string $statusTo = null,
        string $actorRole = 'manager'
    ): ?object {
        return $this->transition(
            procedure: $procedure,
            targetStage: $this->nextStage($procedure->procedure_type_id, $procedure->current_stage_key),
            actor: $actor,
            notes: $notes,
            event: $event,
            title: $title,
            statusTo: $statusTo,
            actorRole: $actorRole
        );
    }

    public function transitionToRejectTarget(
        Procedure $procedure,
        ?User $actor = null,
        ?string $notes = null,
        ?string $event = 'stage_rejected',
        ?string $title = 'Trámite regresado a etapa previa',
        ?string $statusTo = 'returned',
        string $actorRole = 'manager'
    ): ?object {
        return $this->transition(
            procedure: $procedure,
            targetStage: $this->rejectTargetStage($procedure->procedure_type_id, $procedure->current_stage_key),
            actor: $actor,
            notes: $notes,
            event: $event,
            title: $title,
            statusTo: $statusTo,
            actorRole: $actorRole
        );
    }

    public function transition(
        Procedure $procedure,
        ?object $targetStage,
        ?User $actor = null,
        ?string $notes = null,
        ?string $event = 'stage_changed',
        ?string $title = 'Trámite movido de etapa',
        ?string $statusTo = null,
        string $actorRole = 'manager'
    ): ?object {
        $fromStageKey = $procedure->current_stage_key;
        $statusFrom = $procedure->status;

        return DB::transaction(function () use (
            $procedure,
            $targetStage,
            $actor,
            $notes,
            $event,
            $title,
            $statusTo,
            $actorRole,
            $fromStageKey,
            $statusFrom
        ) {
            DB::table('procedure_stage_states')
                ->where('procedure_id', $procedure->id)
                ->where('is_current', 1)
                ->update([
                    'is_current' => 0,
                    'status' => DB::raw("
                        CASE
                            WHEN status = 'active' THEN 'completed'
                            ELSE status
                        END
                    "),
                    'completed_at' => DB::raw("
                        CASE
                            WHEN completed_at IS NULL THEN NOW()
                            ELSE completed_at
                        END
                    "),
                    'updated_at' => now(),
                ]);

            if (!$targetStage) {
                $newStatus = $statusTo ?: 'approved';

                DB::table('procedures')
                    ->where('id', $procedure->id)
                    ->update([
                        'current_stage_key' => $fromStageKey,
                        'status' => $newStatus,
                        'concluded_at' => now(),
                        'updated_at' => now(),
                    ]);

                $this->writeStageLog(
                    procedureId: (int) $procedure->id,
                    fromStageKey: $fromStageKey,
                    toStageKey: null,
                    actionKey: $event,
                    notes: $notes,
                    actorId: $actor?->id
                );

                $this->history->record(
                    procedureId: (int) $procedure->id,
                    event: $event,
                    data: [
                        'title' => $title,
                        'notes' => $notes,
                        'from_stage_key' => $fromStageKey,
                        'to_stage_key' => null,
                        'status_from' => $statusFrom,
                        'status_to' => $newStatus,
                        'actor_role' => $actorRole,
                    ],
                    actor: $actor
                );

                $procedure->status = $newStatus;
                $procedure->concluded_at = now();

                return null;
            }

            $existingNext = ProcedureStageState::query()
                ->where('procedure_id', $procedure->id)
                ->where('stage_key', $targetStage->stage_key)
                ->orderByDesc('current_cycle')
                ->first();

            if (!$existingNext) {
                ProcedureStageState::query()->create([
                    'procedure_id' => $procedure->id,
                    'procedure_type_stage_id' => $targetStage->id,
                    'stage_key' => $targetStage->stage_key,
                    'stage_name' => $targetStage->name,
                    'sort_order' => (int) $targetStage->sort_order,
                    'responsible_role_id' => $targetStage->responsible_role_id,
                    'status' => 'active',
                    'sla_days' => $targetStage->sla_days,
                    'use_business_days' => (int) ($targetStage->use_business_days ?? 0),
                    'due_at' => null,
                    'started_at' => now(),
                    'completed_at' => null,
                    'rejected_at' => null,
                    'rejected_reason' => null,
                    'current_cycle' => 1,
                    'is_current' => 1,
                    'meta' => null,
                ]);
            } else {
                $existingNext->status = 'active';
                $existingNext->is_current = 1;
                $existingNext->started_at = $existingNext->started_at ?: now();
                $existingNext->updated_at = now();
                $existingNext->save();
            }

            $newStatus = $statusTo ?: 'in_review';

            DB::table('procedures')
                ->where('id', $procedure->id)
                ->update([
                    'current_stage_key' => $targetStage->stage_key,
                    'status' => $newStatus,
                    'updated_at' => now(),
                ]);

            $this->writeStageLog(
                procedureId: (int) $procedure->id,
                fromStageKey: $fromStageKey,
                toStageKey: $targetStage->stage_key,
                actionKey: $event,
                notes: $notes,
                actorId: $actor?->id
            );

            $this->history->record(
                procedureId: (int) $procedure->id,
                event: $event,
                data: [
                    'title' => $title,
                    'notes' => $notes,
                    'from_stage_key' => $fromStageKey,
                    'to_stage_key' => $targetStage->stage_key,
                    'status_from' => $statusFrom,
                    'status_to' => $newStatus,
                    'actor_role' => $actorRole,
                    'meta' => [
                        'next_stage_name' => $targetStage->name ?? null,
                    ],
                ],
                actor: $actor
            );

            $procedure->current_stage_key = $targetStage->stage_key;
            $procedure->status = $newStatus;

            return $targetStage;
        });
    }

    private function writeStageLog(
        int $procedureId,
        ?string $fromStageKey,
        ?string $toStageKey,
        string $actionKey,
        ?string $notes,
        ?int $actorId
    ): void {
        DB::table('procedure_stage_logs')->insert([
            'procedure_id' => $procedureId,
            'from_stage_key' => $fromStageKey,
            'to_stage_key' => $toStageKey,
            'action_key' => $actionKey,
            'notes' => $notes,
            'actor_id' => $actorId,
            'created_at' => now(),
        ]);
    }
}