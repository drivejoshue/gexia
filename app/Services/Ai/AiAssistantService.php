<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;
use Illuminate\Support\Facades\Schema;

class AiAssistantService
{
    public function __construct(
        protected DeepSeekClient $client,
    ) {
    }

    public function getSettings(int $tenantId): object
    {
        $settings = DB::table('tenant_ai_settings')
            ->where('tenant_id', $tenantId)
            ->first();

        if (! $settings) {
            throw ValidationException::withMessages([
                'ai' => 'El tenant no tiene configuración de IA.',
            ]);
        }

        return $settings;
    }

    public function usage(int $tenantId): array
    {
        $timezone = DB::table('tenant_settings')
            ->where('tenant_id', $tenantId)
            ->value('timezone') ?: config('app.timezone', 'America/Mexico_City');

        $now = now($timezone);

        $dailyUsed = DB::table('ai_query_logs')
            ->where('tenant_id', $tenantId)
            ->where('status', 'ok')
            ->whereDate('created_at', $now->toDateString())
            ->count();

        $monthlyUsed = DB::table('ai_query_logs')
            ->where('tenant_id', $tenantId)
            ->where('status', 'ok')
            ->whereYear('created_at', $now->year)
            ->whereMonth('created_at', $now->month)
            ->count();

        return [
            'daily_used'   => $dailyUsed,
            'monthly_used' => $monthlyUsed,
            'timezone'     => $timezone,
        ];
    }

    public function ask(int $tenantId, ?int $userId, array $data): array
    {
        $settings = $this->getSettings($tenantId);

        $question = trim((string) ($data['question'] ?? ''));
        $mode = ($data['mode'] ?? 'chat') === 'reasoning' ? 'reasoning' : 'chat';
        $projectId = ! empty($data['project_id']) ? (int) $data['project_id'] : null;
        $procedureId = ! empty($data['procedure_id']) ? (int) $data['procedure_id'] : null;

        if ($question === '') {
            throw ValidationException::withMessages([
                'question' => 'Escribe una consulta válida.',
            ]);
        }

        $intent = $this->normalizeIntent($question);

        if (! $settings->enabled) {
            $this->logQuery(
                tenantId: $tenantId,
                userId: $userId,
                question: $question,
                normalizedIntent: $intent,
                sourcesUsed: 'none',
                modelUsed: null,
                status: 'blocked',
                responseMs: null,
                promptTokens: null,
                completionTokens: null,
                totalTokens: null,
                responsePreview: 'IA desactivada por SysAdmin.'
            );

            throw ValidationException::withMessages([
                'ai' => 'La IA está desactivada para este tenant.',
            ]);
        }

        $usage = $this->usage($tenantId);
        $isUnlimited = $this->isUnlimitedPlan($settings);

        if (! $isUnlimited && $usage['daily_used'] >= (int) $settings->daily_query_limit) {
            $this->logQuery(
                tenantId: $tenantId,
                userId: $userId,
                question: $question,
                normalizedIntent: $intent,
                sourcesUsed: 'quota',
                modelUsed: null,
                status: 'blocked',
                responseMs: null,
                promptTokens: null,
                completionTokens: null,
                totalTokens: null,
                responsePreview: 'Límite diario alcanzado.'
            );

            throw ValidationException::withMessages([
                'ai' => 'Se alcanzó el límite diario de consultas.',
            ]);
        }

        if (! $isUnlimited && $usage['monthly_used'] >= (int) $settings->monthly_query_limit) {
            $this->logQuery(
                tenantId: $tenantId,
                userId: $userId,
                question: $question,
                normalizedIntent: $intent,
                sourcesUsed: 'quota',
                modelUsed: null,
                status: 'blocked',
                responseMs: null,
                promptTokens: null,
                completionTokens: null,
                totalTokens: null,
                responsePreview: 'Límite mensual alcanzado.'
            );

            throw ValidationException::withMessages([
                'ai' => 'Se alcanzó el límite mensual de consultas.',
            ]);
        }

        $context = $this->buildContext($tenantId, $question, $intent, $settings, $projectId, $procedureId);

        $model = $mode === 'reasoning'
            ? (string) ($settings->model_reasoning ?: 'deepseek-reasoner')
            : (string) ($settings->model_default ?: 'deepseek-chat');

        $systemPrompt = $this->buildSystemPrompt($settings);
        $userPrompt = $this->buildUserPrompt($question, $context['text']);

        $startedAt = microtime(true);

        try {
            $json = $this->client->chat([
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt],
            ], $model, [
                'temperature' => $mode === 'reasoning' ? 0.08 : 0.18,
                'max_tokens'  => $mode === 'reasoning' ? 2600 : 1400,
            ]);

            $answer = trim((string) data_get($json, 'choices.0.message.content', ''));
            $usageJson = data_get($json, 'usage', []);
            $responseMs = (int) round((microtime(true) - $startedAt) * 1000);

            if ($answer === '') {
                throw new \RuntimeException('La respuesta de DeepSeek llegó vacía.');
            }

            $answer = $this->sanitizeAnswer($answer);

            $this->logQuery(
                tenantId: $tenantId,
                userId: $userId,
                question: $question,
                normalizedIntent: $intent,
                sourcesUsed: implode(',', $context['sources']),
                modelUsed: $model,
                status: 'ok',
                responseMs: $responseMs,
                promptTokens: data_get($usageJson, 'prompt_tokens'),
                completionTokens: data_get($usageJson, 'completion_tokens'),
                totalTokens: data_get($usageJson, 'total_tokens'),
                responsePreview: Str::limit(strip_tags($answer), 1000, '')
            );

            $usageAfter = $this->usage($tenantId);

            return [
                'answer' => $answer,
                'model' => $model,
                'intent' => $intent,
                'sources' => $context['sources'],
                'daily_used' => $usageAfter['daily_used'],
                'monthly_used' => $usageAfter['monthly_used'],
                'daily_limit' => (int) $settings->daily_query_limit,
                'monthly_limit' => (int) $settings->monthly_query_limit,
                'daily_limit_label' => $this->limitLabel((int) $settings->daily_query_limit, $isUnlimited),
                'monthly_limit_label' => $this->limitLabel((int) $settings->monthly_query_limit, $isUnlimited),
                'is_unlimited' => $isUnlimited,
            ];
        } catch (Throwable $e) {
            $responseMs = (int) round((microtime(true) - $startedAt) * 1000);

            $this->logQuery(
                tenantId: $tenantId,
                userId: $userId,
                question: $question,
                normalizedIntent: $intent,
                sourcesUsed: implode(',', $context['sources'] ?? []),
                modelUsed: $model ?? null,
                status: 'error',
                responseMs: $responseMs,
                promptTokens: null,
                completionTokens: null,
                totalTokens: null,
                responsePreview: Str::limit($e->getMessage(), 1000, '')
            );

            throw $e;
        }
    }


    public function askApplicant(int $tenantId, int $userId, array $data): array
{
    $settings = $this->getSettings($tenantId);

    $question = trim((string) ($data['question'] ?? ''));
    $mode = ($data['mode'] ?? 'chat') === 'reasoning' ? 'reasoning' : 'chat';
    $projectId = ! empty($data['project_id']) ? (int) $data['project_id'] : null;
    $procedureId = ! empty($data['procedure_id']) ? (int) $data['procedure_id'] : null;

    if ($question === '') {
        throw ValidationException::withMessages([
            'question' => 'Escribe una consulta válida.',
        ]);
    }

    $intent = $this->normalizeIntent($question);

    if (! $settings->enabled) {
        $this->logQuery(
            tenantId: $tenantId,
            userId: $userId,
            question: $question,
            normalizedIntent: $intent,
            sourcesUsed: 'none',
            modelUsed: null,
            status: 'blocked',
            responseMs: null,
            promptTokens: null,
            completionTokens: null,
            totalTokens: null,
            responsePreview: 'IA desactivada por SysAdmin.'
        );

        throw ValidationException::withMessages([
            'ai' => 'La IA está desactivada para este tenant.',
        ]);
    }

    $usage = $this->usage($tenantId);
    $isUnlimited = $this->isUnlimitedPlan($settings);

    if (! $isUnlimited && $usage['daily_used'] >= (int) $settings->daily_query_limit) {
        $this->logQuery(
            tenantId: $tenantId,
            userId: $userId,
            question: $question,
            normalizedIntent: $intent,
            sourcesUsed: 'quota',
            modelUsed: null,
            status: 'blocked',
            responseMs: null,
            promptTokens: null,
            completionTokens: null,
            totalTokens: null,
            responsePreview: 'Límite diario alcanzado.'
        );

        throw ValidationException::withMessages([
            'ai' => 'Se alcanzó el límite diario de consultas.',
        ]);
    }

    if (! $isUnlimited && $usage['monthly_used'] >= (int) $settings->monthly_query_limit) {
        $this->logQuery(
            tenantId: $tenantId,
            userId: $userId,
            question: $question,
            normalizedIntent: $intent,
            sourcesUsed: 'quota',
            modelUsed: null,
            status: 'blocked',
            responseMs: null,
            promptTokens: null,
            completionTokens: null,
            totalTokens: null,
            responsePreview: 'Límite mensual alcanzado.'
        );

        throw ValidationException::withMessages([
            'ai' => 'Se alcanzó el límite mensual de consultas.',
        ]);
    }

    $context = $this->buildContextApplicant(
        $tenantId,
        $userId,
        $question,
        $intent,
        $settings,
        $projectId,
        $procedureId
    );

    $model = $mode === 'reasoning'
        ? (string) ($settings->model_reasoning ?: 'deepseek-reasoner')
        : (string) ($settings->model_default ?: 'deepseek-chat');

    $systemPrompt = $this->buildSystemPrompt($settings);
    $userPrompt = $this->buildUserPrompt($question, $context['text']);

    $startedAt = microtime(true);

    try {
        $json = $this->client->chat([
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
        ], $model, [
            'temperature' => $mode === 'reasoning' ? 0.08 : 0.18,
            'max_tokens'  => $mode === 'reasoning' ? 2600 : 1400,
        ]);

        $answer = trim((string) data_get($json, 'choices.0.message.content', ''));
        $usageJson = data_get($json, 'usage', []);
        $responseMs = (int) round((microtime(true) - $startedAt) * 1000);

        if ($answer === '') {
            throw new \RuntimeException('La respuesta de DeepSeek llegó vacía.');
        }

        $answer = $this->sanitizeAnswer($answer);

        $this->logQuery(
            tenantId: $tenantId,
            userId: $userId,
            question: $question,
            normalizedIntent: $intent,
            sourcesUsed: implode(',', $context['sources']),
            modelUsed: $model,
            status: 'ok',
            responseMs: $responseMs,
            promptTokens: data_get($usageJson, 'prompt_tokens'),
            completionTokens: data_get($usageJson, 'completion_tokens'),
            totalTokens: data_get($usageJson, 'total_tokens'),
            responsePreview: Str::limit(strip_tags($answer), 1000, '')
        );

        $usageAfter = $this->usage($tenantId);

        return [
            'answer' => $answer,
            'model' => $model,
            'intent' => $intent,
            'sources' => $context['sources'],
            'daily_used' => $usageAfter['daily_used'],
            'monthly_used' => $usageAfter['monthly_used'],
            'daily_limit' => (int) $settings->daily_query_limit,
            'monthly_limit' => (int) $settings->monthly_query_limit,
            'daily_limit_label' => $this->limitLabel((int) $settings->daily_query_limit, $isUnlimited),
            'monthly_limit_label' => $this->limitLabel((int) $settings->monthly_query_limit, $isUnlimited),
            'is_unlimited' => $isUnlimited,
        ];
    } catch (Throwable $e) {
        $responseMs = (int) round((microtime(true) - $startedAt) * 1000);

        $this->logQuery(
            tenantId: $tenantId,
            userId: $userId,
            question: $question,
            normalizedIntent: $intent,
            sourcesUsed: implode(',', $context['sources'] ?? []),
            modelUsed: $model ?? null,
            status: 'error',
            responseMs: $responseMs,
            promptTokens: null,
            completionTokens: null,
            totalTokens: null,
            responsePreview: Str::limit($e->getMessage(), 1000, '')
        );

        throw $e;
    }
}

    protected function buildSystemPrompt(object $settings): string
    {
        $rules = [
            'Eres el asistente interno del sistema de gestión Orbana Flow.',
            'Responde siempre en español.',
            'Debes responder únicamente con base en el contexto proporcionado.',
            'Si falta evidencia suficiente, dilo con claridad y no inventes datos.',
            'No inventes folios, etapas, fechas, requisitos, estatus ni nombres de organizaciones.',
            'No des sugerencias, recomendaciones ni instrucciones de acción.',
            'No uses frases como: te sugiero, deberías, conviene, mi recomendación, la IA recomienda.',
            'No uses markdown.',
            'No uses asteriscos, encabezados markdown, tablas markdown ni bloques decorativos.',
            'Entrega la salida con esta estructura, cuando aplique: Resumen encontrado, Evidencia localizada, Pendientes o vacíos detectados, Fuentes consultadas.',
        ];

        if ((int) $settings->redact_personal_data === 1) {
            $rules[] = 'Evita exponer datos personales innecesarios.';
        }

        if (! empty($settings->system_prompt_notes)) {
            $rules[] = 'Notas adicionales del tenant: '.$settings->system_prompt_notes;
        }

        return implode("\n", $rules);
    }

    protected function buildUserPrompt(string $question, string $context): string
    {
        return <<<TXT
Pregunta del usuario:
{$question}

Contexto disponible:
{$context}

Instrucciones de salida:
- Responde en español.
- No uses markdown.
- Sé claro, factual y administrativo.
- Si el contexto contiene resúmenes globales, conteos o listados por estatus, úsalos directamente para responder.
- Si no hay evidencia suficiente, dilo claramente.
TXT;
    }

protected function buildContext(
    int $tenantId,
    string $question,
    string $intent,
    object $settings,
    ?int $projectId,
    ?int $procedureId
): array {
    $blocks = [];
    $sources = [];

    if ((int) $settings->allow_internal_db === 1) {
        if ($procedureId) {
            $procedure = DB::table('ai_procedures_view')
                ->where('tenant_id', $tenantId)
                ->where('procedure_id', $procedureId)
                ->first();

            if ($procedure) {
                $blocks[] = $this->formatProcedure($procedure);
                $sources[] = 'ai_procedures_view';
            }

            $stages = DB::table('ai_procedure_stage_summary_view')
                ->where('tenant_id', $tenantId)
                ->where('procedure_id', $procedureId)
                ->orderBy('sort_order')
                ->limit((int) $settings->max_context_items)
                ->get();

            if ($stages->isNotEmpty()) {
                $lines = $stages->map(function ($row) {
                    return '- '.$row->stage_name.' ['.$row->stage_status.']'
                        .($row->is_current ? ' · actual' : '')
                        .($row->due_at ? ' · vence: '.$row->due_at : '')
                        .($row->rejected_reason ? ' · rechazo: '.Str::limit($row->rejected_reason, 120) : '');
                })->implode("\n");

                $blocks[] = "ETAPAS DEL TRÁMITE\n".$lines;
                $sources[] = 'ai_procedure_stage_summary_view';
            }

            $requirements = DB::table('ai_requirements_status_view')
                ->where('tenant_id', $tenantId)
                ->where('procedure_id', $procedureId)
                ->orderBy('requirement_name')
                ->limit((int) $settings->max_context_items)
                ->get();

            if ($requirements->isNotEmpty()) {
                $lines = $requirements->map(function ($row) {
                    return '- '.$row->requirement_name.' ['.$row->requirement_status.']'
                        .($row->observation ? ' · observación: '.Str::limit($row->observation, 120) : '')
                        .' · adjuntos: '.$row->attachments_count;
                })->implode("\n");

                $blocks[] = "REQUISITOS DEL TRÁMITE\n".$lines;
                $sources[] = 'ai_requirements_status_view';
            }

            $timeline = DB::table('ai_procedure_timeline_view')
                ->where('tenant_id', $tenantId)
                ->where('procedure_id', $procedureId)
                ->orderByDesc('occurred_at')
                ->limit((int) $settings->max_context_items)
                ->get();

            if ($timeline->isNotEmpty()) {
                $lines = $timeline->map(function ($row) {
                    return '- '.$row->occurred_at.' · '.$row->title
                        .($row->actor_name ? ' · actor: '.$row->actor_name : '')
                        .($row->notes ? ' · '.Str::limit($row->notes, 140) : '');
                })->implode("\n");

                $blocks[] = "TIMELINE DEL TRÁMITE\n".$lines;
                $sources[] = 'ai_procedure_timeline_view';
            }
        } elseif ($projectId) {
            $project = DB::table('ai_projects_view')
                ->where('tenant_id', $tenantId)
                ->where('project_id', $projectId)
                ->first();

            if ($project) {
                $blocks[] = $this->formatProject($project);
                $sources[] = 'ai_projects_view';
            }

            $procedures = DB::table('ai_procedures_view')
                ->where('tenant_id', $tenantId)
                ->where('project_id', $projectId)
                ->orderByDesc('procedure_id')
                ->limit((int) $settings->max_context_items)
                ->get();

            if ($procedures->isNotEmpty()) {
                $lines = $procedures->map(function ($row) {
                    return '- '.$row->procedure_type_name
                        .' · folio: '.($row->folio ?: 's/f')
                        .' · estatus: '.$row->procedure_status
                        .' · etapa actual: '.($row->current_stage_key ?: 'n/d')
                        .($row->due_at ? ' · vence: '.$row->due_at : '');
                })->implode("\n");

                $blocks[] = "TRÁMITES DEL PROYECTO\n".$lines;
                $sources[] = 'ai_procedures_view';
            }
        } elseif ($this->shouldUseDueSummary($question, $intent)) {
            $timezone = $this->tenantTimezone($tenantId);
            $now = now($timezone);
            $q = Str::lower($question);

            $windowLabel = 'ESTE MES';
            $startAt = $now->copy()->startOfMonth()->format('Y-m-d H:i:s');
            $endAt = $now->copy()->endOfMonth()->format('Y-m-d H:i:s');

            if (Str::contains($q, ['esta semana'])) {
                $windowLabel = 'ESTA SEMANA';
                $startAt = $now->copy()->startOfWeek()->format('Y-m-d H:i:s');
                $endAt = $now->copy()->endOfWeek()->format('Y-m-d H:i:s');
            }

            $proceduresDue = DB::table('ai_procedures_view')
                ->where('tenant_id', $tenantId)
                ->whereIn('procedure_status', $this->nonConcludedProcedureStatuses())
                ->whereNotNull('due_at')
                ->when(
                    Str::contains($q, ['vencido', 'vencidos']),
                    fn ($query) => $query->where('due_at', '<', $now->format('Y-m-d H:i:s')),
                    fn ($query) => $query->whereBetween('due_at', [$startAt, $endAt])
                )
                ->orderBy('due_at')
                ->limit((int) $settings->max_context_items)
                ->get();

            if ($proceduresDue->isNotEmpty()) {
                $lines = $proceduresDue->map(function ($row) {
                    return '- trámite #'.$row->procedure_id
                        .' · '.$row->procedure_type_name
                        .' · folio: '.($row->folio ?: 's/f')
                        .' · proyecto: '.$row->project_name
                        .' · estatus: '.$row->procedure_status
                        .' · vence: '.$row->due_at;
                })->implode("\n");

                $blocks[] = 'TRÁMITES QUE '.(Str::contains($q, ['vencido', 'vencidos']) ? 'ESTÁN VENCIDOS' : 'VENCEN '.$windowLabel)."\n".$lines;
                $sources[] = 'ai_procedures_view';
            }

            $stagesDue = DB::table('ai_procedure_stage_summary_view as s')
                ->join('ai_procedures_view as p', function ($join) {
                    $join->on('p.procedure_id', '=', 's.procedure_id')
                        ->on('p.tenant_id', '=', 's.tenant_id');
                })
                ->where('s.tenant_id', $tenantId)
                ->where('s.is_current', 1)
                ->where('s.stage_status', 'active')
                ->whereIn('p.procedure_status', $this->nonConcludedProcedureStatuses())
                ->whereNotNull('s.due_at')
                ->when(
                    Str::contains($q, ['vencido', 'vencidos']),
                    fn ($query) => $query->where('s.due_at', '<', $now->format('Y-m-d H:i:s')),
                    fn ($query) => $query->whereBetween('s.due_at', [$startAt, $endAt])
                )
                ->orderBy('s.due_at')
                ->limit((int) $settings->max_context_items)
                ->select([
                    'p.procedure_id',
                    'p.folio',
                    'p.project_name',
                    'p.procedure_type_name',
                    'p.procedure_status',
                    's.stage_name',
                    's.due_at',
                ])
                ->get();

            if ($stagesDue->isNotEmpty()) {
                $lines = $stagesDue->map(function ($row) {
                    return '- trámite #'.$row->procedure_id
                        .' · '.$row->procedure_type_name
                        .' · etapa actual: '.$row->stage_name
                        .' · proyecto: '.$row->project_name
                        .' · estatus: '.$row->procedure_status
                        .' · vence etapa: '.$row->due_at;
                })->implode("\n");

                $blocks[] = 'ETAPAS ACTIVAS QUE '.(Str::contains($q, ['vencido', 'vencidos']) ? 'ESTÁN VENCIDAS' : 'VENCEN '.$windowLabel)."\n".$lines;
                $sources[] = 'ai_procedure_stage_summary_view';
                $sources[] = 'ai_procedures_view';
            }
        } elseif ($this->shouldUseGlobalProjectSummary($question, $intent)) {
            $q = Str::lower($question);

            $projectStatusRows = DB::table('ai_projects_view')
                ->where('tenant_id', $tenantId)
                ->select('project_status', DB::raw('COUNT(*) as total'))
                ->groupBy('project_status')
                ->orderBy('project_status')
                ->get();

            if ($projectStatusRows->isNotEmpty()) {
                $lines = $projectStatusRows->map(function ($row) {
                    return '- '.$row->project_status.': '.$row->total;
                })->implode("\n");

                $blocks[] = "RESUMEN GLOBAL DE PROYECTOS POR ESTATUS\n".$lines;
                $sources[] = 'ai_projects_view';
            }

            $projectQuery = DB::table('ai_projects_view')
                ->where('tenant_id', $tenantId);

            if (Str::contains($q, ['no concluidos', 'abiertos', 'pendientes', 'con trámites', 'con tramites', 'en proceso', 'activos'])) {
                $projectQuery->where(function ($w) {
                    $w->whereIn('project_status', ['draft', 'active'])
                        ->orWhere('open_procedures', '>', 0);
                });
            } elseif (Str::contains($q, ['concluidos', 'cerrados', 'finalizados'])) {
                $projectQuery->where(function ($w) {
                    $w->whereIn('project_status', ['completed', 'cancelled'])
                        ->orWhere('open_procedures', '=', 0);
                });
            }

            $projectRows = $projectQuery
                ->orderByDesc('open_procedures')
                ->orderBy('project_name')
                ->limit((int) $settings->max_context_items)
                ->get();

            if ($projectRows->isNotEmpty()) {
                $lines = $projectRows->map(function ($row) {
                    return '- '.$row->project_code
                        .' · '.$row->project_name
                        .' · estatus: '.$row->project_status
                        .' · abiertos: '.$row->open_procedures
                        .' · cerrados: '.$row->closed_procedures
                        .' · total: '.$row->total_procedures;
                })->implode("\n");

                $blocks[] = "PROYECTOS RELACIONADOS CON LA CONSULTA\n".$lines;
                $sources[] = 'ai_projects_view';
            }
        } elseif ($this->shouldUseGlobalProcedureSummary($question, $intent)) {
            $q = Str::lower($question);

            $statusRows = DB::table('ai_procedures_view')
                ->where('tenant_id', $tenantId)
                ->select('procedure_status', DB::raw('COUNT(*) as total'))
                ->groupBy('procedure_status')
                ->orderBy('procedure_status')
                ->get();

            if ($statusRows->isNotEmpty()) {
                $lines = $statusRows->map(function ($row) {
                    return '- '.$row->procedure_status.': '.$row->total;
                })->implode("\n");

                $blocks[] = "RESUMEN GLOBAL DE TRÁMITES POR ESTATUS\n".$lines;
                $sources[] = 'ai_procedures_view';
            }

            $procedureQuery = DB::table('ai_procedures_view')
                ->where('tenant_id', $tenantId);

            if (Str::contains($q, ['en proceso', 'en curso', 'no concluidos', 'abiertos', 'pendientes'])) {
                $procedureQuery->whereIn('procedure_status', $this->nonConcludedProcedureStatuses());
            } elseif (Str::contains($q, ['finalizados', 'cerrados', 'concluidos'])) {
                $procedureQuery->whereIn('procedure_status', $this->concludedProcedureStatuses());
            }

            $procedureRows = $procedureQuery
                ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
                ->orderBy('due_at')
                ->orderByDesc('procedure_id')
                ->limit((int) $settings->max_context_items)
                ->get();

            if ($procedureRows->isNotEmpty()) {
                $lines = $procedureRows->map(function ($row) {
                    return '- trámite #'.$row->procedure_id
                        .' · '.$row->procedure_type_name
                        .' · folio: '.($row->folio ?: 's/f')
                        .' · proyecto: '.$row->project_name
                        .' · estatus: '.$row->procedure_status
                        .' · etapa actual: '.($row->current_stage_key ?: 'n/d')
                        .($row->due_at ? ' · vence: '.$row->due_at : '');
                })->implode("\n");

                $blocks[] = "TRÁMITES RELACIONADOS CON LA CONSULTA\n".$lines;
                $sources[] = 'ai_procedures_view';
            }
        } else {
            $needle = '%'.preg_replace('/\s+/', '%', trim($question)).'%';

            $projects = DB::table('ai_projects_view')
                ->where('tenant_id', $tenantId)
                ->where(function ($q) use ($needle) {
                    $q->where('project_name', 'like', $needle)
                        ->orWhere('project_code', 'like', $needle)
                        ->orWhere('organization_name', 'like', $needle);
                })
                ->limit(5)
                ->get();

            if ($projects->isNotEmpty()) {
                $lines = $projects->map(function ($row) {
                    return '- '.$row->project_code.' · '.$row->project_name
                        .' · '.$row->project_status
                        .' · organización: '.$row->organization_name;
                })->implode("\n");

                $blocks[] = "PROYECTOS RELACIONADOS\n".$lines;
                $sources[] = 'ai_projects_view';
            }

            $procedures = DB::table('ai_procedures_view')
                ->where('tenant_id', $tenantId)
                ->where(function ($q) use ($needle) {
                    $q->where('title', 'like', $needle)
                        ->orWhere('folio', 'like', $needle)
                        ->orWhere('project_name', 'like', $needle)
                        ->orWhere('procedure_type_name', 'like', $needle)
                        ->orWhere('organization_name', 'like', $needle);
                })
                ->limit(8)
                ->get();

            if ($procedures->isNotEmpty()) {
                $lines = $procedures->map(function ($row) {
                    return '- trámite #'.$row->procedure_id
                        .' · '.$row->procedure_type_name
                        .' · folio: '.($row->folio ?: 's/f')
                        .' · estatus: '.$row->procedure_status
                        .' · proyecto: '.$row->project_name;
                })->implode("\n");

                $blocks[] = "TRÁMITES RELACIONADOS\n".$lines;
                $sources[] = 'ai_procedures_view';
            }

            $requirements = DB::table('ai_requirements_status_view')
                ->where('tenant_id', $tenantId)
                ->where(function ($q) use ($needle) {
                    $q->where('requirement_name', 'like', $needle)
                        ->orWhere('requirement_code', 'like', $needle)
                        ->orWhere('observation', 'like', $needle);
                })
                ->limit(8)
                ->get();

            if ($requirements->isNotEmpty()) {
                $lines = $requirements->map(function ($row) {
                    return '- procedimiento '.$row->procedure_id
                        .' · '.$row->requirement_name
                        .' ['.$row->requirement_status.']';
                })->implode("\n");

                $blocks[] = "REQUISITOS RELACIONADOS\n".$lines;
                $sources[] = 'ai_requirements_status_view';
            }
        }

        if ($this->shouldIncludeCatalogContext($question, $intent, $procedureId, $projectId)) {
            $catalogStages = DB::table('ai_catalog_procedure_stages_view')
                ->where('tenant_id', $tenantId)
                ->limit(12)
                ->get();

            if ($catalogStages->isNotEmpty()) {
                $lines = $catalogStages->map(function ($row) {
                    return '- '.$row->procedure_type_name.' · '.$row->stage_name.' · orden '.$row->sort_order;
                })->implode("\n");

                $blocks[] = "CATÁLOGO DE ETAPAS\n".$lines;
                $sources[] = 'ai_catalog_procedure_stages_view';
            }
        }
    }

    if ((int) $settings->allow_sedema_web === 1) {
        $needle = '%'.preg_replace('/\s+/', '%', trim($question)).'%';
        $isExternalPriority = $this->shouldPrioritizeExternalDocs($question);
        $maxItems = max(3, (int) $settings->max_context_items);
        $docLimit = $isExternalPriority ? min(8, $maxItems) : min(5, $maxItems);
        $chunkLimit = $isExternalPriority ? min(14, max(8, $maxItems * 2)) : min(8, $maxItems);

        $tokens = collect(preg_split('/\s+/u', Str::lower(trim($question))))
            ->map(fn ($t) => trim((string) $t))
            ->filter(fn ($t) => mb_strlen($t) >= 4)
            ->take(6)
            ->values();

        $externalDocs = DB::table('ai_external_documents_view')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->where(function ($q) use ($needle, $tokens, $isExternalPriority) {
                $q->where('title', 'like', $needle)
                    ->orWhere('summary', 'like', $needle)
                    ->orWhere('source_name', 'like', $needle);

                if ($isExternalPriority) {
                    foreach ($tokens as $token) {
                        $q->orWhere('title', 'like', '%'.$token.'%')
                          ->orWhere('summary', 'like', '%'.$token.'%')
                          ->orWhere('source_name', 'like', '%'.$token.'%');
                    }
                }
            })
            ->orderByDesc('published_at')
            ->orderByDesc('external_document_id')
            ->limit($docLimit)
            ->get();

        if ($externalDocs->isNotEmpty()) {
            $lines = $externalDocs->map(function ($row) {
                return '- '.$row->title
                    .' · fuente: '.$row->source_name
                    .($row->published_at ? ' · publicado: '.$row->published_at : '')
                    .($row->summary ? ' · '.Str::limit($row->summary, 180) : '');
            })->implode("\n");

            $blocks[] = "DOCUMENTOS EXTERNOS INDEXADOS\n".$lines;
            $sources[] = 'ai_external_documents_view';
        }

        $chunkRows = DB::table('external_document_chunks as c')
            ->join('external_documents as d', 'd.id', '=', 'c.external_document_id')
            ->leftJoin('tenant_external_sources as s', 's.id', '=', 'd.source_id')
            ->where('d.tenant_id', $tenantId)
            ->where('d.status', 'active')
            ->where(function ($q) use ($needle, $tokens, $isExternalPriority) {
                $q->where('c.chunk_text', 'like', $needle)
                    ->orWhere('d.title', 'like', $needle)
                    ->orWhere('d.summary', 'like', $needle);

                if ($isExternalPriority) {
                    foreach ($tokens as $token) {
                        $q->orWhere('c.chunk_text', 'like', '%'.$token.'%')
                          ->orWhere('d.title', 'like', '%'.$token.'%')
                          ->orWhere('d.summary', 'like', '%'.$token.'%');
                    }
                }
            })
            ->orderBy('d.id')
            ->orderBy('c.chunk_index')
            ->select([
                'd.id as document_id',
                'd.title',
                'd.published_at',
                'd.url',
                's.name as source_name',
                'c.chunk_index',
                'c.chunk_text',
            ])
            ->limit($chunkLimit)
            ->get();

        if ($chunkRows->isNotEmpty()) {
            $lines = $chunkRows->map(function ($row) {
                return '- '.$row->title
                    .' · fuente: '.($row->source_name ?: 'n/d')
                    .' · chunk #'.$row->chunk_index
                    .($row->published_at ? ' · publicado: '.$row->published_at : '')
                    .' · texto: '.Str::limit(trim((string) $row->chunk_text), 500);
            })->implode("\n");

            $blocks[] = "EVIDENCIA TEXTUAL DE DOCUMENTOS EXTERNOS\n".$lines;
            $sources[] = 'external_document_chunks';
            $sources[] = 'external_documents';
            $sources[] = 'tenant_external_sources';
        }

        if ($externalDocs->isEmpty() && $chunkRows->isEmpty()) {
            $recentDocs = DB::table('ai_external_documents_view')
                ->where('tenant_id', $tenantId)
                ->where('status', 'active')
                ->orderByDesc('published_at')
                ->orderByDesc('external_document_id')
                ->limit(3)
                ->get();

            if ($recentDocs->isNotEmpty()) {
                $lines = $recentDocs->map(function ($row) {
                    return '- '.$row->title
                        .' · fuente: '.$row->source_name
                        .($row->published_at ? ' · publicado: '.$row->published_at : '')
                        .($row->summary ? ' · '.Str::limit($row->summary, 160) : '');
                })->implode("\n");

                $blocks[] = "DOCUMENTOS EXTERNOS RECIENTES DISPONIBLES\n".$lines;
                $sources[] = 'ai_external_documents_view';
            }
        }
    }

    if (empty($blocks)) {
        $blocks[] = 'No se encontró contexto estructurado suficientemente relevante para esta pregunta.';
    }

    return [
        'text' => implode("\n\n", $blocks),
        'sources' => array_values(array_unique($sources)),
    ];
}




protected function buildContextApplicant(
    int $tenantId,
    int $userId,
    string $question,
    string $intent,
    object $settings,
    ?int $projectId,
    ?int $procedureId
): array {
    $blocks = [];
    $sources = [];

    $visibleProjectIds = $this->resolveVisibleProjectIdsForApplicant($tenantId, $userId);
    $visibleProcedureIds = $this->resolveVisibleProcedureIdsForApplicant($tenantId, $userId, $visibleProjectIds);

    if ($procedureId && !in_array($procedureId, $visibleProcedureIds, true)) {
        return [
            'text' => 'No se encontró contexto visible para el trámite solicitado.',
            'sources' => [],
        ];
    }

    if ($projectId && !in_array($projectId, $visibleProjectIds, true)) {
        return [
            'text' => 'No se encontró contexto visible para el proyecto solicitado.',
            'sources' => [],
        ];
    }

    if ((int) $settings->allow_internal_db === 1) {
        if ($procedureId) {
            $procedure = DB::table('ai_procedures_view')
                ->where('tenant_id', $tenantId)
                ->where('procedure_id', $procedureId)
                ->whereIn('procedure_id', $visibleProcedureIds)
                ->first();

            if ($procedure) {
                $blocks[] = $this->formatProcedure($procedure);
                $sources[] = 'ai_procedures_view';
            }

            $stages = DB::table('ai_procedure_stage_summary_view')
                ->where('tenant_id', $tenantId)
                ->where('procedure_id', $procedureId)
                ->whereIn('procedure_id', $visibleProcedureIds)
                ->orderBy('sort_order')
                ->limit((int) $settings->max_context_items)
                ->get();

            if ($stages->isNotEmpty()) {
                $lines = $stages->map(function ($row) {
                    return '- '.$this->stageLabel($row->stage_key ?? null, $row->stage_name ?? null)
                        .' ['.($row->stage_status ?? 'n/d').']'
                        .($row->is_current ? ' · actual' : '')
                        .($row->due_at ? ' · vence: '.$row->due_at : '')
                        .($row->rejected_reason ? ' · rechazo: '.Str::limit($row->rejected_reason, 120) : '');
                })->implode("\n");

                $blocks[] = "ETAPAS DEL TRÁMITE\n".$lines;
                $sources[] = 'ai_procedure_stage_summary_view';
            }

            $requirements = DB::table('ai_requirements_status_view')
                ->where('tenant_id', $tenantId)
                ->where('procedure_id', $procedureId)
                ->whereIn('procedure_id', $visibleProcedureIds)
                ->orderBy('requirement_name')
                ->limit((int) $settings->max_context_items)
                ->get();

            if ($requirements->isNotEmpty()) {
                $lines = $requirements->map(function ($row) {
                    return '- '.$row->requirement_name.' ['.$row->requirement_status.']'
                        .($row->observation ? ' · observación: '.Str::limit($row->observation, 120) : '')
                        .' · adjuntos: '.$row->attachments_count;
                })->implode("\n");

                $blocks[] = "REQUISITOS DEL TRÁMITE\n".$lines;
                $sources[] = 'ai_requirements_status_view';
            }

            $timeline = DB::table('ai_procedure_timeline_view')
                ->where('tenant_id', $tenantId)
                ->where('procedure_id', $procedureId)
                ->whereIn('procedure_id', $visibleProcedureIds)
                ->orderByDesc('occurred_at')
                ->limit((int) $settings->max_context_items)
                ->get();

            if ($timeline->isNotEmpty()) {
                $lines = $timeline->map(function ($row) {
                    return '- '.$row->occurred_at.' · '.$row->title
                        .($row->actor_name ? ' · actor: '.$row->actor_name : '')
                        .($row->notes ? ' · '.Str::limit($row->notes, 140) : '');
                })->implode("\n");

                $blocks[] = "HISTORIAL DEL TRÁMITE\n".$lines;
                $sources[] = 'ai_procedure_timeline_view';
            }
        } elseif ($projectId) {
            $project = DB::table('ai_projects_view')
                ->where('tenant_id', $tenantId)
                ->where('project_id', $projectId)
                ->whereIn('project_id', $visibleProjectIds)
                ->first();

            if ($project) {
                $blocks[] = $this->formatProject($project);
                $sources[] = 'ai_projects_view';
            }

            $procedures = DB::table('ai_procedures_view')
                ->where('tenant_id', $tenantId)
                ->where('project_id', $projectId)
                ->whereIn('procedure_id', $visibleProcedureIds)
                ->orderByDesc('procedure_id')
                ->limit((int) $settings->max_context_items)
                ->get();

            if ($procedures->isNotEmpty()) {
                $lines = $procedures->map(function ($row) {
                    return '- '.$row->procedure_type_name
                        .' · folio: '.($row->folio ?: 's/f')
                        .' · estatus: '.$row->procedure_status
                        .' · etapa actual: '.$this->stageLabel($row->current_stage_key ?? null)
                        .($row->due_at ? ' · vence: '.$row->due_at : '');
                })->implode("\n");

                $blocks[] = "TRÁMITES DEL PROYECTO\n".$lines;
                $sources[] = 'ai_procedures_view';
            }
        } elseif ($this->shouldUseDueSummary($question, $intent)) {
            $timezone = $this->tenantTimezone($tenantId);
            $now = now($timezone);
            $q = Str::lower($question);

            $windowLabel = 'ESTE MES';
            $startAt = $now->copy()->startOfMonth()->format('Y-m-d H:i:s');
            $endAt = $now->copy()->endOfMonth()->format('Y-m-d H:i:s');

            if (Str::contains($q, ['esta semana'])) {
                $windowLabel = 'ESTA SEMANA';
                $startAt = $now->copy()->startOfWeek()->format('Y-m-d H:i:s');
                $endAt = $now->copy()->endOfWeek()->format('Y-m-d H:i:s');
            }

            $proceduresDue = DB::table('ai_procedures_view')
                ->where('tenant_id', $tenantId)
                ->whereIn('procedure_id', $visibleProcedureIds)
                ->whereIn('procedure_status', $this->nonConcludedProcedureStatuses())
                ->whereNotNull('due_at')
                ->when(
                    Str::contains($q, ['vencido', 'vencidos']),
                    fn ($query) => $query->where('due_at', '<', $now->format('Y-m-d H:i:s')),
                    fn ($query) => $query->whereBetween('due_at', [$startAt, $endAt])
                )
                ->orderBy('due_at')
                ->limit((int) $settings->max_context_items)
                ->get();

            if ($proceduresDue->isNotEmpty()) {
                $lines = $proceduresDue->map(function ($row) {
                    return '- trámite #'.$row->procedure_id
                        .' · '.$row->procedure_type_name
                        .' · folio: '.($row->folio ?: 's/f')
                        .' · proyecto: '.$row->project_name
                        .' · estatus: '.$row->procedure_status
                        .' · vence: '.$row->due_at;
                })->implode("\n");

                $blocks[] = 'TRÁMITES QUE '.(Str::contains($q, ['vencido', 'vencidos']) ? 'ESTÁN VENCIDOS' : 'VENCEN '.$windowLabel)."\n".$lines;
                $sources[] = 'ai_procedures_view';
            }
        } elseif ($this->shouldUseGlobalProjectSummary($question, $intent)) {
            $projectStatusRows = DB::table('ai_projects_view')
                ->where('tenant_id', $tenantId)
                ->whereIn('project_id', $visibleProjectIds)
                ->select('project_status', DB::raw('COUNT(*) as total'))
                ->groupBy('project_status')
                ->orderBy('project_status')
                ->get();

            if ($projectStatusRows->isNotEmpty()) {
                $lines = $projectStatusRows->map(function ($row) {
                    return '- '.$row->project_status.': '.$row->total;
                })->implode("\n");

                $blocks[] = "RESUMEN DE MIS PROYECTOS POR ESTATUS\n".$lines;
                $sources[] = 'ai_projects_view';
            }

            $projectRows = DB::table('ai_projects_view')
                ->where('tenant_id', $tenantId)
                ->whereIn('project_id', $visibleProjectIds)
                ->orderByDesc('open_procedures')
                ->orderBy('project_name')
                ->limit((int) $settings->max_context_items)
                ->get();

            if ($projectRows->isNotEmpty()) {
                $lines = $projectRows->map(function ($row) {
                    return '- '.$row->project_code
                        .' · '.$row->project_name
                        .' · estatus: '.$row->project_status
                        .' · abiertos: '.$row->open_procedures
                        .' · cerrados: '.$row->closed_procedures
                        .' · total: '.$row->total_procedures;
                })->implode("\n");

                $blocks[] = "MIS PROYECTOS RELACIONADOS\n".$lines;
                $sources[] = 'ai_projects_view';
            }
        } elseif ($this->shouldUseGlobalProcedureSummary($question, $intent)) {
            $statusRows = DB::table('ai_procedures_view')
                ->where('tenant_id', $tenantId)
                ->whereIn('procedure_id', $visibleProcedureIds)
                ->select('procedure_status', DB::raw('COUNT(*) as total'))
                ->groupBy('procedure_status')
                ->orderBy('procedure_status')
                ->get();

            if ($statusRows->isNotEmpty()) {
                $lines = $statusRows->map(function ($row) {
                    return '- '.$row->procedure_status.': '.$row->total;
                })->implode("\n");

                $blocks[] = "RESUMEN DE MIS TRÁMITES POR ESTATUS\n".$lines;
                $sources[] = 'ai_procedures_view';
            }

            $procedureQuery = DB::table('ai_procedures_view')
                ->where('tenant_id', $tenantId)
                ->whereIn('procedure_id', $visibleProcedureIds);

            $q = Str::lower($question);
            if (Str::contains($q, ['en proceso', 'en curso', 'no concluidos', 'abiertos', 'pendientes'])) {
                $procedureQuery->whereIn('procedure_status', $this->nonConcludedProcedureStatuses());
            } elseif (Str::contains($q, ['finalizados', 'cerrados', 'concluidos'])) {
                $procedureQuery->whereIn('procedure_status', $this->concludedProcedureStatuses());
            }

            $procedureRows = $procedureQuery
                ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
                ->orderBy('due_at')
                ->orderByDesc('procedure_id')
                ->limit((int) $settings->max_context_items)
                ->get();

            if ($procedureRows->isNotEmpty()) {
                $lines = $procedureRows->map(function ($row) {
                    return '- trámite #'.$row->procedure_id
                        .' · '.$row->procedure_type_name
                        .' · folio: '.($row->folio ?: 's/f')
                        .' · proyecto: '.$row->project_name
                        .' · estatus: '.$row->procedure_status
                        .' · etapa actual: '.$this->stageLabel($row->current_stage_key ?? null)
                        .($row->due_at ? ' · vence: '.$row->due_at : '');
                })->implode("\n");

                $blocks[] = "MIS TRÁMITES RELACIONADOS\n".$lines;
                $sources[] = 'ai_procedures_view';
            }
        } else {
            $needle = '%'.preg_replace('/\s+/', '%', trim($question)).'%';

            $projects = DB::table('ai_projects_view')
                ->where('tenant_id', $tenantId)
                ->whereIn('project_id', $visibleProjectIds)
                ->where(function ($q) use ($needle) {
                    $q->where('project_name', 'like', $needle)
                        ->orWhere('project_code', 'like', $needle)
                        ->orWhere('organization_name', 'like', $needle);
                })
                ->limit(5)
                ->get();

            if ($projects->isNotEmpty()) {
                $lines = $projects->map(function ($row) {
                    return '- '.$row->project_code.' · '.$row->project_name
                        .' · '.$row->project_status
                        .' · organización: '.$row->organization_name;
                })->implode("\n");

                $blocks[] = "MIS PROYECTOS RELACIONADOS\n".$lines;
                $sources[] = 'ai_projects_view';
            }

            $procedures = DB::table('ai_procedures_view')
                ->where('tenant_id', $tenantId)
                ->whereIn('procedure_id', $visibleProcedureIds)
                ->where(function ($q) use ($needle) {
                    $q->where('title', 'like', $needle)
                        ->orWhere('folio', 'like', $needle)
                        ->orWhere('project_name', 'like', $needle)
                        ->orWhere('procedure_type_name', 'like', $needle)
                        ->orWhere('organization_name', 'like', $needle);
                })
                ->limit(8)
                ->get();

            if ($procedures->isNotEmpty()) {
                $lines = $procedures->map(function ($row) {
                    return '- trámite #'.$row->procedure_id
                        .' · '.$row->procedure_type_name
                        .' · folio: '.($row->folio ?: 's/f')
                        .' · estatus: '.$row->procedure_status
                        .' · proyecto: '.$row->project_name
                        .' · etapa actual: '.$this->stageLabel($row->current_stage_key ?? null);
                })->implode("\n");

                $blocks[] = "MIS TRÁMITES RELACIONADOS\n".$lines;
                $sources[] = 'ai_procedures_view';
            }

            $requirements = DB::table('ai_requirements_status_view')
                ->where('tenant_id', $tenantId)
                ->whereIn('procedure_id', $visibleProcedureIds)
                ->where(function ($q) use ($needle) {
                    $q->where('requirement_name', 'like', $needle)
                        ->orWhere('requirement_code', 'like', $needle)
                        ->orWhere('observation', 'like', $needle);
                })
                ->limit(8)
                ->get();

            if ($requirements->isNotEmpty()) {
                $lines = $requirements->map(function ($row) {
                    return '- procedimiento '.$row->procedure_id
                        .' · '.$row->requirement_name
                        .' ['.$row->requirement_status.']';
                })->implode("\n");

                $blocks[] = "MIS REQUISITOS RELACIONADOS\n".$lines;
                $sources[] = 'ai_requirements_status_view';
            }
        }
    }

    if ((int) $settings->allow_sedema_web === 1) {
    $needle = '%'.preg_replace('/\s+/', '%', trim($question)).'%';
    $isExternalPriority = $this->shouldPrioritizeExternalDocs($question);
    $maxItems = max(3, (int) $settings->max_context_items);
    $docLimit = $isExternalPriority ? min(8, $maxItems) : min(5, $maxItems);
    $chunkLimit = $isExternalPriority ? min(14, max(8, $maxItems * 2)) : min(8, $maxItems);

    $tokens = collect(preg_split('/\s+/u', Str::lower(trim($question))))
        ->map(fn ($t) => trim((string) $t))
        ->filter(fn ($t) => mb_strlen($t) >= 4)
        ->take(6)
        ->values();

    $externalDocs = DB::table('ai_external_documents_view')
        ->where('tenant_id', $tenantId)
        ->where('status', 'active')
        ->where(function ($q) use ($needle, $tokens, $isExternalPriority) {
            $q->where('title', 'like', $needle)
                ->orWhere('summary', 'like', $needle)
                ->orWhere('source_name', 'like', $needle);

            if ($isExternalPriority) {
                foreach ($tokens as $token) {
                    $q->orWhere('title', 'like', '%'.$token.'%')
                      ->orWhere('summary', 'like', '%'.$token.'%')
                      ->orWhere('source_name', 'like', '%'.$token.'%');
                }
            }
        })
        ->orderByDesc('published_at')
        ->orderByDesc('external_document_id')
        ->limit($docLimit)
        ->get();

    if ($externalDocs->isNotEmpty()) {
        $lines = $externalDocs->map(function ($row) {
            return '- '.$row->title
                .' · fuente: '.$row->source_name
                .($row->published_at ? ' · publicado: '.$row->published_at : '')
                .($row->summary ? ' · '.Str::limit($row->summary, 180) : '');
        })->implode("\n");

        $blocks[] = "DOCUMENTOS EXTERNOS INDEXADOS\n".$lines;
        $sources[] = 'ai_external_documents_view';
    }

    $chunkRows = DB::table('external_document_chunks as c')
        ->join('external_documents as d', 'd.id', '=', 'c.external_document_id')
        ->leftJoin('tenant_external_sources as s', 's.id', '=', 'd.source_id')
        ->where('d.tenant_id', $tenantId)
        ->where('d.status', 'active')
        ->where(function ($q) use ($needle, $tokens, $isExternalPriority) {
            $q->where('c.chunk_text', 'like', $needle)
                ->orWhere('d.title', 'like', $needle)
                ->orWhere('d.summary', 'like', $needle);

            if ($isExternalPriority) {
                foreach ($tokens as $token) {
                    $q->orWhere('c.chunk_text', 'like', '%'.$token.'%')
                      ->orWhere('d.title', 'like', '%'.$token.'%')
                      ->orWhere('d.summary', 'like', '%'.$token.'%');
                }
            }
        })
        ->orderBy('d.id')
        ->orderBy('c.chunk_index')
        ->select([
            'd.id as document_id',
            'd.title',
            'd.published_at',
            'd.url',
            's.name as source_name',
            'c.chunk_index',
            'c.chunk_text',
        ])
        ->limit($chunkLimit)
        ->get();

    if ($chunkRows->isNotEmpty()) {
        $lines = $chunkRows->map(function ($row) {
            return '- '.$row->title
                .' · fuente: '.($row->source_name ?: 'n/d')
                .' · chunk #'.$row->chunk_index
                .($row->published_at ? ' · publicado: '.$row->published_at : '')
                .' · texto: '.Str::limit(trim((string) $row->chunk_text), 500);
        })->implode("\n");

        $blocks[] = "EVIDENCIA TEXTUAL DE DOCUMENTOS EXTERNOS\n".$lines;
        $sources[] = 'external_document_chunks';
        $sources[] = 'external_documents';
        $sources[] = 'tenant_external_sources';
    }

    if ($externalDocs->isEmpty() && $chunkRows->isEmpty()) {
        $recentDocs = DB::table('ai_external_documents_view')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->orderByDesc('published_at')
            ->orderByDesc('external_document_id')
            ->limit(3)
            ->get();

        if ($recentDocs->isNotEmpty()) {
            $lines = $recentDocs->map(function ($row) {
                return '- '.$row->title
                    .' · fuente: '.$row->source_name
                    .($row->published_at ? ' · publicado: '.$row->published_at : '')
                    .($row->summary ? ' · '.Str::limit($row->summary, 160) : '');
            })->implode("\n");

            $blocks[] = "DOCUMENTOS EXTERNOS RECIENTES DISPONIBLES\n".$lines;
            $sources[] = 'ai_external_documents_view';
        }
    }
}

    if (empty($blocks)) {
        $blocks[] = 'No se encontró contexto visible del solicitante para esta consulta.';
    }

    return [
        'text' => implode("\n\n", $blocks),
        'sources' => array_values(array_unique($sources)),
    ];
}

protected function shouldPrioritizeExternalDocs(string $question): bool
{
    $q = Str::lower($question);

    return Str::contains($q, [
        'sedema',
        'residuos',
        'regularización ambiental',
        'regularizacion ambiental',
        'trámite ambiental',
        'tramite ambiental',
        'plan de manejo',
        'impacto ambiental',
        'manifestación de impacto',
        'manifestacion de impacto',
        'requisitos ambientales',
        'registro como generador',
        'portador de residuos',
    ]);
}

    protected function formatProject(object $row): string
    {
        return "PROYECTO SELECCIONADO\n"
            ."- Código: {$row->project_code}\n"
            ."- Nombre: {$row->project_name}\n"
            ."- Organización: {$row->organization_name}\n"
            ."- Estatus: {$row->project_status}\n"
            ."- Total de trámites: {$row->total_procedures}\n"
            ."- Abiertos: {$row->open_procedures}\n"
            ."- Cerrados: {$row->closed_procedures}";
    }

   protected function formatProcedure(object $row): string
{
    return "TRÁMITE SELECCIONADO\n"
        ."- ID: {$row->procedure_id}\n"
        ."- Tipo: {$row->procedure_type_name}\n"
        ."- Folio: ".($row->folio ?: 's/f')."\n"
        ."- Proyecto: {$row->project_name}\n"
        ."- Organización: {$row->organization_name}\n"
        ."- Estatus: {$row->procedure_status}\n"
        ."- Etapa actual: ".$this->stageLabel($row->current_stage_key ?? null)."\n"
        ."- Prioridad: {$row->priority}";
}

   protected function normalizeIntent(string $question): string
{
    $q = Str::lower($question);

    return match (true) {
        Str::contains($q, ['vence', 'vencen', 'vencido', 'vencidos', 'este mes', 'esta semana']) => 'due_summary',

        Str::contains($q, [
            'proyectos en proceso',
            'proyectos activos',
            'proyectos con trámites',
            'proyectos con tramites',
            'proyectos no concluidos',
            'proyectos abiertos',
            'proyectos pendientes',
        ]) => 'global_projects_summary',

        Str::contains($q, [
            'trámites en proceso',
            'tramites en proceso',
            'trámites en curso',
            'tramites en curso',
            'trámites finalizados',
            'tramites finalizados',
            'trámites no concluidos',
            'tramites no concluidos',
            'trámites abiertos',
            'tramites abiertos',
            'trámites cerrados',
            'tramites cerrados',
            'resumen de trámites',
            'resumen de tramites',
        ]) => 'global_procedures_summary',

        Str::contains($q, ['estatus', 'estado', 'en qué va', 'en que va', 'avance']) => 'status_check',
        Str::contains($q, ['requisito', 'documento', 'adjunto', 'faltante']) => 'requirements_check',
        Str::contains($q, ['etapa', 'timeline', 'historial', 'flujo']) => 'timeline_check',
        Str::contains($q, ['proyecto']) => 'project_lookup',
        Str::contains($q, ['trámite', 'tramite', 'folio']) => 'procedure_lookup',
        default => 'general_question',
    };
}


protected function shouldUseGlobalProjectSummary(string $question, string $intent): bool
{
    if ($intent === 'global_projects_summary') {
        return true;
    }

    $q = Str::lower($question);

    return Str::contains($q, [
        'proyectos en proceso',
        'proyectos activos',
        'proyectos abiertos',
        'proyectos pendientes',
        'proyectos no concluidos',
        'proyectos con trámites',
        'proyectos con tramites',
    ]);
}

protected function shouldUseGlobalProcedureSummary(string $question, string $intent): bool
{
    if ($intent === 'global_procedures_summary') {
        return true;
    }

    $q = Str::lower($question);

    return Str::contains($q, [
        'trámites en proceso',
        'tramites en proceso',
        'trámites en curso',
        'tramites en curso',
        'trámites finalizados',
        'tramites finalizados',
        'trámites no concluidos',
        'tramites no concluidos',
        'trámites abiertos',
        'tramites abiertos',
        'trámites cerrados',
        'tramites cerrados',
        'resumen de trámites',
        'resumen de tramites',
    ]);
}

protected function shouldUseDueSummary(string $question, string $intent): bool
{
    if ($intent === 'due_summary') {
        return true;
    }

    $q = Str::lower($question);

    return Str::contains($q, [
        'vence',
        'vencen',
        'vencido',
        'vencidos',
        'este mes',
        'esta semana',
    ]);
}

protected function shouldIncludeCatalogContext(
    string $question,
    string $intent,
    ?int $procedureId,
    ?int $projectId
): bool {
    if ($procedureId || $projectId) {
        return true;
    }

    if (in_array($intent, ['timeline_check', 'procedure_lookup'], true)) {
        return true;
    }

    $q = Str::lower($question);

    return Str::contains($q, ['catálogo', 'catalogo', 'etapa', 'flujo', 'documentos y etapas']);
}

protected function tenantTimezone(int $tenantId): string
{
    return DB::table('tenant_settings')
        ->where('tenant_id', $tenantId)
        ->value('timezone') ?: config('app.timezone', 'America/Mexico_City');
}

protected function nonConcludedProcedureStatuses(): array
{
    return ['draft', 'submitted', 'returned', 'in_review'];
}

protected function concludedProcedureStatuses(): array
{
    return ['approved', 'rejected', 'closed'];
}




    protected function shouldUseGlobalSummary(string $question, string $intent): bool
    {
        if ($intent === 'global_summary') {
            return true;
        }

        $q = Str::lower($question);

        return Str::contains($q, [
            'trámites en curso',
            'tramites en curso',
            'trámites finalizados',
            'tramites finalizados',
            'resumen de trámites',
            'resumen de tramites',
            'cuántos trámites',
            'cuantos tramites',
            'por estatus',
        ]);
    }

   

    protected function sanitizeAnswer(string $answer): string
    {
        $answer = preg_replace('/\*\*(.*?)\*\*/u', '$1', $answer);
        $answer = preg_replace('/^\s*#+\s*/mu', '', $answer);
        $answer = preg_replace('/^\s*[-*]\s+/mu', '- ', $answer);
        $answer = preg_replace("/\n{3,}/", "\n\n", $answer);

        return trim($answer);
    }

    protected function logQuery(
        int $tenantId,
        ?int $userId,
        string $question,
        ?string $normalizedIntent,
        ?string $sourcesUsed,
        ?string $modelUsed,
        string $status,
        ?int $responseMs,
        ?int $promptTokens,
        ?int $completionTokens,
        ?int $totalTokens,
        ?string $responsePreview
    ): void {
        DB::table('ai_query_logs')->insert([
            'tenant_id'         => $tenantId,
            'user_id'           => $userId,
            'question'          => $question,
            'normalized_intent' => $normalizedIntent,
            'sources_used'      => $sourcesUsed ? Str::limit($sourcesUsed, 120, '') : null,
            'model_used'        => $modelUsed,
            'prompt_tokens'     => $promptTokens,
            'completion_tokens' => $completionTokens,
            'total_tokens'      => $totalTokens,
            'status'            => $status,
            'response_ms'       => $responseMs,
            'response_preview'  => $responsePreview,
            'created_at'        => now(),
        ]);
    }


    protected function stageRouteMap(): array
{
    return [
        'manager_validation'     => 'portal.validation.index',
        'biologist_review'       => 'portal.biologist.index',
        'filing_and_payment'     => 'portal.filing-and-payment.index',
        'publications'           => 'portal.publications.index',
        'resolution_upload'      => 'portal.resolution.index',
        'guarantee_policy'       => 'portal.guarantee-policy.index',
        'works_evidence'         => 'portal.works-evidence.index',
        'conditional_compliance' => 'portal.conditional-compliance.index',
        'registry_closure'       => 'portal.registry-closure.index',
    ];
}

protected function stageLabelMap(): array
{
    return [
        'manager_validation'     => 'Validación documental',
        'biologist_review'       => 'Dictamen / revisión técnica',
        'filing_and_payment'     => 'Presentación, orden de pago y acuse',
        'publications'           => 'Publicaciones y acuse de entrega',
        'resolution_upload'      => 'Resolutivo',
        'guarantee_policy'       => 'Póliza de fianza',
        'works_evidence'         => 'Evidencias de obra',
        'conditional_compliance' => 'Cumplimiento condicional',
        'registry_closure'       => 'Cierre de registro',
    ];
}

protected function stageLabel(?string $stageKey): string
{
    return $this->stageLabelMap()[$stageKey] ?? 'Trámite';
}

protected function routeForStage(?string $stageKey): string
{
    return $this->stageRouteMap()[$stageKey] ?? 'portal.procedures.index';
}




    protected function isUnlimitedPlan(object $settings): bool
    {
        return (int) $settings->daily_query_limit === 0
            && (int) $settings->monthly_query_limit === 0;
    }

    protected function limitLabel(int $limit, bool $isUnlimited): string
    {
        return $isUnlimited ? 'Ilimitado' : (string) $limit;
    }


public function resolveVisibleProjectIdsForApplicant(int $tenantId, int $userId): array
{
    return DB::table('projects')
        ->where('tenant_id', $tenantId)
        ->where('requested_by', $userId)
        ->pluck('id')
        ->map(fn ($id) => (int) $id)
        ->filter(fn ($id) => $id > 0)
        ->unique()
        ->values()
        ->all();
}

public function resolveVisibleProcedureIdsForApplicant(int $tenantId, int $userId, array $visibleProjectIds = []): array
{
    return DB::table('procedures as pr')
        ->join('projects as p', 'p.id', '=', 'pr.project_id')
        ->where('pr.tenant_id', $tenantId)
        ->where('p.tenant_id', $tenantId)
        ->where('p.requested_by', $userId)
        ->pluck('pr.id')
        ->map(fn ($id) => (int) $id)
        ->filter(fn ($id) => $id > 0)
        ->unique()
        ->values()
        ->all();
}

protected function resolveOwnerColumn(string $table): ?string
{
    foreach ([
        'applicant_user_id',
        'owner_user_id',
        'user_id',
        'created_by',
        'created_by_user_id',
        'created_user_id',
    ] as $column) {
        if (Schema::hasColumn($table, $column)) {
            return $column;
        }
    }

    return null;
}




}