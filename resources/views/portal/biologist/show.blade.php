@extends('layouts.portal')

@section('title', 'Dictamen '.$procedure->folio)
@section('header_subtitle', 'Mesa de trabajo biológica del expediente')

@section('workspace_header_actions')
    <a href="{{ route('portal.biologist.index') }}" class="btn btn-outline-secondary">
        <i class="ti ti-arrow-left me-1"></i>
        Volver a revisión biológica
    </a>
@endsection

@push('styles')
<style>
    .bio-shell{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .bio-page-head{
        display:flex;
        flex-wrap:wrap;
        align-items:flex-start;
        justify-content:space-between;
        gap:1rem;
    }

    .bio-page-title{
        margin:0;
        font-size:1.28rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.1;
    }

    .bio-page-sub{
        margin-top:.3rem;
        color:var(--tblr-secondary);
        max-width:920px;
        line-height:1.55;
        font-size:.92rem;
    }

    .bio-alerts{
        display:flex;
        flex-direction:column;
        gap:.75rem;
    }

    .bio-alert-title{
        margin-bottom:.2rem;
        font-size:.9rem;
        font-weight:500;
    }

    .bio-summary-card,
    .bio-stage-rail,
    .bio-block{
        border-radius:20px;
        border:1px solid rgba(15,23,42,.08);
        background:#fff;
        box-shadow:0 10px 24px rgba(15,23,42,.04);
        overflow:hidden;
    }

    .bio-summary-card .card-body,
    .bio-stage-rail .card-body,
    .bio-block .card-body{
        padding:1rem 1.05rem;
    }

    .bio-block .card-header{
        padding:1rem 1.05rem .9rem;
        background:linear-gradient(180deg, rgba(15,23,42,.02), rgba(15,23,42,0));
        border-bottom:1px solid rgba(15,23,42,.06);
    }

    .bio-section-title{
        margin:0;
        font-size:.98rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.2;
    }

    .bio-section-subtitle{
        margin-top:.2rem;
        color:var(--tblr-secondary);
        font-size:.86rem;
        line-height:1.45;
    }

    .bio-summary-grid{
        display:grid;
        gap:1rem;
        grid-template-columns:minmax(0,1.2fr) minmax(320px,.8fr);
    }

    .bio-procedure-row{
        display:flex;
        flex-wrap:wrap;
        gap:.55rem;
        align-items:center;
        margin-bottom:.35rem;
    }

    .bio-procedure-title{
        margin:0;
        font-size:1.1rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.15;
    }

    .bio-procedure-sub{
        margin-top:.35rem;
        color:var(--tblr-secondary);
        line-height:1.5;
        font-size:.9rem;
    }

    .bio-inline-meta{
        display:grid;
        gap:.4rem;
        margin-top:.65rem;
    }

    .bio-inline-item{
        display:flex;
        flex-wrap:wrap;
        gap:.35rem;
        color:var(--tblr-secondary);
        font-size:.9rem;
        line-height:1.45;
    }

    .bio-inline-label{
        color:var(--tblr-body-color);
        font-weight:500;
    }

    .bio-kpis{
        display:grid;
        gap:.75rem;
        grid-template-columns:repeat(4,minmax(0,1fr));
        margin-top:1rem;
    }

    .bio-kpi{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        background:#fbfcfe;
        padding:.88rem .95rem;
    }

    .bio-kpi-label{
        font-size:.73rem;
        color:var(--tblr-secondary);
        margin-bottom:.18rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        line-height:1.2;
    }

    .bio-kpi-value{
        font-size:1.02rem;
        font-weight:500;
        line-height:1.1;
    }

    .bio-actions{
        display:grid;
        gap:.6rem;
    }

    .bio-actions form,
    .bio-actions .btn{
        width:100%;
    }

    .bio-soft-hint{
        font-size:.82rem;
        color:var(--tblr-secondary);
        line-height:1.45;
        padding:.15rem .05rem 0;
    }

    .bio-meta-grid{
        display:grid;
        grid-template-columns:repeat(2,minmax(0,1fr));
        gap:.75rem;
        margin-top:.95rem;
    }

    .bio-meta{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        padding:.85rem .9rem;
        background:#fbfcfe;
    }

    .bio-meta-label{
        font-size:.72rem;
        color:var(--tblr-secondary);
        margin-bottom:.18rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        line-height:1.2;
    }

    .bio-meta-value{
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
    }

    .workflow-pill{
        min-width:214px;
        border:1px solid rgba(15,23,42,.08);
        border-radius:18px;
        padding:.9rem .95rem;
        background:#fff;
        flex:0 0 auto;
        box-shadow:0 6px 14px rgba(15,23,42,.03);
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

    .bio-content{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .bio-soft-box{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        padding:.95rem;
        background:#fbfcfe;
        height:100%;
    }

    .bio-soft-box-title{
        font-size:.9rem;
        font-weight:500;
        margin-bottom:.25rem;
        color:var(--tblr-body-color);
    }

    .bio-file-name{
        font-size:.94rem;
        font-weight:500;
        line-height:1.3;
        color:var(--tblr-body-color);
    }

    .bio-file-meta{
        color:var(--tblr-secondary);
        font-size:.82rem;
        line-height:1.45;
        margin-top:.2rem;
    }

    .bio-empty-note{
        color:var(--tblr-secondary);
        font-size:.88rem;
        line-height:1.45;
    }

    .bio-observation{
        margin-top:.55rem;
        border:1px solid rgba(245, 158, 11, .18);
        background:rgba(245, 158, 11, .06);
        border-radius:14px;
        padding:.75rem .85rem;
    }

    .bio-observation-label{
        font-size:.73rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        color:#b45309;
        margin-bottom:.18rem;
    }

    .bio-observation-text{
        color:#92400e;
        font-size:.86rem;
        line-height:1.45;
    }

    .bio-payment-card,
    .bio-doc-card{
        border:1px solid rgba(15,23,42,.08);
        border-radius:18px;
        background:#fff;
        overflow:hidden;
    }

    .bio-payment-head,
    .bio-doc-head{
        padding:.95rem 1rem .9rem;
        border-bottom:1px solid rgba(15,23,42,.06);
        background:linear-gradient(180deg, rgba(15,23,42,.02), rgba(15,23,42,0));
    }

    .bio-payment-body,
    .bio-doc-body{
        padding:1rem;
    }

    .bio-payment-title,
    .bio-doc-title{
        font-size:.97rem;
        font-weight:500;
        line-height:1.25;
        color:var(--tblr-body-color);
    }

    .bio-payment-sub,
    .bio-doc-sub{
        margin-top:.2rem;
        color:var(--tblr-secondary);
        font-size:.8rem;
    }

    .bio-payment-table th{
        font-size:.73rem;
        font-weight:500;
        letter-spacing:.04em;
        color:var(--tblr-secondary);
        text-transform:uppercase;
        white-space:nowrap;
    }

    .bio-payment-table td{
        vertical-align:middle;
    }

    .bio-mini-title{
        font-size:.9rem;
        font-weight:500;
        margin-bottom:.25rem;
        line-height:1.25;
    }

    .bio-mini-sub{
        color:var(--tblr-secondary);
        font-size:.82rem;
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
        .bio-summary-grid{
            grid-template-columns:1fr;
        }
    }

    @media (max-width: 991.98px){
        .bio-kpis{
            grid-template-columns:repeat(2,minmax(0,1fr));
        }

        .bio-meta-grid{
            grid-template-columns:1fr;
        }
    }

    @media (max-width: 767.98px){
        .bio-kpis{
            grid-template-columns:1fr 1fr;
        }
    }

    @media (max-width: 575.98px){
        .bio-kpis{
            grid-template-columns:1fr;
        }
    }
</style>
<style>
    .bio-status-badge{
        display:inline-flex;
        align-items:center;
        gap:.38rem;
        font-weight:600;
    }

    .bio-summary-card{
        background:
            radial-gradient(circle at top right, rgba(32,107,196,.10), transparent 26%),
            linear-gradient(180deg, #ffffff 0%, #fbfcfe 100%);
    }

    .bio-hero-line{
        display:flex;
        flex-wrap:wrap;
        gap:.55rem;
        align-items:center;
        margin-bottom:.55rem;
    }

    .bio-procedure-title{
        font-size:1.2rem;
        font-weight:600;
    }

    .bio-kpi{
        position:relative;
        overflow:hidden;
    }

    .bio-kpi::before{
        content:"";
        position:absolute;
        inset:0 auto 0 0;
        width:4px;
        background:rgba(32,107,196,.35);
    }

    .bio-kpi.is-green::before{ background:rgba(46,184,92,.45); }
    .bio-kpi.is-orange::before{ background:rgba(255,146,43,.48); }
    .bio-kpi.is-red::before{ background:rgba(214,57,57,.42); }
    .bio-kpi.is-blue::before{ background:rgba(32,107,196,.45); }

    .bio-kpi-top{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:.5rem;
        margin-bottom:.35rem;
    }

    .bio-kpi-icon{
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

    .bio-meta{
        position:relative;
    }

    .bio-meta-icon{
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

    .workflow-pill{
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

    .workflow-pill.is-current::after{
        background:#206bc4;
    }

    .workflow-pill.is-completed::after{
        background:#2fb85c;
    }

    .bio-payment-card,
    .bio-doc-card,
    .bio-soft-box{
        transition:box-shadow .18s ease, transform .18s ease, border-color .18s ease;
    }

    .bio-payment-card:hover,
    .bio-doc-card:hover,
    .bio-soft-box:hover{
        box-shadow:0 14px 28px rgba(15,23,42,.06);
        transform:translateY(-1px);
    }

    .bio-section-title,
    .bio-soft-box-title,
    .bio-mini-title{
        display:flex;
        align-items:center;
        gap:.4rem;
    }

    .bio-block .btn{
        font-weight:600;
    }
</style>

<style>
    .bio-status-badge{
        display:inline-flex;
        align-items:center;
        gap:.38rem;
        font-weight:600;
    }

    .bio-soft-box .btn-sm i,
    .bio-doc-head i,
    .bio-soft-box-title i,
    .bio-section-title i{
        font-size:1rem;
    }
</style>

@endpush

@section('content')
@php
    $procedureStatusMap = [
        'returned'  => ['Devuelto', 'bg-warning-lt text-warning', 'ti-corner-down-left'],
        'submitted' => ['En revisión biológica', 'bg-blue-lt text-blue', 'ti-microscope'],
        'in_review' => ['En trámite', 'bg-azure-lt text-azure', 'ti-progress-check'],
        'approved'  => ['Aprobado', 'bg-green-lt text-green', 'ti-circle-check'],
        'rejected'  => ['Rechazado', 'bg-red-lt text-red', 'ti-alert-octagon'],
        'closed'    => ['Cerrado', 'bg-secondary-lt text-secondary', 'ti-lock'],
    ];

    [$procedureStatusLabel, $procedureStatusClass, $procedureStatusIcon] =
        $procedureStatusMap[$procedure->status] ?? [$procedure->status, 'bg-secondary-lt text-secondary', 'ti-history'];

    $paymentsCount = count($payments);
    $supportDocsCount = collect($supportDocuments)->count();
    $dictamenLoaded = !empty($dictamen);

    $biologistStateLabel = 'Pendiente';
    $biologistStateClass = 'bg-secondary-lt text-secondary';
    $biologistStateIcon = 'ti-clock-hour-4';

    if ($procedure->current_stage_key === 'biologist_review') {
        $biologistStateLabel = 'En revisión biológica';
        $biologistStateClass = 'bg-blue-lt text-blue';
        $biologistStateIcon = 'ti-microscope';
    } elseif ($procedure->biologist_decision === 'approved') {
        $biologistStateLabel = 'Dictamen aprobado';
        $biologistStateClass = 'bg-green-lt text-green';
        $biologistStateIcon = 'ti-rosette-discount-check';
    } elseif ($procedure->biologist_decision === 'rejected') {
        $biologistStateLabel = 'Dictamen rechazado';
        $biologistStateClass = 'bg-red-lt text-red';
        $biologistStateIcon = 'ti-alert-octagon';
    }
@endphp

<div class="bio-shell">
    <div class="bio-page-head">
        <div>
            <div class="page-pretitle">Operación interna</div>
            <h2 class="bio-page-title">Ficha de revisión biológica</h2>
            <div class="bio-page-sub">
                Opera pagos, documentos complementarios y dictamen desde una sola pantalla. El timeline y el visor viven en el panel lateral.
            </div>
        </div>
    </div>

    <div class="bio-alerts">
        @if(session('ok'))
            <div class="alert alert-success mb-0">{{ session('ok') }}</div>
        @endif

        @if(session('warning'))
            <div class="alert alert-warning mb-0">{{ session('warning') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger mb-0">
                <div class="bio-alert-title">Corrige lo siguiente:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

   <div class="card bio-summary-card">
    <div class="card-body">
        <div class="bio-summary-grid">
            <div>
                <div class="bio-hero-line">
                    <span class="badge {{ $procedureStatusClass }} bio-status-badge">
                        <i class="ti {{ $procedureStatusIcon }}"></i>
                        {{ $procedureStatusLabel }}
                    </span>

                    <span class="badge {{ $biologistStateClass }} bio-status-badge">
                        <i class="ti {{ $biologistStateIcon }}"></i>
                        {{ $biologistStateLabel }}
                    </span>

                    @if($currentStage)
                        <span class="badge bg-azure-lt text-azure bio-status-badge">
                            <i class="ti ti-git-branch"></i>
                            {{ $currentStage->name }}
                        </span>
                    @endif

                    @if($timer)
                        <span class="badge {{ $timer['class'] }} bio-status-badge">
                            <i class="ti ti-hourglass"></i>
                            {{ $timer['label'] }}
                        </span>
                    @endif
                </div>

                <h3 class="bio-procedure-title">{{ $procedure->procedure_type_name }}</h3>

                <div class="bio-inline-meta">
                    <div class="bio-inline-item">
                        <span class="bio-inline-label">Proyecto</span>
                        <span>{{ $procedure->project_name }}</span>
                    </div>

                    <div class="bio-inline-item">
                        <span class="bio-inline-label">Folio de sistema</span>
                        <span>{{ $procedure->folio }}</span>
                    </div>

                    <div class="bio-inline-item">
                        <span class="bio-inline-label">Solicitante</span>
                        <span>{{ $procedure->applicant_name ?? '—' }}</span>
                    </div>

                    <div class="bio-inline-item">
                        <span class="bio-inline-label">Fase actual</span>
                        <span>{{ $currentStage->name ?? ($procedure->current_stage_key ?: '—') }}</span>
                    </div>
                </div>

                @if(!empty($procedure->title))
                    <div class="bio-procedure-sub">{{ $procedure->title }}</div>
                @endif

                <div class="bio-kpis">
                    <div class="bio-kpi is-blue">
                        <div class="bio-kpi-top">
                            <div class="bio-kpi-label">Pagos</div>
                            <span class="bio-kpi-icon"><i class="ti ti-receipt-2"></i></span>
                        </div>
                        <div class="bio-kpi-value">{{ $paymentsCount }}</div>
                    </div>

                    <div class="bio-kpi is-blue">
                        <div class="bio-kpi-top">
                            <div class="bio-kpi-label">Docs. de soporte</div>
                            <span class="bio-kpi-icon"><i class="ti ti-files"></i></span>
                        </div>
                        <div class="bio-kpi-value">{{ $supportDocsCount }}</div>
                    </div>

                    <div class="bio-kpi {{ $dictamenLoaded ? 'is-green' : 'is-orange' }}">
                        <div class="bio-kpi-top">
                            <div class="bio-kpi-label">Dictamen</div>
                            <span class="bio-kpi-icon"><i class="ti ti-file-certificate"></i></span>
                        </div>
                        <div class="bio-kpi-value">{{ $dictamenLoaded ? 'Cargado' : 'Pendiente' }}</div>
                    </div>

                    <div class="bio-kpi is-orange">
                        <div class="bio-kpi-top">
                            <div class="bio-kpi-label">Plazo</div>
                            <span class="bio-kpi-icon"><i class="ti ti-hourglass"></i></span>
                        </div>
                        <div class="bio-kpi-value">{{ $timer['text'] ?? '—' }}</div>
                    </div>
                </div>
            </div>

            <div>
                <div class="bio-actions">
                   <button type="button" class="btn btn-outline-secondary" data-drawer-toggle>
    <i class="ti ti-layout-sidebar-right-expand me-1"></i>
    Abrir timeline / visor
</button>

                    <div class="bio-soft-hint">
                        Usa el panel lateral para revisar la cronología del trámite y abrir documentos sin salir de esta vista.
                    </div>
                </div>

                <div class="bio-meta-grid">
                    <div class="bio-meta">
                        <div class="bio-meta-icon"><i class="ti ti-clock-play"></i></div>
                        <div class="bio-meta-label">Inicio de fase</div>
                        <div class="bio-meta-value">
                            {{ $procedure->biologist_started_at ? \Illuminate\Support\Carbon::parse($procedure->biologist_started_at)->format('d/m/Y H:i') : '—' }}
                        </div>
                    </div>

                    <div class="bio-meta">
                        <div class="bio-meta-icon"><i class="ti ti-calendar-time"></i></div>
                        <div class="bio-meta-label">Vencimiento</div>
                        <div class="bio-meta-value">
                            {{ $procedure->biologist_due_at ? \Illuminate\Support\Carbon::parse($procedure->biologist_due_at)->format('d/m/Y H:i') : '—' }}
                        </div>
                    </div>

                    <div class="bio-meta">
                        <div class="bio-meta-icon"><i class="ti ti-hourglass-high"></i></div>
                        <div class="bio-meta-label">Tiempo restante</div>
                        <div class="bio-meta-value">
                            {{ $timer['text'] ?? '—' }}
                            @if(!empty($procedure->biologist_due_at))
                                <div class="text-secondary small mt-1">
                                    Fecha límite: {{ \Illuminate\Support\Carbon::parse($procedure->biologist_due_at)->translatedFormat('d M Y · H:i') }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="bio-meta">
                        <div class="bio-meta-icon"><i class="ti ti-clipboard-data"></i></div>
                        <div class="bio-meta-label">Estado biológico</div>
                        <div class="bio-meta-value">{{ $biologistStateLabel }}</div>
                    </div>
                </div>

                @if(!empty($procedure->biologist_decision_notes))
                    <div class="bio-observation mt-3">
                        <div class="bio-observation-label">Notas del dictamen</div>
                        <div class="bio-observation-text">{{ $procedure->biologist_decision_notes }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

    <div class="card bio-stage-rail">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-3">
                <div>
                  <h3 class="bio-section-title">
    <i class="ti ti-route-2"></i>
    Ruta del trámite
</h3>
                    <div class="bio-section-subtitle">Etapas ordenadas del expediente operativo.</div>
                </div>

               <button type="button" class="btn btn-outline-secondary btn-sm" data-drawer-toggle>
    <i class="ti ti-layout-sidebar-right-expand me-1"></i>
    Abrir timeline / visor
</button>
            </div>

            @if(count($stages))
                <div class="workflow-rail">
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

    <div class="bio-content">
        <div class="card bio-block">
            <div class="card-header">
                <div>
                  <h3 class="bio-section-title">
    <i class="ti ti-receipt-2"></i>
    Pagos de esta fase
</h3>
                    <div class="bio-section-subtitle">
                        Registra pagos de la revisión biológica y consulta el historial ya capturado.
                    </div>
                </div>
            </div>

            <div class="card-body">
                <form method="POST" action="{{ route('portal.biologist.payments.store', ['procedure' => $procedure->id]) }}" class="row g-3 mb-4">
                    @csrf

                    <div class="col-md-6">
                        <label class="form-label">Tipo de pago</label>
                        <select name="payment_key" class="form-select" required>
                            <option value="">— Selecciona —</option>
                            @foreach($paymentCatalog as $key => $label)
                                <option value="{{ $key }}" {{ old('payment_key') === $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Monto</label>
                        <input type="number"
                               step="0.01"
                               min="0"
                               name="amount"
                               class="form-control"
                               placeholder="0.00"
                               value="{{ old('amount') }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Fecha</label>
                        <input type="datetime-local"
                               name="recorded_at"
                               class="form-control"
                               value="{{ old('recorded_at', now()->format('Y-m-d\TH:i')) }}"
                               required>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Notas</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Opcional">{{ old('notes') }}</textarea>
                    </div>

                <div class="col-12">
    <button type="submit" class="btn btn-primary">
        <i class="ti ti-plus me-1"></i>
        Registrar pago
    </button>
</div>
                </form>

                <div class="table-responsive">
                    <table class="table table-vcenter bio-payment-table mb-0">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Concepto</th>
                                <th>Monto</th>
                                <th>Estado</th>
                                <th>Registró</th>
                            </tr>
                        </thead>

                        @php
    $paymentStatusMap = [
        'draft'      => ['Borrador', 'bg-secondary-lt text-secondary', 'ti-edit'],
        'pending'    => ['Pendiente', 'bg-warning-lt text-warning', 'ti-clock-hour-4'],
        'registered' => ['Registrado', 'bg-azure-lt text-azure', 'ti-check'],
        'paid'       => ['Pagado', 'bg-green-lt text-green', 'ti-rosette-discount-check'],
        'rejected'   => ['Rechazado', 'bg-red-lt text-red', 'ti-alert-octagon'],
    ];
@endphp


                        <tbody>
                            @forelse($payments as $p)
                                <tr>
                                    <td>
                                        {{ $p->recorded_at ? \Illuminate\Support\Carbon::parse($p->recorded_at)->format('d/m/Y H:i') : '—' }}
                                    </td>

                                    <td>
                                        <div class="bio-mini-title">{{ $p->display_label ?? $p->label }}</div>

                                        @if(!empty($p->payment_key))
                                            <div class="bio-mini-sub">{{ $p->payment_key }}</div>
                                        @endif

                                        @if(!empty($p->notes))
                                            <div class="bio-mini-sub mt-1">{{ $p->notes }}</div>
                                        @endif
                                    </td>

                                    <td>
                                        {{ $p->amount !== null ? '$'.number_format((float)$p->amount, 2) : '—' }}
                                    </td>

                                   @php
    [$paymentStatusLabel, $paymentStatusClass, $paymentStatusIcon] =
        $paymentStatusMap[$p->status] ?? [ucfirst((string) $p->status), 'bg-secondary-lt text-secondary', 'ti-history'];
@endphp

<td>
    <span class="badge {{ $paymentStatusClass }} bio-status-badge">
        <i class="ti {{ $paymentStatusIcon }}"></i>
        {{ $paymentStatusLabel }}
    </span>
</td>

                                    <td>{{ $p->recorded_by_name ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-secondary py-3">
                                        Aún no hay pagos registrados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <div class="card bio-block">
    <div class="card-header">
        <div>
            <h3 class="bio-section-title">
                <i class="ti ti-files"></i>
                Documentos complementarios de pagos
            </h3>
            <div class="bio-section-subtitle">
                Sube y reemplaza documentos de soporte ligados a los pagos de esta fase.
            </div>
        </div>
    </div>

    <div class="card-body">
        <div class="d-flex flex-column gap-3">
            @foreach($groupedSupportDocuments as $group)
                <div class="bio-doc-card">
                    <div class="bio-doc-head">
                        <div class="bio-doc-title">
                            <i class="ti ti-folder-open me-1"></i>
                            {{ $group['title'] }}
                        </div>
                        <div class="bio-doc-sub">{{ $paymentCatalog[$group['payment_key']] ?? $group['title'] }}</div>
                    </div>

                    <div class="bio-doc-body">
                        <div class="row g-3">
                            @foreach($group['items'] as $docKey)
                                @php
                                    $cfg = $supportDocumentMap[$docKey] ?? null;
                                    $file = $supportDocuments[$docKey] ?? null;
                                @endphp

                                <div class="col-md-6">
                                    <div class="bio-soft-box">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <div>
                                                <div class="bio-soft-box-title mb-0">
                                                    <i class="ti ti-file-description"></i>
                                                    {{ $cfg['label'] ?? $docKey }}
                                                </div>
                                                <div class="bio-file-meta">{{ $docKey }}</div>
                                            </div>

                                            @if($file)
                                                <span class="badge bg-green-lt text-green bio-status-badge">
                                                    <i class="ti ti-check"></i>
                                                    Cargado
                                                </span>
                                            @else
                                                <span class="badge bg-warning-lt text-warning bio-status-badge">
                                                    <i class="ti ti-clock-hour-4"></i>
                                                    Pendiente
                                                </span>
                                            @endif
                                        </div>

                                        @if(!empty($cfg['hint']))
                                            <div class="bio-empty-note mb-2">{{ $cfg['hint'] }}</div>
                                        @endif

                                        @if($file)
                                            <div class="bio-file-name">{{ $file->file_name }}</div>
                                            <div class="bio-file-meta">
                                                Cargado: {{ \Illuminate\Support\Carbon::parse($file->created_at)->format('d/m/Y H:i') }}
                                            </div>

                                            <div class="mt-3 d-flex gap-2 flex-wrap">
                                               <button type="button"
        class="btn btn-sm btn-outline-primary"
        data-open-doc
        data-doc-url="{{ route('portal.attachments.view', ['attachment' => $file->id]) }}"
        data-doc-title="{{ $file->file_name }}">
    <i class="ti ti-eye me-1"></i>
    Ver archivo
</button>
<a href="{{ route('portal.attachments.download', ['attachment' => $file->id]) }}"
   class="btn btn-sm btn-primary">
    <i class="ti ti-download me-1"></i>
    Descargar
</a>
                                            </div>
                                        @else
                                            <div class="bio-empty-note mb-3">
                                                Aún no se ha cargado este documento.
                                            </div>
                                        @endif

                                        <form method="POST"
                                              action="{{ route('portal.biologist.documents.upload', ['procedure' => $procedure->id]) }}"
                                              enctype="multipart/form-data"
                                              class="row g-2 mt-2">
                                            @csrf
                                            <input type="hidden" name="document_key" value="{{ $docKey }}">

                                            <div class="col-12">
                                                <input type="file"
                                                       name="file"
                                                       class="form-control"
                                                       accept="{{ $cfg['accept'] ?? '.pdf' }}"
                                                       required>
                                            </div>

                                            <div class="col-12">
                                                <button type="submit" class="btn btn-sm btn-primary w-100">
                                                    <i class="ti {{ $file ? 'ti-refresh' : 'ti-upload' }} me-1"></i>
                                                    {{ $file ? 'Reemplazar archivo' : 'Subir archivo' }}
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

        <div class="card bio-block">
    <div class="card-header">
        <div>
            <h3 class="bio-section-title">
                <i class="ti ti-file-certificate"></i>
                Dictamen biológico
            </h3>
            <div class="bio-section-subtitle">
                Carga el dictamen final y úsalo como base para aprobar o rechazar la fase.
            </div>
        </div>
    </div>

    <div class="card-body">
        @if($dictamen)
            <div class="bio-soft-box mb-3">
                <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                    <div>
                        <div class="bio-soft-box-title">
                            <i class="ti ti-file-check"></i>
                            Dictamen actual
                        </div>
                        <div class="bio-file-name">{{ $dictamen->file_name }}</div>
                        <div class="bio-file-meta">
                            Cargado: {{ \Illuminate\Support\Carbon::parse($dictamen->created_at)->format('d/m/Y H:i') }}
                        </div>
                    </div>

                    <span class="badge bg-green-lt text-green bio-status-badge">
                        <i class="ti ti-check"></i>
                        Cargado
                    </span>
                </div>

                <div class="mt-3">
                  <div class="mt-3 d-flex gap-2 flex-wrap">
    <button type="button"
            class="btn btn-sm btn-outline-primary"
            data-open-doc
            data-doc-url="{{ route('portal.attachments.view', ['attachment' => $dictamen->id]) }}"
            data-doc-title="{{ $dictamen->file_name }}">
        <i class="ti ti-eye me-1"></i>
        Ver dictamen
    </button>

    <a href="{{ route('portal.attachments.download', ['attachment' => $dictamen->id]) }}"
       class="btn btn-sm btn-primary">
        <i class="ti ti-download me-1"></i>
        Descargar dictamen
    </a>
</div>
                </div>
            </div>
        @else
            <div class="bio-soft-box mb-3">
                <div class="bio-soft-box-title">
                    <i class="ti ti-file-alert"></i>
                    Dictamen pendiente
                </div>
                <div class="bio-empty-note">
                    Aún no se ha cargado el dictamen final de esta fase.
                </div>
            </div>
        @endif

        <form method="POST"
              action="{{ route('portal.biologist.dictamen.upload', ['procedure' => $procedure->id]) }}"
              enctype="multipart/form-data"
              class="row g-3">
            @csrf

            <div class="col-md-8">
                <label class="form-label">{{ $dictamen ? 'Reemplazar dictamen' : 'Subir dictamen' }}</label>
                <input type="file" name="file" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                <div class="form-hint">PDF, JPG, JPEG o PNG. Máximo 10 MB.</div>
            </div>

            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="ti {{ $dictamen ? 'ti-refresh' : 'ti-upload' }} me-1"></i>
                    {{ $dictamen ? 'Reemplazar dictamen' : 'Subir dictamen' }}
                </button>
            </div>
        </form>
    </div>
</div>

   <div class="card bio-block">
    <div class="card-header">
        <div>
            <h3 class="bio-section-title">
                <i class="ti ti-gavel"></i>
                Acciones de dictamen
            </h3>
            <div class="bio-section-subtitle">
                Cierra esta fase aprobando el dictamen o regresando el trámite a corrección.
            </div>
        </div>
    </div>

    <div class="card-body">
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="bio-soft-box h-100">
                    <div class="bio-soft-box-title mb-2">
                        <i class="ti ti-circle-check"></i>
                        Aprobar dictamen
                    </div>
                    <div class="bio-empty-note mb-3">
                        Usa esta acción cuando el dictamen esté completo y el expediente pueda avanzar a la siguiente etapa.
                    </div>

                    <form method="POST"
                          action="{{ route('portal.biologist.approve', ['procedure' => $procedure->id]) }}"
                          class="js-confirm-submit"
                          data-confirm-title="¿Aprobar dictamen?"
                          data-confirm-text="El expediente avanzará a la siguiente fase del flujo."
                          data-confirm-button="Sí, aprobar dictamen"
                          data-cancel-button="Cancelar"
                          data-confirm-icon="question">
                        @csrf

                        <label class="form-label">Notas de aprobación</label>
                        <textarea name="notes" class="form-control" rows="4" placeholder="Opcional"></textarea>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-success w-100" {{ $dictamen ? '' : 'disabled' }}>
                                <i class="ti ti-circle-check me-1"></i>
                                Aprobar dictamen
                            </button>

                            @if(!$dictamen)
                                <div class="form-hint mt-2">
                                    Debes cargar el dictamen antes de aprobar.
                                </div>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="bio-soft-box h-100">
                    <div class="bio-soft-box-title mb-2">
                        <i class="ti ti-alert-octagon"></i>
                        Rechazar dictamen
                    </div>
                    <div class="bio-empty-note mb-3">
                        Devuelve el trámite a corrección dejando claro qué debe ajustarse antes de reingresar.
                    </div>

                    <form method="POST"
                          action="{{ route('portal.biologist.reject', ['procedure' => $procedure->id]) }}"
                          class="js-confirm-submit"
                          data-confirm-title="¿Rechazar dictamen?"
                          data-confirm-text="El trámite se regresará a corrección con las notas indicadas."
                          data-confirm-button="Sí, rechazar"
                          data-cancel-button="Cancelar"
                          data-confirm-icon="warning">
                        @csrf

                        <label class="form-label">Motivo del rechazo</label>
                        <textarea name="notes"
                                  class="form-control"
                                  rows="4"
                                  placeholder="Explica claramente el motivo"
                                  required></textarea>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-danger w-100">
                                <i class="ti ti-arrow-back-up me-1"></i>
                                Rechazar y regresar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
    </div>
</div>
@endsection

@section('portal_drawer')
<aside class="portal-drawer">
    <div class="portal-drawer-head">
        <div class="portal-drawer-head-main">
            <div class="portal-drawer-title">Panel de trabajo</div>
            <div class="portal-drawer-sub">{{ $procedure->folio }} · {{ $procedure->project_code ?? '—' }}</div>
        </div>

        <button type="button" class="btn btn-sm btn-outline-secondary" data-drawer-toggle>
            <i class="ti ti-x me-1"></i>
            Cerrar
        </button>
    </div>

    <div class="portal-drawer-tabs">
        <div class="nav nav-pills nav-pills-sm gap-2">
            <button type="button" class="btn btn-outline-secondary active" data-drawer-tab="timeline">
                <i class="ti ti-timeline me-1"></i>
                Timeline
            </button>
            <button type="button" class="btn btn-outline-secondary" data-drawer-tab="viewer">
                <i class="ti ti-file-search me-1"></i>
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
                    <i class="ti ti-arrow-left me-1"></i>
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