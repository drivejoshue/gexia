@extends('layouts.applicant')

@section('title', 'Asistente IA')
@section('page_title', 'Asistente IA')
@section('page_kicker', 'Portal del solicitante')

@push('styles')
<style>
    .ai-layout{
        display:grid;
        grid-template-columns:minmax(0,1fr) 340px;
        gap:1rem;
    }

    .ai-card{
        border:1px solid rgba(31,78,121,.10);
        border-radius:18px;
        background:rgba(255,255,255,.92);
        box-shadow:0 12px 28px rgba(22,46,77,.06);
    }

    .ai-card-header{
        padding:1rem 1rem .85rem 1rem;
        border-bottom:1px solid rgba(31,78,121,.08);
    }

    .ai-card-title{
        margin:0;
        font-size:1rem;
        font-weight:700;
        color:#173a5b;
    }

    .ai-card-body{
        padding:1rem;
    }

    .ai-mini-stats{
        display:grid;
        grid-template-columns:repeat(4, minmax(0, 1fr));
        gap:.75rem;
    }

    .ai-mini-box{
        border:1px solid rgba(31,78,121,.10);
        border-radius:16px;
        background:linear-gradient(180deg, rgba(255,255,255,.96), rgba(244,248,252,.96));
        padding:.9rem .95rem;
    }

    .ai-mini-label{
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.06em;
        color:#6b7a8c;
        margin-bottom:.18rem;
    }

    .ai-mini-value{
        font-size:1rem;
        font-weight:700;
        color:#173a5b;
    }

    .ai-toolbar{
        display:flex;
        flex-wrap:wrap;
        gap:.55rem;
        margin-bottom:1rem;
    }

    .ai-chip{
        border:1px solid rgba(31,78,121,.12);
        background:rgba(31,78,121,.04);
        color:#173a5b;
        border-radius:999px;
        padding:.52rem .78rem;
        font-size:.82rem;
        font-weight:600;
        line-height:1;
        cursor:pointer;
        transition:.18s ease;
    }

    .ai-chip:hover{
        background:rgba(31,78,121,.08);
    }

    .ai-label{
        font-size:.82rem;
        font-weight:600;
        color:#173a5b;
        margin-bottom:.35rem;
        display:block;
    }

    .ai-grid-4{
        display:grid;
        grid-template-columns:repeat(4, minmax(0,1fr));
        gap:.75rem;
    }

    .ai-status-line{
        min-height:1.2rem;
        font-size:.84rem;
        color:#6b7a8c;
    }

    .ai-answer-box{
        min-height:260px;
        border:1px solid rgba(31,78,121,.08);
        border-radius:16px;
        background:#fff;
        padding:1rem;
        white-space:pre-wrap;
        line-height:1.6;
        color:#243447;
    }

    .ai-answer-placeholder{
        color:#7b8794;
    }

    .ai-meta{
        display:flex;
        flex-wrap:wrap;
        gap:.5rem;
        margin-bottom:.85rem;
    }

    .ai-meta-badge{
        display:inline-flex;
        align-items:center;
        gap:.35rem;
        padding:.42rem .7rem;
        border-radius:999px;
        font-size:.76rem;
        font-weight:600;
        background:rgba(31,78,121,.08);
        color:#1f4e79;
    }

    .ai-sidebar{
        min-width:0;
    }

    .ai-history-list{
        display:flex;
        flex-direction:column;
        gap:.9rem;
    }

    .ai-log-item{
        border-bottom:1px solid rgba(31,78,121,.08);
        padding-bottom:.9rem;
    }

    .ai-log-item:last-child{
        border-bottom:none;
        padding-bottom:0;
    }

    .ai-log-question{
        font-size:.92rem;
        font-weight:600;
        color:#173a5b;
    }

    .ai-log-preview{
        margin-top:.45rem;
        font-size:.85rem;
        color:#6b7a8c;
    }

    .ai-empty{
        color:#7b8794;
        font-size:.9rem;
    }

    .ai-disabled-banner{
        border:1px solid rgba(194,132,32,.18);
        background:rgba(194,132,32,.08);
        color:#8a5d0c;
        border-radius:16px;
        padding:.9rem 1rem;
        margin-bottom:1rem;
        font-weight:600;
    }

    @media (max-width: 1199.98px){
        .ai-layout{
            grid-template-columns:1fr;
        }

        .ai-mini-stats{
            grid-template-columns:repeat(2, minmax(0, 1fr));
        }

        .ai-grid-4{
            grid-template-columns:repeat(2, minmax(0,1fr));
        }
    }

    @media (max-width: 767.98px){
        .ai-mini-stats,
        .ai-grid-4{
            grid-template-columns:1fr;
        }

        .ai-card-body,
        .ai-card-header{
            padding:.9rem;
        }
    }
</style>
@endpush

@section('content')
    @php
        $aiEnabled = (bool)($settings->enabled ?? false);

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
            La consulta asistida no está disponible para este tenant.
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
                            <div class="ai-mini-value">
                                <span id="aiDailyUsedBox">{{ $usage['daily_used'] ?? 0 }}</span> /
                                <span id="aiDailyLimitBox">{{ $dailyLimitLabel }}</span>
                            </div>
                        </div>

                        <div class="ai-mini-box">
                            <div class="ai-mini-label">Mes</div>
                            <div class="ai-mini-value">
                                <span id="aiMonthlyUsedBox">{{ $usage['monthly_used'] ?? 0 }}</span> /
                                <span id="aiMonthlyLimitBox">{{ $monthlyLimitLabel }}</span>
                            </div>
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
                    <form id="aiAskForm" method="POST" action="{{ route('applicant.ai.ask') }}">
                        @csrf

                        <div class="ai-toolbar">
                            <button type="button" class="ai-chip" data-ai-prompt="Resume el estado de mis trámites y su etapa actual.">Estado de mis trámites</button>
                            <button type="button" class="ai-chip" data-ai-prompt="Lista mis requisitos pendientes, observados o rechazados del trámite seleccionado.">Requisitos pendientes</button>
                            <button type="button" class="ai-chip" data-ai-prompt="Muestra el historial reciente y los últimos movimientos del trámite seleccionado.">Historial reciente</button>
                            <button type="button" class="ai-chip" data-ai-prompt="Resume mis trámites en curso y finalizados.">Resumen general</button>
                            <button type="button" class="ai-chip" data-ai-prompt="Dame la lista de mis proyectos con trámites no concluidos.">Proyectos con abiertos</button>
                            <button type="button" class="ai-chip" data-ai-prompt="Coméntame de mis trámites en proceso.">Trámites en proceso</button>
                            <button type="button" class="ai-chip" data-ai-prompt="Dime qué vence este mes en mis trámites.">Vence este mes</button>
                            <button type="button" class="ai-chip" data-ai-prompt="Muéstrame mis trámites finalizados.">Finalizados</button>
                        </div>

                        <div class="mb-3">
                            <label for="question" class="ai-label">Consulta</label>
                            <textarea
                                id="question"
                                name="question"
                                rows="6"
                                class="form-control"
                                placeholder="Ejemplo: muestra mis trámites en curso, cuáles están en cumplimiento y cuáles ya están finalizados."
                            ></textarea>
                        </div>

                        <div class="ai-grid-4 mb-3">
                            <div>
                                <label for="mode" class="ai-label">Modo</label>
                                <select id="mode" name="mode" class="form-select">
                                    <option value="chat">Normal</option>
                                    <option value="reasoning">Analítico</option>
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
                            Aquí aparecerá el resultado documental de tu consulta.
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
            answerBox.innerHTML = '<div class="ai-answer-placeholder">Aquí aparecerá el resultado documental de tu consulta.</div>';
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
        statusLine.textContent = 'Analizando tus registros y documentos visibles...';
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