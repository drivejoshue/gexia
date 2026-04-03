@extends('layouts.portal')

@section('title', 'Publicaciones')
@section('header_subtitle', 'Mesa de trabajo de la fase publications')

@section('workspace_header_actions')
    <a href="{{ route('portal.publications.index') }}" class="btn btn-outline-secondary">
        Volver a la bandeja
    </a>
@endsection

@push('styles')
<style>
    .pub-show-shell{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .pub-show-head{
        display:flex;
        flex-wrap:wrap;
        align-items:flex-start;
        justify-content:space-between;
        gap:1rem;
    }

    .pub-show-title{
        margin:0;
        font-size:1.28rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.1;
    }

    .pub-show-sub{
        margin-top:.3rem;
        color:var(--tblr-secondary);
        max-width:920px;
        line-height:1.55;
        font-size:.92rem;
    }

    .pub-alerts{
        display:flex;
        flex-direction:column;
        gap:.75rem;
    }

    .pub-alert-title{
        margin-bottom:.2rem;
        font-size:.9rem;
        font-weight:500;
    }

    .pub-summary-card,
    .pub-stage-rail,
    .pub-block{
        border-radius:20px;
        border:1px solid rgba(15,23,42,.08);
        background:#fff;
        box-shadow:0 10px 24px rgba(15,23,42,.04);
        overflow:hidden;
    }

    .pub-summary-card .card-body,
    .pub-stage-rail .card-body,
    .pub-block .card-body{
        padding:1rem 1.05rem;
    }

    .pub-block .card-header{
        padding:1rem 1.05rem .9rem;
        background:linear-gradient(180deg, rgba(15,23,42,.02), rgba(15,23,42,0));
        border-bottom:1px solid rgba(15,23,42,.06);
    }

    .pub-section-title{
        margin:0;
        font-size:.98rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.2;
    }

    .pub-section-subtitle{
        margin-top:.2rem;
        color:var(--tblr-secondary);
        font-size:.86rem;
        line-height:1.45;
    }

    .pub-summary-grid{
        display:grid;
        gap:1rem;
        grid-template-columns:minmax(0,1.2fr) minmax(320px,.8fr);
    }

    .pub-procedure-row{
        display:flex;
        flex-wrap:wrap;
        gap:.55rem;
        align-items:center;
        margin-bottom:.35rem;
    }

    .pub-procedure-title{
        margin:0;
        font-size:1.1rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.15;
    }

    .pub-inline-meta{
        display:grid;
        gap:.4rem;
        margin-top:.65rem;
    }

    .pub-inline-item{
        display:flex;
        flex-wrap:wrap;
        gap:.35rem;
        color:var(--tblr-secondary);
        font-size:.9rem;
        line-height:1.45;
    }

    .pub-inline-label{
        color:var(--tblr-body-color);
        font-weight:500;
    }

    .pub-kpis{
        display:grid;
        gap:.75rem;
        grid-template-columns:repeat(4,minmax(0,1fr));
        margin-top:1rem;
    }

    .pub-kpi{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        background:#fbfcfe;
        padding:.88rem .95rem;
    }

    .pub-kpi-label{
        font-size:.73rem;
        color:var(--tblr-secondary);
        margin-bottom:.18rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        line-height:1.2;
    }

    .pub-kpi-value{
        font-size:1.02rem;
        font-weight:500;
        line-height:1.1;
    }

    .pub-actions{
        display:grid;
        gap:.6rem;
    }

    .pub-actions form,
    .pub-actions .btn{
        width:100%;
    }

    .pub-soft-hint{
        font-size:.82rem;
        color:var(--tblr-secondary);
        line-height:1.45;
        padding:.15rem .05rem 0;
    }

    .pub-meta-grid{
        display:grid;
        grid-template-columns:repeat(2,minmax(0,1fr));
        gap:.75rem;
        margin-top:.95rem;
    }

    .pub-meta{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        padding:.85rem .9rem;
        background:#fbfcfe;
    }

    .pub-meta-label{
        font-size:.72rem;
        color:var(--tblr-secondary);
        margin-bottom:.18rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        line-height:1.2;
    }

    .pub-meta-value{
        font-size:.94rem;
        font-weight:500;
        line-height:1.35;
        color:var(--tblr-body-color);
    }

    .workflow-rail{
        display:flex;
        gap:.75rem;
        overflow-x:auto;
        padding-bottom:.2rem;
        scroll-snap-type:x proximity;
        scrollbar-width:thin;
    }

    .workflow-pill{
        min-width:214px;
        border:1px solid rgba(15,23,42,.08);
        border-radius:18px;
        padding:.9rem .95rem;
        background:#fff;
        flex:0 0 auto;
        box-shadow:0 6px 14px rgba(15,23,42,.03);
        scroll-snap-align:center;
    }

    .workflow-pill.is-completed{
        background:rgba(46,184,92,.06);
        border-color:rgba(46,184,92,.18);
        color:#2f7d59;
    }

    .workflow-pill.is-current{
        background:rgba(32,107,196,.08);
        border-color:rgba(32,107,196,.18);
        color:#206bc4;
    }

    .workflow-pill-name{
        font-size:.94rem;
        font-weight:500;
        line-height:1.25;
    }

    .workflow-pill-key{
        margin-top:.18rem;
        font-size:.77rem;
        opacity:.84;
        line-height:1.2;
    }

    .workflow-pill-state{
        margin-top:.45rem;
        font-size:.79rem;
        font-weight:500;
        opacity:.92;
    }

    .pub-content{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .pub-doc-card{
        border:1px solid rgba(15,23,42,.08);
        border-radius:18px;
        background:#fff;
        overflow:hidden;
        height:100%;
    }

    .pub-doc-head{
        padding:.95rem 1rem .9rem;
        border-bottom:1px solid rgba(15,23,42,.06);
        background:linear-gradient(180deg, rgba(15,23,42,.02), rgba(15,23,42,0));
    }

    .pub-doc-body{
        padding:1rem;
    }

    .pub-doc-title{
        font-size:.97rem;
        font-weight:500;
        line-height:1.25;
        color:var(--tblr-body-color);
    }

    .pub-doc-sub{
        margin-top:.2rem;
        color:var(--tblr-secondary);
        font-size:.8rem;
    }

    .pub-file-name{
        font-size:.94rem;
        font-weight:500;
        line-height:1.3;
        color:var(--tblr-body-color);
    }

    .pub-file-meta{
        color:var(--tblr-secondary);
        font-size:.82rem;
        line-height:1.45;
        margin-top:.2rem;
    }

    .pub-empty-note{
        color:var(--tblr-secondary);
        font-size:.88rem;
        line-height:1.45;
    }

    .workspace-viewer-toolbar{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:.75rem;
        flex-wrap:wrap;
        margin-bottom:.9rem;
    }

    .workspace-viewer-title{
        font-size:.95rem;
        font-weight:500;
        line-height:1.2;
    }

    .workspace-viewer-sub{
        color:var(--tblr-secondary);
        font-size:.82rem;
        margin-top:.16rem;
    }

    .workspace-drawer-section{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .portal-drawer-head-main{
        min-width:0;
    }

    .portal-drawer-title{
        font-size:.96rem;
        font-weight:500;
        line-height:1.2;
        margin:0;
    }

    .portal-drawer-sub{
        color:var(--tblr-secondary);
        font-size:.82rem;
        margin-top:.16rem;
        line-height:1.4;
        white-space:nowrap;
        overflow:hidden;
        text-overflow:ellipsis;
    }

    .portal-tab-panel{
        display:none;
    }

    .portal-tab-panel.is-active{
        display:block;
    }

    .badge{
        font-weight:500;
    }

    @media (max-width: 1199.98px){
        .pub-summary-grid{
            grid-template-columns:1fr;
        }
    }

    @media (max-width: 991.98px){
        .pub-kpis{
            grid-template-columns:repeat(2,minmax(0,1fr));
        }

        .pub-meta-grid{
            grid-template-columns:1fr;
        }
    }

    @media (max-width: 767.98px){
        .pub-kpis{
            grid-template-columns:1fr 1fr;
        }
    }

    @media (max-width: 575.98px){
        .pub-kpis{
            grid-template-columns:1fr;
        }
    }
</style>


@endpush

@section('content')
@php
    $stageState = $snapshot['stage_state'] ?? null;
    $deadlines = $snapshot['deadlines'] ?? [];
    $documents = $snapshot['documents'] ?? [];
    $readiness = $snapshot['readiness'] ?? [];

    $procedureId = $procedure->id ?? $summary->id ?? null;
    $folio = $procedure->folio ?? $summary->folio ?? '—';
    $title = $procedure->title ?? $summary->title ?? 'Trámite';
    $status = $procedure->status ?? $summary->status ?? '—';
    $currentStageKey = $procedure->current_stage_key ?? $summary->current_stage_key ?? null;
    $projectName = $procedure->project->name ?? $summary->project_name ?? '—';
    $projectCode = $procedure->project->code ?? $summary->project_code ?? '—';

    $canComplete = !empty($readiness['complete']);
    $isCurrentStage = $currentStageKey === 'publications';

    $timerData = $timer ?? ($snapshot['timer'] ?? null) ?? ($deadlines['timer'] ?? null);
    $dueAt = $deadlines['due_at'] ?? ($stageState->due_at ?? null);
    $remainingBusinessDays = $deadlines['remaining_business_days'] ?? null;

    $uploadedDocs = collect($documents)->filter(fn ($doc) => !empty($doc['uploaded']))->count();
    $totalDocs = collect($documents)->count();

    $stageLabel = $isCurrentStage ? 'En publicaciones' : 'Fase registrada';
    $stageClass = $isCurrentStage ? 'bg-blue-lt text-blue' : 'bg-secondary-lt text-secondary';
@endphp

<div class="pub-show-shell">
    <div class="pub-show-head">
        <div>
            <div class="page-pretitle">Operación interna</div>
            <h2 class="pub-show-title">Ficha de publicaciones y acuse de entrega</h2>
            <div class="pub-show-sub">
                Opera la fase desde una sola pantalla. El timeline y el visor viven en el panel lateral.
            </div>
        </div>
    </div>

    <div class="pub-alerts">
        @if(session('ok'))
            <div class="alert alert-success mb-0">{{ session('ok') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger mb-0">
                <div class="pub-alert-title">Corrige lo siguiente:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <div class="card pub-summary-card">
        <div class="card-body">
            <div class="pub-summary-grid">
                <div>
                    <div class="pub-procedure-row">
                        <h3 class="pub-procedure-title">{{ $title }}</h3>
                        <span class="badge {{ $stageClass }}">{{ $stageLabel }}</span>
                        @if(!empty($timerData))
                            <span class="badge {{ $timerData['class'] ?? 'bg-secondary-lt text-secondary' }}">
                                {{ $timerData['label'] ?? 'Plazo' }}
                            </span>
                        @endif
                    </div>

                    <div class="pub-inline-meta">
                        <div class="pub-inline-item">
                            <span class="pub-inline-label">Folio</span>
                            <span>{{ $folio }}</span>
                        </div>

                        <div class="pub-inline-item">
                            <span class="pub-inline-label">Proyecto</span>
                            <span>{{ $projectName }} · {{ $projectCode }}</span>
                        </div>

                        <div class="pub-inline-item">
                            <span class="pub-inline-label">Etapa actual</span>
                            <span>{{ $stageState->stage_name ?? 'Publicaciones' }}</span>
                        </div>

                        <div class="pub-inline-item">
                            <span class="pub-inline-label">Estado general</span>
                            <span>{{ $status }}</span>
                        </div>
                    </div>

                    <div class="pub-kpis">
                        <div class="pub-kpi">
                            <div class="pub-kpi-label">Documentos cargados</div>
                            <div class="pub-kpi-value">{{ $uploadedDocs }}/{{ $totalDocs }}</div>
                        </div>

                        <div class="pub-kpi">
                            <div class="pub-kpi-label">Cumplimiento</div>
                            <div class="pub-kpi-value">{{ $canComplete ? 'Completo' : 'Pendiente' }}</div>
                        </div>

                        <div class="pub-kpi">
                            <div class="pub-kpi-label">Días hábiles</div>
                            <div class="pub-kpi-value">{{ $remainingBusinessDays ?? '—' }}</div>
                        </div>

                        <div class="pub-kpi">
                            <div class="pub-kpi-label">Plazo</div>
                            <div class="pub-kpi-value">{{ $timerData['text'] ?? '—' }}</div>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="pub-actions">
                        <button type="button" class="btn btn-outline-secondary" data-drawer-toggle>
                            Abrir timeline / visor
                        </button>

                        <div class="pub-soft-hint">
                            Usa el panel lateral para revisar la cronología del trámite y abrir documentos sin salir de esta vista.
                        </div>
                    </div>

                    <div class="pub-meta-grid">
                        <div class="pub-meta">
                            <div class="pub-meta-label">Inicio de fase</div>
                            <div class="pub-meta-value">
                                {{ !empty($stageState?->started_at) ? \Illuminate\Support\Carbon::parse($stageState->started_at)->format('d/m/Y H:i') : '—' }}
                            </div>
                        </div>

                        <div class="pub-meta">
                            <div class="pub-meta-label">Vencimiento</div>
                            <div class="pub-meta-value">
                                {{ !empty($dueAt) ? \Illuminate\Support\Carbon::parse($dueAt)->format('d/m/Y H:i') : '—' }}
                            </div>
                        </div>

                        <div class="pub-meta">
                            <div class="pub-meta-label">Plazo</div>
                            <div class="pub-meta-value">
                                {{ $timerData['text'] ?? '—' }}
                                @if(!empty($dueAt))
                                    <div class="text-secondary small mt-1">
                                        Fecha límite: {{ \Illuminate\Support\Carbon::parse($dueAt)->translatedFormat('d M Y · H:i') }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="pub-meta">
                            <div class="pub-meta-label">Avance</div>
                            <div class="pub-meta-value">{{ $canComplete ? 'Listo para cierre' : 'Faltan documentos' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card pub-stage-rail">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-3">
                <div>
                    <h3 class="pub-section-title">Ruta del trámite</h3>
                    <div class="pub-section-subtitle">Etapas ordenadas del expediente operativo.</div>
                </div>

                <button type="button" class="btn btn-outline-secondary btn-sm" data-drawer-toggle>
                    Abrir timeline / visor
                </button>
            </div>

            @if(!empty($stages) && count($stages))
                <div class="workflow-rail" id="workflowRail">
                    @foreach($stages as $stage)
                        @php
                            $pillClass = $stage->state === 'completed'
                                ? 'is-completed'
                                : ($stage->state === 'current' ? 'is-current' : '');
                        @endphp

                        <div class="workflow-pill {{ $pillClass }}">
                            <div class="workflow-pill-name">{{ $stage->name }}</div>
                            <div class="workflow-pill-key">{{ $stage->stage_key }}</div>
                            <div class="workflow-pill-state">
                                @if($stage->state === 'completed')
                                    Completada
                                @elseif($stage->state === 'current')
                                    Actual
                                @else
                                    Pendiente
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-secondary">No hay etapas configuradas.</div>
            @endif
        </div>
    </div>

    <div class="pub-content">
        <div class="card pub-block">
            <div class="card-header">
                <div>
                    <h3 class="pub-section-title">Documentos de la etapa</h3>
                    <div class="pub-section-subtitle">
                        Sube, reemplaza y revisa las publicaciones y el acuse de entrega desde esta misma ficha.
                    </div>
                </div>
            </div>
<div class="card-body">
    <div class="row g-3">
        @foreach($documents as $doc)
            <div class="col-xl-4">
                <div class="pub-doc-card">
                    <div class="pub-doc-head">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="pub-doc-title">{{ $doc['label'] }}</div>
                                <div class="pub-doc-sub">{{ $doc['key'] }}</div>
                            </div>

                            @if(!empty($doc['uploaded']))
                                <span class="badge bg-green-lt text-green">Cargado</span>
                            @else
                                <span class="badge bg-warning-lt text-warning">Pendiente</span>
                            @endif
                        </div>
                    </div>

                    <div class="pub-doc-body">
                       @if(!empty($doc['attachment']))
    <div class="pub-file-name">{{ $doc['attachment']->file_name }}</div>
    <div class="pub-file-meta">
        {{ !empty($doc['uploaded_at']) ? \Illuminate\Support\Carbon::parse($doc['uploaded_at'])->format('d/m/Y H:i') : '—' }}
    </div>

    <div class="mt-3 d-flex gap-2 flex-wrap">
        @if(!empty($doc['view_url']))
            <button type="button"
                    class="btn btn-sm btn-outline-primary"
                    data-open-doc
                    data-doc-url="{{ $doc['view_url'] }}"
                    data-doc-title="{{ $doc['attachment']->file_name }}">
                Ver documento
            </button>
        @endif

        @if(!empty($doc['download_url']))
            <a href="{{ $doc['download_url'] }}"
               class="btn btn-sm btn-primary">
                Descargar
            </a>
        @endif
    </div>
@else
    <div class="pub-empty-note mb-3">Sin archivo cargado.</div>
@endif

@if($isCurrentStage && !empty($doc['upload_url']))
    <form method="POST"
          action="{{ $doc['upload_url'] }}"
          enctype="multipart/form-data"
          class="mt-3">
        @csrf

        <div class="mb-2">
            <input type="file"
                   name="file"
                   accept="application/pdf"
                   class="form-control"
                   required>
        </div>

        <button class="btn btn-primary btn-sm" type="submit">
            {{ !empty($doc['uploaded']) ? 'Reemplazar PDF' : 'Subir PDF' }}
        </button>
    </form>
@endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
        @if($isCurrentStage)
            <div class="card pub-block">
                <div class="card-header">
                    <div>
                        <h3 class="pub-section-title">Cierre de fase</h3>
                        <div class="pub-section-subtitle">
                            Esta fase se concluye cuando estén cargadas las publicaciones obligatorias y el acuse correspondiente.
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <form method="POST" action="{{ route('portal.procedures.publications.complete', ['procedure' => $procedureId]) }}">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label">Observaciones / comentarios</label>
                            <textarea name="notes"
                                      rows="3"
                                      class="form-control"
                                      placeholder="Comentarios de cierre, observaciones del gestor o notas internas.">{{ old('notes') }}</textarea>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div>
                                <div class="pub-file-meta">
                                    El avance se resolverá con el flujo configurado para el trámite.
                                </div>

                                @unless($canComplete)
                                    <div class="text-warning small mt-2">
                                        Aún faltan documentos obligatorios para habilitar el avance.
                                    </div>
                                @endunless
                            </div>

                            <button type="submit"
                                    class="btn btn-primary"
                                    {{ $canComplete ? '' : 'disabled' }}>
                                Marcar fase terminada y continuar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@section('portal_drawer')
<aside class="portal-drawer">
    <div class="portal-drawer-head">
        <div class="portal-drawer-head-main">
            <div class="portal-drawer-title">Panel de trabajo</div>
            <div class="portal-drawer-sub">{{ $folio }} · {{ $projectCode }}</div>
        </div>

        <button type="button" class="btn btn-sm btn-outline-secondary" data-drawer-toggle>
            Cerrar
        </button>
    </div>

    <div class="portal-drawer-tabs">
        <div class="nav nav-pills nav-pills-sm gap-2">
            <button type="button" class="btn btn-outline-secondary active" data-drawer-tab="timeline">
                Timeline
            </button>
            <button type="button" class="btn btn-outline-secondary" data-drawer-tab="viewer">
                Documento
            </button>
        </div>
    </div>

    <div class="portal-drawer-body">
        <div class="portal-tab-panel is-active" data-drawer-panel="timeline">
            <div class="workspace-drawer-section">
                @include('portal.components.procedure-timeline-compact', ['timeline' => $timeline])
            </div>
        </div>

        <div class="portal-tab-panel" data-drawer-panel="viewer">
            <div class="workspace-viewer-toolbar">
                <div>
                    <div class="workspace-viewer-title" data-workspace-viewer-title>Documento</div>
                    <div class="workspace-viewer-sub">Vista integrada del expediente</div>
                </div>

                <button type="button"
                        class="btn btn-sm btn-outline-secondary"
                        onclick="PortalWorkspace.setDrawerTab('timeline')">
                    Volver a timeline
                </button>
            </div>

            <div data-workspace-viewer-empty class="portal-viewer-empty">
                Selecciona un documento desde la ficha para verlo aquí, sin abrir otra pestaña.
            </div>

            <div data-workspace-viewer-wrap class="d-none">
                <iframe data-workspace-viewer class="portal-viewer-frame" src="about:blank"></iframe>
            </div>
        </div>
    </div>
</aside>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const rail = document.getElementById('workflowRail');
    const current = rail ? rail.querySelector('.workflow-pill.is-current') : null;

    if (!rail || !current) return;

    const centerCurrentStage = () => {
        const targetLeft = current.offsetLeft - (rail.clientWidth / 2) + (current.clientWidth / 2);
        rail.scrollTo({
            left: Math.max(0, targetLeft),
            behavior: 'smooth'
        });
    };

    requestAnimationFrame(centerCurrentStage);
    window.addEventListener('resize', centerCurrentStage, { passive: true });
});
</script>
@endpush