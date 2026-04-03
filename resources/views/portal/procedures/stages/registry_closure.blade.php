@extends('layouts.portal')

@section('title', 'Cierre de registro')
@section('header_subtitle', 'Mesa de trabajo de la fase registry_closure')

@section('workspace_header_actions')
    <a href="{{ route('portal.registry-closure.index') }}" class="btn btn-outline-secondary">
        <i class="ti ti-arrow-left me-1"></i>
        Volver a la bandeja
    </a>
@endsection

@push('styles')
<style>
    .filing-show-shell{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .filing-show-head{
        display:flex;
        flex-wrap:wrap;
        align-items:flex-start;
        justify-content:space-between;
        gap:1rem;
    }

    .filing-show-title{
        margin:0;
        font-size:1.28rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.1;
    }

    .filing-show-sub{
        margin-top:.3rem;
        color:var(--tblr-secondary);
        max-width:920px;
        line-height:1.55;
        font-size:.92rem;
    }

    .filing-alerts{
        display:flex;
        flex-direction:column;
        gap:.75rem;
    }

    .filing-alert-title{
        margin-bottom:.2rem;
        font-size:.9rem;
        font-weight:500;
    }

    .filing-summary-card,
    .filing-stage-rail,
    .filing-block{
        border-radius:20px;
        border:1px solid rgba(15,23,42,.08);
        background:#fff;
        box-shadow:0 10px 24px rgba(15,23,42,.04);
        overflow:hidden;
    }

    .filing-summary-card .card-body,
    .filing-stage-rail .card-body,
    .filing-block .card-body{
        padding:1rem 1.05rem;
    }

    .filing-block .card-header{
        padding:1rem 1.05rem .9rem;
        background:linear-gradient(180deg, rgba(15,23,42,.02), rgba(15,23,42,0));
        border-bottom:1px solid rgba(15,23,42,.06);
    }

    .filing-section-title{
        margin:0;
        font-size:.98rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.2;
        display:flex;
        align-items:center;
        gap:.4rem;
    }

    .filing-section-subtitle{
        margin-top:.2rem;
        color:var(--tblr-secondary);
        font-size:.86rem;
        line-height:1.45;
    }

    .filing-summary-grid{
        display:grid;
        gap:1rem;
        grid-template-columns:minmax(0,1.2fr) minmax(320px,.8fr);
    }

    .filing-procedure-row{
        display:flex;
        flex-wrap:wrap;
        gap:.55rem;
        align-items:center;
        margin-bottom:.35rem;
    }

    .filing-procedure-title{
        margin:0;
        font-size:1.2rem;
        font-weight:600;
        letter-spacing:-.01em;
        line-height:1.15;
    }

    .filing-inline-meta{
        display:grid;
        gap:.4rem;
        margin-top:.65rem;
    }

    .filing-inline-item{
        display:flex;
        flex-wrap:wrap;
        gap:.35rem;
        color:var(--tblr-secondary);
        font-size:.9rem;
        line-height:1.45;
    }

    .filing-inline-label{
        color:var(--tblr-body-color);
        font-weight:500;
    }

    .filing-kpis{
        display:grid;
        gap:.75rem;
        grid-template-columns:repeat(4,minmax(0,1fr));
        margin-top:1rem;
    }

    .filing-kpi{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        background:#fbfcfe;
        padding:.88rem .95rem;
        position:relative;
        overflow:hidden;
    }

    .filing-kpi::before{
        content:"";
        position:absolute;
        inset:0 auto 0 0;
        width:4px;
        background:rgba(32,107,196,.35);
    }

    .filing-kpi.is-green::before{ background:rgba(46,184,92,.45); }
    .filing-kpi.is-orange::before{ background:rgba(255,146,43,.48); }
    .filing-kpi.is-red::before{ background:rgba(214,57,57,.42); }
    .filing-kpi.is-blue::before{ background:rgba(32,107,196,.45); }

    .filing-kpi-top{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:.5rem;
        margin-bottom:.35rem;
    }

    .filing-kpi-label{
        font-size:.73rem;
        color:var(--tblr-secondary);
        margin-bottom:0;
        text-transform:uppercase;
        letter-spacing:.04em;
        line-height:1.2;
    }

    .filing-kpi-icon{
        width:2rem;
        height:2rem;
        border-radius:12px;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        background:rgba(15,23,42,.05);
        color:var(--tblr-body-color);
        font-size:1rem;
    }

    .filing-kpi-value{
        font-size:1.02rem;
        font-weight:500;
        line-height:1.15;
    }

    .filing-actions{
        display:grid;
        gap:.6rem;
    }

    .filing-actions form,
    .filing-actions .btn{
        width:100%;
    }

    .filing-soft-hint{
        font-size:.82rem;
        color:var(--tblr-secondary);
        line-height:1.45;
        padding:.15rem .05rem 0;
    }

    .filing-meta-grid{
        display:grid;
        grid-template-columns:repeat(2,minmax(0,1fr));
        gap:.75rem;
        margin-top:.95rem;
    }

    .filing-meta{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        padding:.85rem .9rem;
        background:#fbfcfe;
        position:relative;
    }

    .filing-meta-icon{
        width:1.85rem;
        height:1.85rem;
        border-radius:12px;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        background:rgba(15,23,42,.05);
        color:var(--tblr-secondary);
        margin-bottom:.4rem;
    }

    .filing-meta-label{
        font-size:.72rem;
        color:var(--tblr-secondary);
        margin-bottom:.18rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        line-height:1.2;
    }

    .filing-meta-value{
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
        position:relative;
    }

    .workflow-pill::after{
        content:"";
        position:absolute;
        inset:auto 0 0 0;
        height:3px;
        background:transparent;
        border-radius:999px;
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

    .workflow-pill.is-current::after{
        background:#206bc4;
    }

    .workflow-pill.is-completed::after{
        background:#2fb85c;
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

    .filing-content{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .filing-soft-box{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        padding:.95rem;
        background:#fbfcfe;
        height:100%;
        transition:box-shadow .18s ease, transform .18s ease, border-color .18s ease;
    }

    .filing-soft-box:hover{
        box-shadow:0 14px 28px rgba(15,23,42,.06);
        transform:translateY(-1px);
    }

    .filing-soft-box-title{
        font-size:.9rem;
        font-weight:500;
        margin-bottom:.25rem;
        color:var(--tblr-body-color);
        display:flex;
        align-items:center;
        gap:.4rem;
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

    .filing-status-badge{
        display:inline-flex;
        align-items:center;
        gap:.38rem;
        font-weight:600;
    }

    .filing-summary-card{
        background:
            radial-gradient(circle at top right, rgba(32,107,196,.10), transparent 26%),
            linear-gradient(180deg, #ffffff 0%, #fbfcfe 100%);
    }

    .filing-hero-line{
        display:flex;
        flex-wrap:wrap;
        gap:.55rem;
        align-items:center;
        margin-bottom:.55rem;
    }

    .filing-block .btn{
        font-weight:600;
    }

    .badge{
        font-weight:500;
    }

    @media (max-width: 1199.98px){
        .filing-summary-grid{
            grid-template-columns:1fr;
        }
    }

    @media (max-width: 991.98px){
        .filing-kpis{
            grid-template-columns:repeat(2,minmax(0,1fr));
        }

        .filing-meta-grid{
            grid-template-columns:1fr;
        }
    }

    @media (max-width: 767.98px){
        .filing-kpis{
            grid-template-columns:1fr 1fr;
        }
    }

    @media (max-width: 575.98px){
        .filing-kpis{
            grid-template-columns:1fr;
        }
    }
</style>
@endpush

@section('content')
@php
    $folio = $procedure->folio ?? '—';
    $status = $procedure->status ?? '—';
    $currentStageKey = $procedure->current_stage_key ?? null;
    $projectName = $procedure->project_name ?? '—';
    $projectCode = $procedure->project_code ?? '—';
    $procedureTypeName = $procedure->procedure_type_name ?? '—';

    $isCurrentStage = $currentStageKey === 'registry_closure';
    $closureResult = $closure['result'] ?? null;
    $closureClosedAt = $closure['closed_at'] ?? $procedure->concluded_at ?? null;
    $annualReady = !empty($closure['annual_ready']);

    $stageLabel = $closureResult === 'positive'
        ? 'Cierre positivo'
        : ($isCurrentStage ? 'En cierre de registro' : 'Fase registrada');

    $stageClass = $closureResult === 'positive'
        ? 'bg-green-lt text-green'
        : ($isCurrentStage ? 'bg-blue-lt text-blue' : 'bg-secondary-lt text-secondary');

    $stageIcon = $closureResult === 'positive'
        ? 'ti-circle-check'
        : ($isCurrentStage ? 'ti-flag-check' : 'ti-history');

    $timerData = $timer ?? null;

    $stageLabelMap = [
        'request_submission' => 'Solicitud del proyecto',
        'requirements_upload' => 'Carga de requisitos',
        'manager_validation' => 'Validación del gestor',
        'biologist_review' => 'Dictamen / revisión técnica',
        'filing_and_payment' => 'Presentación, orden de pago y acuse',
        'publications' => 'Publicaciones y acuse de entrega',
        'resolution_upload' => 'Resolutivo',
        'guarantee_policy' => 'Póliza de fianza',
        'works_evidence' => 'Evidencias de obra',
        'conditional_compliance' => 'Cumplimiento de condicionantes',
        'registry_closure' => 'Cierre de registro',
    ];
@endphp

<div class="filing-show-shell">
    <div class="filing-show-head">
        <div>
            <div class="page-pretitle">Fase final</div>
            <h2 class="filing-show-title">Ficha de cierre de registro</h2>
            <div class="filing-show-sub">
                Decide el cierre final del trámite, revisa comentarios y usa el timeline lateral para validar el historial reciente.
            </div>
        </div>
    </div>

    <div class="filing-alerts">
        @if(session('ok'))
            <div class="alert alert-success mb-0">{{ session('ok') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger mb-0">
                <div class="filing-alert-title">Corrige lo siguiente:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <div class="card filing-summary-card">
        <div class="card-body">
            <div class="filing-summary-grid">
                <div>
                    <div class="filing-hero-line">
                        <span class="badge {{ $stageClass }} filing-status-badge">
                            <i class="ti {{ $stageIcon }}"></i>
                            {{ $stageLabel }}
                        </span>

                        @if($annualReady)
                            <span class="badge bg-green-lt text-green filing-status-badge">
                                <i class="ti ti-repeat"></i>
                                Listo para ciclo anual
                            </span>
                        @endif

                        @if($timerData && $status !== 'closed')
                            <span class="badge {{ $timerData['class'] }} filing-status-badge">
                                <i class="ti ti-hourglass-high"></i>
                                {{ $timerData['label'] }}
                            </span>
                        @endif
                    </div>

                    <div class="filing-procedure-row">
                        <h3 class="filing-procedure-title">{{ $procedureTypeName }} · {{ $projectName }}</h3>
                    </div>

                    <div class="filing-inline-meta">
                        <div class="filing-inline-item">
                            <span class="filing-inline-label">Folio de sistema</span>
                            <span>{{ $folio }}</span>
                        </div>

                        <div class="filing-inline-item">
                            <span class="filing-inline-label">Proyecto</span>
                            <span>{{ $projectName }} · {{ $projectCode }}</span>
                        </div>

                        <div class="filing-inline-item">
                            <span class="filing-inline-label">Trámite</span>
                            <span>{{ $procedureTypeName }}</span>
                        </div>

                        <div class="filing-inline-item">
                            <span class="filing-inline-label">Etapa actual</span>
                            <span>{{ $stageLabelMap[$currentStageKey] ?? ($stageState->stage_name ?? 'Cierre de registro') }}</span>
                        </div>

                        <div class="filing-inline-item">
                            <span class="filing-inline-label">Estado general</span>
                            <span>{{ $status }}</span>
                        </div>
                    </div>

                    <div class="filing-kpis">
                        <div class="filing-kpi {{ $status === 'closed' ? 'is-green' : 'is-blue' }}">
                            <div class="filing-kpi-top">
                                <div class="filing-kpi-label">Estado de trámite</div>
                                <span class="filing-kpi-icon"><i class="ti ti-clipboard-check"></i></span>
                            </div>
                            <div class="filing-kpi-value">{{ $status }}</div>
                        </div>

                        <div class="filing-kpi {{ ($stageState->status ?? null) === 'completed' ? 'is-green' : (($stageState->status ?? null) === 'rejected' ? 'is-red' : 'is-blue') }}">
                            <div class="filing-kpi-top">
                                <div class="filing-kpi-label">Estado de fase</div>
                                <span class="filing-kpi-icon"><i class="ti ti-flag-check"></i></span>
                            </div>
                            <div class="filing-kpi-value">{{ $stageState->status ?? '—' }}</div>
                        </div>

                        <div class="filing-kpi {{ $closureResult === 'positive' ? 'is-green' : ($closureResult === 'negative' ? 'is-red' : 'is-orange') }}">
                            <div class="filing-kpi-top">
                                <div class="filing-kpi-label">Resultado actual</div>
                                <span class="filing-kpi-icon"><i class="ti ti-scale"></i></span>
                            </div>
                            <div class="filing-kpi-value">
                                @if($closureResult === 'positive')
                                    Positivo
                                @elseif($closureResult === 'negative')
                                    Devuelto
                                @else
                                    Pendiente
                                @endif
                            </div>
                        </div>

                        <div class="filing-kpi {{ $annualReady ? 'is-green' : 'is-orange' }}">
                            <div class="filing-kpi-top">
                                <div class="filing-kpi-label">Ciclo anual</div>
                                <span class="filing-kpi-icon"><i class="ti ti-repeat"></i></span>
                            </div>
                            <div class="filing-kpi-value">{{ $annualReady ? 'Preparado' : 'No habilitado' }}</div>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="filing-actions">
                        <button type="button" class="btn btn-outline-secondary" data-drawer-toggle>
                            <i class="ti ti-layout-sidebar-right-expand me-1"></i>
                            Abrir timeline
                        </button>

                        @if($closureResult === 'positive')
                            <a href="{{ route('portal.procedures.record.show', ['procedure' => $procedure->id]) }}" class="btn btn-primary">
                                <i class="ti ti-file-text me-1"></i>
                                Abrir ficha completa
                            </a>
                        @endif

                        <div class="filing-soft-hint">
                            Usa el panel lateral para revisar el historial reciente del procedimiento antes de decidir el cierre final.
                        </div>
                    </div>

                    <div class="filing-meta-grid">
                        <div class="filing-meta">
                            <div class="filing-meta-icon"><i class="ti ti-clock-play"></i></div>
                            <div class="filing-meta-label">Inicio de fase</div>
                            <div class="filing-meta-value">
                                {{ !empty($stageState?->started_at) ? \Carbon\Carbon::parse($stageState->started_at)->format('d/m/Y H:i') : '—' }}
                            </div>
                        </div>

                        <div class="filing-meta">
                            <div class="filing-meta-icon"><i class="ti ti-calendar-due"></i></div>
                            <div class="filing-meta-label">Vencimiento</div>
                            <div class="filing-meta-value">
                                {{ !empty($stageState?->due_at) ? \Carbon\Carbon::parse($stageState->due_at)->format('d/m/Y H:i') : '—' }}
                            </div>
                        </div>

                        <div class="filing-meta">
                            <div class="filing-meta-icon"><i class="ti ti-rosette-discount-check"></i></div>
                            <div class="filing-meta-label">Cerrado por</div>
                            <div class="filing-meta-value">
                                {{ $closure['closed_by_name'] ?? '—' }}
                            </div>
                        </div>

                        <div class="filing-meta">
                            <div class="filing-meta-icon"><i class="ti ti-calendar-check"></i></div>
                            <div class="filing-meta-label">Fecha de cierre</div>
                            <div class="filing-meta-value">
                                {{ !empty($closureClosedAt) ? \Carbon\Carbon::parse($closureClosedAt)->format('d/m/Y H:i') : '—' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card filing-stage-rail">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-3">
                <div>
                    <h3 class="filing-section-title">
                        <i class="ti ti-route-2"></i>
                        Ruta del trámite
                    </h3>
                    <div class="filing-section-subtitle">Etapas ordenadas del expediente operativo.</div>
                </div>

                <button type="button" class="btn btn-outline-secondary btn-sm" data-drawer-toggle>
                    <i class="ti ti-layout-sidebar-right-expand me-1"></i>
                    Abrir timeline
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
                            <div class="workflow-pill-name">{{ $stageLabelMap[$stage->stage_key] ?? $stage->name }}</div>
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

    <div class="filing-content">
        @if($canDecide)
            <div class="row g-3">
                <div class="col-12 col-xl-6">
                    <div class="card filing-block">
                        <div class="card-header">
                            <div>
                                <h3 class="filing-section-title">
                                    <i class="ti ti-circle-check"></i>
                                    Cerrar en positivo
                                </h3>
                                <div class="filing-section-subtitle">
                                    Cierra el trámite, habilita ficha completa y lo deja listo para ciclo anual.
                                </div>
                            </div>
                        </div>

                        <div class="card-body">
                            <form method="POST"
                                  action="{{ route('portal.procedures.registry-closure.positive', ['procedure' => $procedure->id]) }}"
                                  data-registry-positive-form>
                                @csrf

                                <div class="mb-3">
                                    <label class="form-label">Comentarios finales</label>
                                    <textarea name="notes"
                                              rows="6"
                                              class="form-control"
                                              placeholder="Comentarios finales del cierre positivo, observaciones o referencia interna.">{{ old('notes') }}</textarea>
                                </div>

                                <button type="submit" class="btn btn-success w-100">
                                    <i class="ti ti-circle-check me-1"></i>
                                    Cerrar trámite en positivo
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-xl-6">
                    <div class="card filing-block border-danger">
                        <div class="card-header">
                            <div>
                                <h3 class="filing-section-title text-danger">
                                    <i class="ti ti-arrow-back-up"></i>
                                    Regresar a evidencias de obra
                                </h3>
                                <div class="filing-section-subtitle">
                                    Devuelve el trámite a corrección indicando el motivo del retorno.
                                </div>
                            </div>
                        </div>

                        <div class="card-body">
                            <form method="POST"
                                  action="{{ route('portal.procedures.registry-closure.negative', ['procedure' => $procedure->id]) }}"
                                  data-registry-negative-form>
                                @csrf

                                <div class="mb-3">
                                    <label class="form-label">Motivo del retorno</label>
                                    <textarea name="notes"
                                              rows="6"
                                              class="form-control"
                                              placeholder="Indica claramente qué debe corregirse en evidencias de obra." required>{{ old('notes') }}</textarea>
                                </div>

                                <button type="submit" class="btn btn-danger w-100">
                                    <i class="ti ti-arrow-back-up me-1"></i>
                                    Regresar a evidencias de obra
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if($comments->count())
            <div class="card filing-block">
                <div class="card-header">
                    <div>
                        <h3 class="filing-section-title">
                            <i class="ti ti-message-2"></i>
                            Comentarios de cierre
                        </h3>
                        <div class="filing-section-subtitle">Notas registradas durante la decisión final.</div>
                    </div>
                </div>

                <div class="card-body">
                    <div class="list-group list-group-flush">
                        @foreach($comments as $comment)
                            <div class="list-group-item px-0">
                                <div class="text-secondary small mb-1">
                                    {{ $comment->comment_type ?? 'nota' }}
                                    ·
                                    {{ !empty($comment->created_at) ? \Carbon\Carbon::parse($comment->created_at)->format('d/m/Y H:i') : '—' }}
                                </div>
                                <div>{{ $comment->body }}</div>
                            </div>
                        @endforeach
                    </div>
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
        </div>
    </div>

    <div class="portal-drawer-body">
        <div class="portal-tab-panel is-active" data-drawer-panel="timeline">
            <div class="workspace-drawer-section">
                @include('portal.components.procedure-timeline-compact', ['timeline' => $timeline])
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

    const centerCurrentStage = () => {
        if (!rail || !current) return;

        const targetLeft = current.offsetLeft - (rail.clientWidth / 2) + (current.clientWidth / 2);
        rail.scrollTo({
            left: Math.max(0, targetLeft),
            behavior: 'smooth'
        });
    };

    if (rail && current) {
        requestAnimationFrame(centerCurrentStage);
        window.addEventListener('resize', centerCurrentStage, { passive: true });
    }

    const bindConfirm = (selector, options) => {
        const form = document.querySelector(selector);
        if (!form) return;

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            const submitNow = () => HTMLFormElement.prototype.submit.call(form);

            if (window.Swal && typeof window.Swal.fire === 'function') {
                window.Swal.fire({
                    title: options.title,
                    text: options.text,
                    icon: options.icon || 'question',
                    showCancelButton: true,
                    confirmButtonText: options.confirmButtonText || 'Confirmar',
                    cancelButtonText: options.cancelButtonText || 'Cancelar',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        submitNow();
                    }
                });

                return;
            }

            submitNow();
        });
    };

    bindConfirm('[data-registry-positive-form]', {
        title: '¿Cerrar trámite en positivo?',
        text: 'El trámite quedará cerrado, listo para ficha completa y ciclo anual.',
        confirmButtonText: 'Sí, cerrar en positivo',
        cancelButtonText: 'Cancelar',
        icon: 'question'
    });

    bindConfirm('[data-registry-negative-form]', {
        title: '¿Regresar a evidencias?',
        text: 'El trámite volverá a evidencias de obra y se registrará el motivo del retorno.',
        confirmButtonText: 'Sí, regresar',
        cancelButtonText: 'Cancelar',
        icon: 'warning'
    });
});
</script>
@endpush