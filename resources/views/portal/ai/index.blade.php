@extends('layouts.portal')

@section('title', 'Asistente IA')
@section('header_subtitle', 'Buscador interno, organizador documental y consulta operativa')

@section('workspace_header_actions')
    <div class="d-flex flex-wrap gap-2">
        <span class="badge text-bg-light border">Plan: <span id="aiPlanLabel">{{ $aiPlanLabel }}</span></span>
        <span class="badge text-bg-light border">Hoy: <span id="aiDailyUsed">{{ $usage['daily_used'] ?? 0 }}</span> / <span id="aiDailyLimit">{{ $dailyLimitLabel }}</span></span>
        <span class="badge text-bg-light border">Mes: <span id="aiMonthlyUsed">{{ $usage['monthly_used'] ?? 0 }}</span> / <span id="aiMonthlyLimit">{{ $monthlyLimitLabel }}</span></span>
    </div>
@endsection

@push('styles')
<style>
    .ai-layout {
        display: grid;
        grid-template-columns: minmax(0, 1.75fr) 360px;
        gap: 1rem;
        align-items: start;
    }

    .ai-card {
        background: var(--tblr-bg-surface, #fff);
        border: 1px solid var(--tblr-border-color, #d9dee7);
        border-radius: 1rem;
        box-shadow: 0 .125rem .25rem rgba(15, 23, 42, .04);
    }

    .ai-card-header {
        padding: .95rem 1.1rem;
        border-bottom: 1px solid var(--tblr-border-color, #d9dee7);
    }

    .ai-card-body {
        padding: 1rem 1.1rem;
    }

    .ai-card-title {
        margin: 0;
        font-size: 1rem;
        font-weight: 600;
    }

    .ai-mini-stats {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: .65rem;
    }

    .ai-mini-box {
        border: 1px solid var(--tblr-border-color, #d9dee7);
        border-radius: .85rem;
        padding: .75rem .85rem;
        background: var(--tblr-bg-surface-secondary, #f8fafc);
        min-height: 78px;
    }

    .ai-mini-label {
        font-size: .78rem;
        color: var(--tblr-secondary, #6b7280);
        margin-bottom: .25rem;
    }

    .ai-mini-value {
        font-size: .96rem;
        font-weight: 600;
        line-height: 1.3;
    }

    .ai-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: .75rem;
        margin-bottom: 1rem;
    }

    .ai-chip {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        border: 1px solid var(--tblr-border-color, #d9dee7);
        background: var(--tblr-bg-surface-secondary, #f8fafc);
        color: inherit;
        border-radius: 999px;
        padding: .52rem .9rem;
        font-size: .89rem;
        cursor: pointer;
        transition: .15s ease;
    }

    .ai-chip:hover {
        background: #eef4ff;
        border-color: #bfd3ff;
    }

    .ai-grid-4 {
        display: grid;
        grid-template-columns: 160px minmax(0, 1fr) minmax(0, 1fr) minmax(0, 1fr);
        gap: .85rem;
    }

    .ai-label {
        display: block;
        font-size: .9rem;
        font-weight: 600;
        margin-bottom: .45rem;
    }

    .ai-status-line {
        font-size: .9rem;
        color: var(--tblr-secondary, #6b7280);
    }

    .ai-meta {
        display: flex;
        flex-wrap: wrap;
        gap: .45rem;
        margin-bottom: .9rem;
    }

    .ai-meta-badge {
        display: inline-flex;
        align-items: center;
        border: 1px solid var(--tblr-border-color, #d9dee7);
        border-radius: 999px;
        padding: .35rem .7rem;
        font-size: .82rem;
        background: var(--tblr-bg-surface-secondary, #f8fafc);
    }

    .ai-answer-box {
        min-height: 380px;
        white-space: pre-wrap;
        line-height: 1.65;
        font-size: .96rem;
    }

    .ai-answer-placeholder {
        color: var(--tblr-secondary, #6b7280);
    }

    .ai-sidebar {
        position: sticky;
        top: 1rem;
    }

    .ai-history-list {
        max-height: calc(100vh - 180px);
        overflow: auto;
    }

    .ai-log-item + .ai-log-item {
        border-top: 1px solid var(--tblr-border-color, #d9dee7);
    }

    .ai-log-item {
        padding: .9rem 0;
    }

    .ai-log-question {
        font-weight: 600;
        font-size: .92rem;
        line-height: 1.45;
    }

    .ai-log-preview {
        color: var(--tblr-secondary, #6b7280);
        font-size: .86rem;
        margin-top: .25rem;
        line-height: 1.45;
    }

    .ai-empty {
        color: var(--tblr-secondary, #6b7280);
        padding: .4rem 0;
    }

    .ai-disabled-banner {
        border: 1px solid #f1c40f;
        background: #fff9db;
        color: #7a5d00;
        border-radius: 1rem;
        padding: 1rem 1.1rem;
        margin-bottom: 1rem;
    }

    @media (max-width: 1400px) {
        .ai-mini-stats {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 1200px) {
        .ai-layout {
            grid-template-columns: 1fr;
        }

        .ai-sidebar {
            position: static;
        }

        .ai-history-list {
            max-height: none;
        }
    }

    @media (max-width: 900px) {
        .ai-grid-4,
        .ai-mini-stats {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
    @php
        $aiEnabled = (bool)($settings->enabled ?? false);
    @endphp
    @php
    $dailyLimitNum = (int)($settings->daily_query_limit ?? 0);
    $monthlyLimitNum = (int)($settings->monthly_query_limit ?? 0);

    $isUnlimitedPlan = $dailyLimitNum === 0 && $monthlyLimitNum === 0;

    $dailyReached = !$isUnlimitedPlan && $dailyLimitNum > 0 && (($usage['daily_used'] ?? 0) >= $dailyLimitNum);
    $monthlyReached = !$isUnlimitedPlan && $monthlyLimitNum > 0 && (($usage['monthly_used'] ?? 0) >= $monthlyLimitNum);

    $aiQuotaReached = $dailyReached || $monthlyReached;
    $canAskAi = $aiEnabled && !$aiQuotaReached;
@endphp

    @if(!$aiEnabled)
        <div class="ai-disabled-banner">
            La IA está desactivada para este tenant. Actívala desde SysAdmin para habilitar consultas.
        </div>
    @endif

    <div class="ai-layout">
        <div>
            <div class="ai-card mb-3">
                <div class="ai-card-body">
                    <div class="ai-mini-stats">
                        <div class="ai-mini-box">
                            <div class="ai-mini-label">Plan</div>
                            <div class="ai-mini-value" id="aiPlanLabelBox">{{ $aiPlanLabel }}</div>
                        </div>
                       
                        <div class="ai-mini-box">
                            <div class="ai-mini-label">Hoy</div>
                            <div class="ai-mini-value"><span id="aiDailyUsedBox">{{ $usage['daily_used'] ?? 0 }}</span> / <span id="aiDailyLimitBox">{{ $dailyLimitLabel }}</span></div>
                        </div>
                        <div class="ai-mini-box">
                            <div class="ai-mini-label">Mes</div>
                            <div class="ai-mini-value"><span id="aiMonthlyUsedBox">{{ $usage['monthly_used'] ?? 0 }}</span> / <span id="aiMonthlyLimitBox">{{ $monthlyLimitLabel }}</span></div>
                        </div>
                        <div class="ai-mini-box">
                            <div class="ai-mini-label">Contexto</div>
                            <div class="ai-mini-value">{{ $settings->max_context_items ?? 0 }} items</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ai-card mb-3">
                <div class="ai-card-header">
                    <h3 class="ai-card-title">Consulta documental</h3>
                </div>
                <div class="ai-card-body">
                    <form id="aiAskForm" method="POST" action="{{ route('portal.ai.ask') }}">
                        @csrf

                        <div class="ai-toolbar">
                            <button type="button" class="ai-chip" data-ai-prompt="Resume el estado del trámite seleccionado y su etapa actual.">Estado del trámite</button>
                            <button type="button" class="ai-chip" data-ai-prompt="Lista los requisitos pendientes, observados o rechazados del trámite seleccionado.">Requisitos pendientes</button>
                            <button type="button" class="ai-chip" data-ai-prompt="Muestra el historial reciente y los últimos movimientos del trámite seleccionado.">Historial reciente</button>
                            <button type="button" class="ai-chip" data-ai-prompt="Muestra los trámites en curso y finalizados del tenant con un resumen por estatus.">Resumen general</button>
                            <button type="button" class="ai-chip" data-ai-prompt="Dame la lista de proyectos con trámites no concluidos.">Proyectos con abiertos</button>
<button type="button" class="ai-chip" data-ai-prompt="Coméntame de trámites en proceso.">Trámites en proceso</button>
<button type="button" class="ai-chip" data-ai-prompt="Dime qué vence este mes.">Vence este mes</button>
<button type="button" class="ai-chip" data-ai-prompt="Muéstrame los trámites finalizados.">Finalizados</button>
                        </div>

                        <div class="mb-3">
                            <label for="question" class="ai-label">Consulta</label>
                            <textarea
                                id="question"
                                name="question"
                                rows="6"
                                class="form-control"
                                placeholder="Ejemplo: muestra los trámites en curso, cuáles están en cumplimiento y cuáles ya están finalizados."
                            ></textarea>
                        </div>

                        <div class="ai-grid-4 mb-3">
                            <div>
                                <label for="mode" class="ai-label">Modo</label>
                                <select id="mode" name="mode" class="form-select">
                                    <option value="chat">Normal</option>
                                    <option value="reasoning">Reasoning</option>
                                </select>
                            </div>

                            <div>
                                <label for="project_id" class="ai-label">Proyecto</label>
                                <select id="project_id" name="project_id" class="form-select">
                                    <option value="">Sin filtro</option>
                                    @foreach(($projects ?? []) as $project)
                                        <option value="{{ $project->project_id }}">
                                            {{ $project->project_code }} · {{ $project->project_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="procedure_id" class="ai-label">Trámite</label>
                                <select id="procedure_id" name="procedure_id" class="form-select">
                                    <option value="">Sin filtro</option>
                                    @foreach(($procedures ?? []) as $procedure)
                                        <option value="{{ $procedure->procedure_id }}">
                                            #{{ $procedure->procedure_id }} · {{ $procedure->procedure_type_name }}
                                            @if(!empty($procedure->project_name))
                                                · {{ $procedure->project_name }}
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                           <div class="d-flex align-items-end">
    <button
        type="submit"
        id="aiSubmitBtn"
        class="btn btn-primary w-100"
        {{ $canAskAi ? '' : 'disabled' }}
    >
        {{ $aiQuotaReached ? 'Límite alcanzado' : 'Consultar IA' }}
    </button>
</div>
                        </div>

                       <div id="aiStatusLine" class="ai-status-line">
    @if(!$aiEnabled)
        Consulta desactivada para este tenant.
    @elseif($aiQuotaReached)
        Límite de consultas alcanzado. Renueva el plan o amplía la membresía para continuar.
    @else
        Listo para consultar.
    @endif
</div>
                    </form>
                </div>
            </div>

            <div class="ai-card">
                <div class="ai-card-header d-flex justify-content-between align-items-center gap-2">
                    <h3 class="ai-card-title">Resultado</h3>
                    <div class="d-flex gap-2">
                        <button type="button" id="aiCopyBtn" class="btn btn-outline-secondary btn-sm">Copiar</button>
                        <button type="button" id="aiClearBtn" class="btn btn-outline-secondary btn-sm">Limpiar</button>
                    </div>
                </div>
                <div class="ai-card-body">
                    <div id="aiMeta" class="ai-meta" style="display:none;"></div>

                    <div id="aiAnswer" class="ai-answer-box">
                        <div class="ai-answer-placeholder">
                            Aquí aparecerá el resumen encontrado en la base interna y en las fuentes indexadas del tenant.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <aside class="ai-sidebar">
            <div class="ai-card">
                <div class="ai-card-header">
                    <h3 class="ai-card-title">Historial reciente</h3>
                </div>
                <div class="ai-card-body ai-history-list" id="aiHistoryList">
                    @forelse(($recentLogs ?? []) as $log)
                        <div class="ai-log-item" data-question="{{ e($log->question) }}">
                            <div class="d-flex justify-content-between gap-2">
                                <div class="ai-log-question">{{ \Illuminate\Support\Str::limit($log->question, 120) }}</div>
                                <span class="badge {{ $log->status === 'ok' ? 'text-bg-success' : ($log->status === 'blocked' ? 'text-bg-warning' : 'text-bg-danger') }}">
                                    {{ $log->status }}
                                </span>
                            </div>

                            <div class="small text-muted mt-1">
                             
                                @if(!empty($log->created_at))
                                    · {{ $log->created_at }}
                                @endif
                            </div>

                            @if(!empty($log->response_preview))
                                <div class="ai-log-preview">
                                    {{ \Illuminate\Support\Str::limit($log->response_preview, 150) }}
                                </div>
                            @endif

                            <div class="mt-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary ai-reuse-question">
                                    Reusar consulta
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="ai-empty">Aún no hay consultas registradas.</div>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('aiAskForm');
    const answerBox = document.getElementById('aiAnswer');
    const metaBox = document.getElementById('aiMeta');
    const statusLine = document.getElementById('aiStatusLine');
    const submitBtn = document.getElementById('aiSubmitBtn');
    const questionInput = document.getElementById('question');
    const historyList = document.getElementById('aiHistoryList');

    const dailyUsed = document.getElementById('aiDailyUsed');
    const monthlyUsed = document.getElementById('aiMonthlyUsed');
    const dailyLimit = document.getElementById('aiDailyLimit');
    const monthlyLimit = document.getElementById('aiMonthlyLimit');

    const dailyUsedBox = document.getElementById('aiDailyUsedBox');
    const monthlyUsedBox = document.getElementById('aiMonthlyUsedBox');
    const dailyLimitBox = document.getElementById('aiDailyLimitBox');
    const monthlyLimitBox = document.getElementById('aiMonthlyLimitBox');

    const copyBtn = document.getElementById('aiCopyBtn');
    const clearBtn = document.getElementById('aiClearBtn');

    const aiEnabled = @json($aiEnabled);
const dailyLimitNum = @json($dailyLimitNum);
const monthlyLimitNum = @json($monthlyLimitNum);
const isUnlimitedPlan = @json($isUnlimitedPlan);

function currentInt(node) {
    const n = parseInt((node?.textContent || '0').toString().replace(/[^\d]/g, ''), 10);
    return Number.isFinite(n) ? n : 0;
}

function quotaReachedNow() {
    if (!aiEnabled) return true;
    if (isUnlimitedPlan) return false;

    const dailyUsedNow = currentInt(dailyUsedBox || dailyUsed);
    const monthlyUsedNow = currentInt(monthlyUsedBox || monthlyUsed);

    const dailyReachedNow = dailyLimitNum > 0 && dailyUsedNow >= dailyLimitNum;
    const monthlyReachedNow = monthlyLimitNum > 0 && monthlyUsedNow >= monthlyLimitNum;

    return dailyReachedNow || monthlyReachedNow;
}

function refreshSubmitAvailability() {
    const reached = quotaReachedNow();

    submitBtn.disabled = reached || !aiEnabled;

    if (!aiEnabled) {
        submitBtn.textContent = 'Consulta desactivada';
        statusLine.textContent = 'Consulta desactivada para este tenant.';
        return;
    }

    if (reached) {
        submitBtn.textContent = 'Límite alcanzado';
        statusLine.textContent = 'Límite de consultas alcanzado. Renueva el plan o amplía la membresía para continuar.';
    } else {
        submitBtn.textContent = 'Consultar IA';
    }
}

    function esc(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function bindReuseButtons(scope) {
        scope.querySelectorAll('.ai-reuse-question').forEach(btn => {
            btn.addEventListener('click', function () {
                const item = this.closest('.ai-log-item');
                if (!item) return;
                questionInput.value = item.getAttribute('data-question') || '';
                questionInput.focus();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
    }


    function prependRecentLog(log) {
        if (!historyList || !log) return;

        const empty = historyList.querySelector('.ai-empty');
        if (empty) empty.remove();

        const wrapper = document.createElement('div');
        wrapper.className = 'ai-log-item';
        wrapper.setAttribute('data-question', log.question || '');

        const statusClass = log.status === 'ok'
            ? 'text-bg-success'
            : (log.status === 'blocked' ? 'text-bg-warning' : 'text-bg-danger');

        wrapper.innerHTML = `
            <div class="d-flex justify-content-between gap-2">
                <div class="ai-log-question">${esc(log.question || '')}</div>
                <span class="badge ${statusClass}">${esc(log.status || '')}</span>
            </div>
            <div class="small text-muted mt-1">
               
                ${log.created_at ? ' · ' + esc(log.created_at) : ''}
            </div>
            ${log.response_preview ? `<div class="ai-log-preview">${esc(log.response_preview)}</div>` : ''}
            <div class="mt-2">
                <button type="button" class="btn btn-sm btn-outline-secondary ai-reuse-question">
                    Reusar consulta
                </button>
            </div>
        `;

        historyList.prepend(wrapper);
        bindReuseButtons(wrapper);


        const items = historyList.querySelectorAll('.ai-log-item');
        if (items.length > 30) {
            items[items.length - 1].remove();
        }
    }

    document.querySelectorAll('[data-ai-prompt]').forEach(btn => {
        btn.addEventListener('click', function () {
            questionInput.value = this.getAttribute('data-ai-prompt') || '';
            questionInput.focus();
        });
    });

    bindReuseButtons(document);
    refreshSubmitAvailability();

    if (copyBtn) {
        copyBtn.addEventListener('click', async function () {
            const text = answerBox.innerText?.trim() || '';
            if (!text) return;
            await navigator.clipboard.writeText(text);
            statusLine.textContent = 'Respuesta copiada.';
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            answerBox.innerHTML = '<div class="ai-answer-placeholder">Aquí aparecerá el resumen encontrado en la base interna y en las fuentes indexadas del tenant.</div>';
            metaBox.style.display = 'none';
            metaBox.innerHTML = '';
            statusLine.textContent = 'Área de resultado limpiada.';
        });
    }

    if (!form) return;

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (quotaReachedNow()) {
            refreshSubmitAvailability();
            return;
        }
                metaBox.style.display = 'none';
        metaBox.innerHTML = '';
        answerBox.textContent = '';
        statusLine.textContent = 'Analizando base interna y fuentes indexadas...';
        submitBtn.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new FormData(form)
            });

            const json = await response.json();

            if (!response.ok || !json.ok) {
                throw new Error(json.message || 'No se pudo completar la consulta.');
            }

            answerBox.textContent = json.answer || '';

            const sources = Array.isArray(json.sources) ? json.sources : [];
            metaBox.innerHTML =
               
                '<span class="ai-meta-badge">Intent: ' + esc(json.intent || '') + '</span>' +
                '<span class="ai-meta-badge">Fuentes: ' + esc(sources.join(', ')) + '</span>';

            metaBox.style.display = 'flex';

            if (typeof json.daily_used !== 'undefined') {
                if (dailyUsed) dailyUsed.textContent = json.daily_used;
                if (dailyUsedBox) dailyUsedBox.textContent = json.daily_used;
            }

            if (typeof json.monthly_used !== 'undefined') {
                if (monthlyUsed) monthlyUsed.textContent = json.monthly_used;
                if (monthlyUsedBox) monthlyUsedBox.textContent = json.monthly_used;
            }

            if (typeof json.daily_limit_label !== 'undefined') {
                if (dailyLimit) dailyLimit.textContent = json.daily_limit_label;
                if (dailyLimitBox) dailyLimitBox.textContent = json.daily_limit_label;
            }

            if (typeof json.monthly_limit_label !== 'undefined') {
                if (monthlyLimit) monthlyLimit.textContent = json.monthly_limit_label;
                if (monthlyLimitBox) monthlyLimitBox.textContent = json.monthly_limit_label;
            }

            prependRecentLog(json.recent_log || null);

            statusLine.textContent = 'Consulta completada.';
            refreshSubmitAvailability();
       } catch (error) {
    const msg = error.message || 'No se pudo completar la consulta.';
    answerBox.textContent = 'Error: ' + msg;

    if (
        msg.toLowerCase().includes('límite diario') ||
        msg.toLowerCase().includes('limite diario') ||
        msg.toLowerCase().includes('límite mensual') ||
        msg.toLowerCase().includes('limite mensual') ||
        msg.toLowerCase().includes('límite alcanzado') ||
        msg.toLowerCase().includes('limite alcanzado')
    ) {
        statusLine.textContent = 'Límite de consultas alcanzado. Renueva el plan o amplía la membresía para continuar.';
        submitBtn.disabled = true;
        submitBtn.textContent = 'Límite alcanzado';
    } else {
        statusLine.textContent = 'Error al consultar.';
    }
} finally {
    refreshSubmitAvailability();
}
    });
})();
</script>
@endpush