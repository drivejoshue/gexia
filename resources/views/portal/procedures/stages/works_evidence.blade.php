@extends('layouts.portal')

@section('title', 'Evidencias de obra')
@section('header_subtitle', 'Mesa de trabajo de la fase works_evidence')

@section('workspace_header_actions')
    <a href="{{ route('portal.works-evidence.index') }}" class="btn btn-outline-secondary">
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

    .filing-doc-card{
        border:1px solid rgba(15,23,42,.08);
        border-radius:18px;
        background:#fff;
        overflow:hidden;
        transition:box-shadow .18s ease, transform .18s ease, border-color .18s ease;
        height:100%;
    }

    .filing-doc-card:hover{
        box-shadow:0 14px 28px rgba(15,23,42,.06);
        transform:translateY(-1px);
    }

    .filing-doc-head{
        padding:.95rem 1rem .9rem;
        border-bottom:1px solid rgba(15,23,42,.06);
        background:linear-gradient(180deg, rgba(15,23,42,.02), rgba(15,23,42,0));
    }

    .filing-doc-body{
        padding:1rem;
    }

    .filing-doc-title{
        font-size:.97rem;
        font-weight:500;
        line-height:1.25;
        color:var(--tblr-body-color);
    }

    .filing-doc-sub{
        margin-top:.2rem;
        color:var(--tblr-secondary);
        font-size:.8rem;
        line-height:1.45;
    }

    .filing-file-name{
        font-size:.94rem;
        font-weight:500;
        line-height:1.3;
        color:var(--tblr-body-color);
    }

    .filing-file-meta{
        color:var(--tblr-secondary);
        font-size:.82rem;
        line-height:1.45;
        margin-top:.2rem;
    }

    .filing-empty-note{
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
    $stageState = $snapshot['stage_state'] ?? null;
    $deadlines = $snapshot['deadlines'] ?? [];
    $documents = $snapshot['documents'] ?? [];
    $progress = $snapshot['progress'] ?? [];
    $readiness = $snapshot['readiness'] ?? [];
    $comments = $snapshot['comments'] ?? [];

    $procedureId = $procedure->id ?? null;
    $folio = $procedure->folio ?? '—';
    $status = $procedure->status ?? '—';
    $currentStageKey = $procedure->current_stage_key ?? null;
    $projectName = $procedure->project_name ?? '—';
    $projectCode = $procedure->project_code ?? '—';
    $procedureTypeName = $procedure->procedure_type_name ?? '—';

    $canComplete = !empty($readiness['complete']);
    $canEdit = !empty($readiness['editable']);
    $allRequiredUploaded = !empty($readiness['all_required_uploaded']);
    $isCurrentStage = $currentStageKey === 'works_evidence';

    $dueAt = $deadlines['works_due_at'] ?? $deadlines['due_at'] ?? ($stageState->due_at ?? null);
    $timerData = $timer ?? ($deadlines['timer'] ?? null);

    $remainingCalendarDays = null;
    if (!empty($dueAt)) {
        $remainingCalendarDays = now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($dueAt)->startOfDay(), false);
    }

    $uploadedDocs = collect($documents)->filter(fn ($doc) => !empty($doc['uploaded']))->count();
    $totalDocs = collect($documents)->count();

    $requiredDone = (int) ($progress['required_done'] ?? 0);
    $requiredTotal = (int) ($progress['required_total'] ?? 0);

    $stageLabel = $isCurrentStage ? 'En evidencias de obra' : 'Fase registrada';
    $stageClass = $isCurrentStage ? 'bg-blue-lt text-blue' : 'bg-secondary-lt text-secondary';
    $stageIcon = $isCurrentStage ? 'ti-camera' : 'ti-history';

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
        'conditional_compliance' => 'Cumplimiento de condicionales',
        'registry_closure' => 'Cierre de registro',
    ];

    $docStatusLabel = $uploadedDocs > 0 ? 'Con evidencia' : 'Pendiente';
    $docStatusClass = $uploadedDocs > 0 ? 'bg-green-lt text-green' : 'bg-warning-lt text-warning';
    $docStatusIcon = $uploadedDocs > 0 ? 'ti-photo-check' : 'ti-clock-hour-4';

    $kpiDocsClass = $uploadedDocs >= max(1, $totalDocs) ? 'is-green' : 'is-blue';
    $kpiDueClass = $remainingCalendarDays !== null && $remainingCalendarDays < 0
        ? 'is-red'
        : (($remainingCalendarDays !== null && $remainingCalendarDays <= 3) ? 'is-orange' : 'is-blue');
@endphp

<div class="filing-show-shell">
    <div class="filing-show-head">
        <div>
            <div class="page-pretitle">Operación interna</div>
            <h2 class="filing-show-title">Ficha de evidencias de obra</h2>
            <div class="filing-show-sub">
                Opera evidencias, archivos de etapa y cierre desde una sola pantalla. El timeline y el visor viven en el panel lateral.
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

                        <span class="badge {{ $docStatusClass }} filing-status-badge">
                            <i class="ti {{ $docStatusIcon }}"></i>
                            {{ $docStatusLabel }}
                        </span>

                        @if($timerData)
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
                            <span>{{ $stageLabelMap[$currentStageKey] ?? ($stageState->stage_name ?? 'Evidencias de obra') }}</span>
                        </div>

                        <div class="filing-inline-item">
                            <span class="filing-inline-label">Estado general</span>
                            <span>{{ $status }}</span>
                        </div>
                    </div>

                    <div class="filing-kpis">
                        <div class="filing-kpi {{ $kpiDocsClass }}">
                            <div class="filing-kpi-top">
                                <div class="filing-kpi-label">Archivos visibles</div>
                                <span class="filing-kpi-icon"><i class="ti ti-files"></i></span>
                            </div>
                            <div class="filing-kpi-value">{{ $uploadedDocs }}/{{ $totalDocs }}</div>
                        </div>

                        <div class="filing-kpi {{ $requiredDone >= max(1, $requiredTotal) ? 'is-green' : 'is-orange' }}">
                            <div class="filing-kpi-top">
                                <div class="filing-kpi-label">Requeridos</div>
                                <span class="filing-kpi-icon"><i class="ti ti-list-check"></i></span>
                            </div>
                            <div class="filing-kpi-value">{{ $requiredDone }}/{{ $requiredTotal }}</div>
                        </div>

                        <div class="filing-kpi {{ $canComplete ? 'is-green' : 'is-orange' }}">
                            <div class="filing-kpi-top">
                                <div class="filing-kpi-label">Cumplimiento</div>
                                <span class="filing-kpi-icon"><i class="ti ti-circle-check"></i></span>
                            </div>
                            <div class="filing-kpi-value">{{ $canComplete ? 'Completo' : 'Pendiente' }}</div>
                        </div>

                        <div class="filing-kpi {{ $kpiDueClass }}">
                            <div class="filing-kpi-top">
                                <div class="filing-kpi-label">Plazo</div>
                                <span class="filing-kpi-icon"><i class="ti ti-hourglass-high"></i></span>
                            </div>
                            <div class="filing-kpi-value">{{ $timerData['text'] ?? 'Sin plazo configurado' }}</div>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="filing-actions">
                        <button type="button" class="btn btn-outline-secondary" data-drawer-toggle>
                            <i class="ti ti-layout-sidebar-right-expand me-1"></i>
                            Abrir timeline / visor
                        </button>

                        <div class="filing-soft-hint">
                            Usa el panel lateral para revisar la cronología del trámite y abrir documentos sin salir de esta vista.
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
                                {{ !empty($dueAt) ? \Carbon\Carbon::parse($dueAt)->format('d/m/Y H:i') : '—' }}
                            </div>
                        </div>

                        <div class="filing-meta">
                            <div class="filing-meta-icon"><i class="ti ti-hourglass-high"></i></div>
                            <div class="filing-meta-label">Plazo</div>
                            <div class="filing-meta-value">
                                {{ $timerData['text'] ?? 'Sin plazo configurado' }}
                                @if(!empty($dueAt))
                                    <div class="text-secondary small mt-1">
                                        Fecha límite: {{ \Carbon\Carbon::parse($dueAt)->translatedFormat('d M Y · H:i') }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="filing-meta">
                            <div class="filing-meta-icon"><i class="ti ti-camera-check"></i></div>
                            <div class="filing-meta-label">Cumplimiento</div>
                            <div class="filing-meta-value">{{ $canComplete ? 'Listo para cierre' : 'Faltan evidencias requeridas' }}</div>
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


@if(!empty($publicLink))
    <div class="card filing-block mb-3">
        <div class="card-header">
            <div>
                <h3 class="filing-section-title">
                    <i class="ti ti-link"></i>
                    Link público para carga de evidencias
                </h3>
                <div class="filing-section-subtitle">
                    Comparte este enlace con el responsable de obra. Las cargas quedarán ligadas a esta etapa.
                </div>
            </div>
        </div>

        <div class="card-body">
            <div class="input-group mb-2">
                <input type="text"
                       class="form-control"
                       id="publicUploadLinkInput"
                       value="{{ $publicLink['public_url'] }}"
                       readonly>

                <button type="button"
                        class="btn btn-outline-primary"
                        data-copy-public-link>
                    <i class="ti ti-copy me-1"></i>
                    Copiar
                </button>

                <a href="{{ $publicLink['public_url'] }}"
                   target="_blank"
                   class="btn btn-primary">
                    <i class="ti ti-external-link me-1"></i>
                    Abrir
                </a>
            </div>

            @if(!empty($publicLink['expires_at']))
                <div class="form-hint">
                    Vigencia: {{ \Carbon\Carbon::parse($publicLink['expires_at'])->format('d/m/Y H:i') }}
                </div>
            @endif
        </div>
    </div>
@endif




    <div class="filing-content">
        <div class="card filing-block">
            <div class="card-header">
                <div>
                    <h3 class="filing-section-title">
                        <i class="ti ti-photo"></i>
                        Evidencias de la etapa
                    </h3>
                    <div class="filing-section-subtitle">
                        Sube, reemplaza y revisa las evidencias desde esta misma ficha.
                    </div>
                </div>
            </div>

            <div class="card-body">
                <div class="row g-3">
                    @forelse($documents as $doc)
                        <div class="col-12 col-xl-6">
                            <div class="filing-doc-card">
                                <div class="filing-doc-head">
                                    <div class="filing-doc-title">{{ $doc['name'] }}</div>
                                    <div class="filing-doc-sub">
                                        {{ $doc['document_key'] ?? $doc['key'] ?? 'Documento' }}
                                        @if(!empty($doc['is_required']))
                                            · Requerido
                                        @endif
                                        @if(!empty($doc['visibility']))
                                            · {{ $doc['visibility'] }}
                                        @endif
                                    </div>
                                </div>

                                <div class="filing-doc-body">
                                    @if(!empty($doc['description']))
                                        <div class="filing-file-meta mb-3">{{ $doc['description'] }}</div>
                                    @endif

                                    @if(!empty($doc['attachment']))
                                        <div class="filing-file-name">{{ $doc['attachment']->file_name }}</div>
                                        <div class="filing-file-meta">
                                            {{ !empty($doc['uploaded_at']) ? \Carbon\Carbon::parse($doc['uploaded_at'])->format('d/m/Y H:i') : '—' }}
                                        </div>
                                        <div class="filing-file-meta">
                                            MIME: {{ $doc['attachment']->mime_type ?: '—' }}
                                        </div>

                                       <div class="mt-3 d-flex gap-2 flex-wrap">
    @if(!empty($doc['view_url']))
        <button type="button"
                class="btn btn-sm btn-outline-primary"
                data-open-doc
                data-doc-url="{{ $doc['view_url'] }}"
                data-doc-title="{{ $doc['attachment']->file_name }}">
            <i class="ti ti-eye me-1"></i>
            Ver archivo
        </button>
    @endif

    @if(!empty($doc['download_url']))
        <a href="{{ $doc['download_url'] }}"
           class="btn btn-sm btn-primary">
            <i class="ti ti-download me-1"></i>
            Descargar
        </a>
    @elseif(!empty($doc['view_url']))
        <a href="{{ $doc['view_url'] }}"
           target="_blank"
           class="btn btn-sm btn-outline-secondary">
            <i class="ti ti-external-link me-1"></i>
            Nueva pestaña
        </a>
    @endif
</div>
                                    @else
                                        <div class="filing-empty-note mb-3">Sin archivo cargado.</div>
                                    @endif

                                    @if($canEdit && !empty($doc['upload_url']))
                                        <form method="POST"
                                              action="{{ $doc['upload_url'] }}"
                                              enctype="multipart/form-data"
                                              class="mt-3"
                                              data-evidence-upload-form>
                                            @csrf

                                            <div class="mb-2">
                                                <input type="file"
                                                       name="file"
                                                       accept="{{ $doc['accept'] ?? 'image/*,.pdf,application/pdf' }}"
                                                       class="form-control"
                                                       required>
                                                <div class="form-hint">
                                                    Permitidos: {{ $doc['allowed_mime'] ?: 'imagen o PDF' }}
                                                </div>
                                            </div>

                                            <button type="submit" class="btn btn-primary w-100">
                                                <i class="ti ti-upload me-1"></i>
                                                {{ !empty($doc['attachment']) ? 'Reemplazar archivo' : 'Subir archivo' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="text-secondary">No hay documentos configurados para esta etapa.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="card filing-block">
            <div class="card-header">
                <div>
                    <h3 class="filing-section-title">
                        <i class="ti ti-checklist"></i>
                        Cierre de fase
                    </h3>
                    <div class="filing-section-subtitle">
                        Registra observaciones internas y concluye las evidencias cuando toda la evidencia requerida esté completa.
                    </div>
                </div>
            </div>

            <div class="card-body">
                <form method="POST"
                      action="{{ route('portal.procedures.works-evidence.complete', ['procedure' => $procedureId]) }}"
                      data-works-complete-form>
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Notas / observaciones</label>
                        <textarea name="notes"
                                  rows="5"
                                  class="form-control"
                                  placeholder="Notas generales de evidencias de obra, validaciones o referencias internas.">{{ old('notes') }}</textarea>
                    </div>

                    <div class="d-flex justify-content-end">
                        @if($canComplete && $allRequiredUploaded)
                            <button type="submit" class="btn btn-success">
                                <i class="ti ti-circle-check me-1"></i>
                                Concluir evidencias y pasar a cumplimiento
                            </button>
                        @else
                            <button type="button" class="btn btn-secondary" disabled>
                                <i class="ti ti-lock me-1"></i>
                                Faltan evidencias requeridas
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        @if(!empty($comments) && count($comments))
            <div class="card filing-block">
                <div class="card-header">
                    <div>
                        <h3 class="filing-section-title">
                            <i class="ti ti-message-2"></i>
                            Notas registradas
                        </h3>
                        <div class="filing-section-subtitle">Historial breve de comentarios de esta fase.</div>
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

    const viewerTitle = document.querySelector('[data-workspace-viewer-title]');
    const viewerEmpty = document.querySelector('[data-workspace-viewer-empty]');
    const viewerWrap = document.querySelector('[data-workspace-viewer-wrap]');
    const viewerFrame = document.querySelector('[data-workspace-viewer]');

    const openViewer = (url, title) => {
        if (!viewerFrame) {
            window.open(url, '_blank');
            return;
        }

        if (viewerTitle) {
            viewerTitle.textContent = title || 'Documento';
        }

        viewerFrame.src = url;

        if (viewerEmpty) {
            viewerEmpty.classList.add('d-none');
        }

        if (viewerWrap) {
            viewerWrap.classList.remove('d-none');
        }

        if (window.PortalWorkspace && typeof window.PortalWorkspace.openDrawer === 'function') {
            window.PortalWorkspace.openDrawer();
        }

        if (window.PortalWorkspace && typeof window.PortalWorkspace.setDrawerTab === 'function') {
            window.PortalWorkspace.setDrawerTab('viewer');
        } else {
            document.querySelectorAll('[data-drawer-tab]').forEach((btn) => btn.classList.remove('active'));
            document.querySelector('[data-drawer-tab="viewer"]')?.classList.add('active');

            document.querySelectorAll('[data-drawer-panel]').forEach((panel) => {
                panel.classList.remove('is-active');
            });
            document.querySelector('[data-drawer-panel="viewer"]')?.classList.add('is-active');
        }
    };

    document.querySelectorAll('[data-open-doc]').forEach((button) => {
        button.addEventListener('click', function () {
            const url = this.dataset.docUrl;
            const title = this.dataset.docTitle || 'Documento';

            if (url) {
                openViewer(url, title);
            }
        });
    });

    document.querySelectorAll('[data-evidence-upload-form]').forEach((form) => {
        form.addEventListener('submit', function (event) {
            event.preventDefault();

            const submitNow = () => HTMLFormElement.prototype.submit.call(form);

            if (window.Swal && typeof window.Swal.fire === 'function') {
                window.Swal.fire({
                    title: '¿Subir archivo?',
                    text: 'El archivo seleccionado se cargará o reemplazará en esta evidencia.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, subir archivo',
                    cancelButtonText: 'Cancelar',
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
    });

    const completeForm = document.querySelector('[data-works-complete-form]');
    if (completeForm) {
        completeForm.addEventListener('submit', function (event) {
            event.preventDefault();

            const submitNow = () => HTMLFormElement.prototype.submit.call(completeForm);

            if (window.Swal && typeof window.Swal.fire === 'function') {
                window.Swal.fire({
                    title: '¿Concluir evidencias?',
                    text: 'Se cerrará esta fase y el trámite avanzará a la siguiente etapa configurada.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, concluir fase',
                    cancelButtonText: 'Cancelar',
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
    }
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.querySelector('[data-copy-public-link]');
    const input = document.getElementById('publicUploadLinkInput');

    if (!btn || !input) return;

    btn.addEventListener('click', async function () {
        try {
            await navigator.clipboard.writeText(input.value);

            if (window.Swal) {
                Swal.fire({
                    icon: 'success',
                    title: 'Link copiado',
                    text: 'El enlace público se copió al portapapeles.',
                    timer: 1600,
                    showConfirmButton: false
                });
            }
        } catch (e) {
            input.select();
            document.execCommand('copy');
        }
    });
});
</script>
@endpush