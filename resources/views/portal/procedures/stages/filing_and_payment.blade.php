@extends('layouts.portal')

@section('title', 'Presentación, orden de pago y acuse')
@section('header_subtitle', 'Mesa de trabajo de la fase filing_and_payment')

@section('workspace_header_actions')
    <a href="{{ route('portal.filing-and-payment.index') }}" class="btn btn-outline-secondary">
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
        font-size:1.1rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.15;
    }

    .filing-procedure-sub{
        margin-top:.35rem;
        color:var(--tblr-secondary);
        line-height:1.5;
        font-size:.9rem;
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
    }

    .filing-kpi-label{
        font-size:.73rem;
        color:var(--tblr-secondary);
        margin-bottom:.18rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        line-height:1.2;
    }

    .filing-kpi-value{
        font-size:1.02rem;
        font-weight:500;
        line-height:1.1;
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
    }

    .filing-soft-box-title{
        font-size:.9rem;
        font-weight:500;
        margin-bottom:.25rem;
        color:var(--tblr-body-color);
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

    .filing-doc-card{
        border:1px solid rgba(15,23,42,.08);
        border-radius:18px;
        background:#fff;
        overflow:hidden;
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

<style>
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

    .filing-procedure-title{
        font-size:1.2rem;
        font-weight:600;
    }

    .filing-kpi{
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

    .filing-meta{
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

    .filing-doc-card,
    .filing-soft-box{
        transition:box-shadow .18s ease, transform .18s ease, border-color .18s ease;
    }

    .filing-doc-card:hover,
    .filing-soft-box:hover{
        box-shadow:0 14px 28px rgba(15,23,42,.06);
        transform:translateY(-1px);
    }

    .filing-section-title,
    .filing-soft-box-title{
        display:flex;
        align-items:center;
        gap:.4rem;
    }

    .filing-block .btn{
        font-weight:600;
    }
</style>

@endpush

@section('content')
@php
    $stageState = $snapshot['stage_state'] ?? null;
    $documents = $snapshot['documents'] ?? [];
    $invoice = $snapshot['invoice'] ?? [];
    $readiness = $snapshot['readiness'] ?? [];

    $canComplete = !empty($readiness['filing_block_complete']);
    $isCurrentStage = ($procedure->current_stage_key ?? null) === 'filing_and_payment';

    $docPresentacion = $documents['PRESENTACION'] ?? null;
    $docOrdenPago = $documents['ORDEN_PAGO'] ?? null;
    $docAcuseIngreso = $documents['ACUSE_INGRESO'] ?? null;

    $stageLabel = $isCurrentStage ? 'En presentación / pago / acuse' : 'Fase registrada';
    $stageClass = $isCurrentStage ? 'bg-blue-lt text-blue' : 'bg-secondary-lt text-secondary';
    $stageIcon = $isCurrentStage ? 'ti-cash-register' : 'ti-history';

    $invoiceStatus = $invoice['status'] ?? null;
    $invoiceStatusMap = [
        'pending'  => ['Pendiente', 'bg-warning-lt text-warning', 'ti-clock-hour-4'],
        'uploaded' => ['Cargada', 'bg-azure-lt text-azure', 'ti-file-upload'],
        'approved' => ['Aprobada', 'bg-green-lt text-green', 'ti-circle-check'],
        'rejected' => ['Rechazada', 'bg-red-lt text-red', 'ti-alert-octagon'],
    ];

    [$invoiceStatusLabel, $invoiceStatusClass, $invoiceStatusIcon] =
        $invoiceStatusMap[$invoiceStatus] ?? [($invoice['status_label'] ?? 'Pendiente'), 'bg-secondary-lt text-secondary', 'ti-history'];

    $uploadedBaseDocs = (int) (!empty($docPresentacion['uploaded']))
        + (int) (!empty($docOrdenPago['uploaded']))
        + (int) (!empty($docAcuseIngreso['uploaded']));
@endphp
<div class="filing-show-shell">
    <div class="filing-show-head">
        <div>
            <div class="page-pretitle">Operación interna</div>
            <h2 class="filing-show-title">Ficha de presentación / pago / acuse</h2>
            <div class="filing-show-sub">
                Opera pagos, documentos de etapa y cierre desde una sola pantalla. El timeline y el visor viven en el panel lateral.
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

                    <span class="badge {{ $invoiceStatusClass }} filing-status-badge">
                        <i class="ti {{ $invoiceStatusIcon }}"></i>
                        {{ $invoiceStatusLabel }}
                    </span>

                    @if($timer)
                        <span class="badge {{ $timer['class'] }} filing-status-badge">
                            <i class="ti ti-hourglass"></i>
                            {{ $timer['label'] }}
                        </span>
                    @endif
                </div>

                <h3 class="filing-procedure-title">{{ $procedure->title ?? 'Trámite' }}</h3>

                <div class="filing-inline-meta">
                    <div class="filing-inline-item">
                        <span class="filing-inline-label">Folio de sistema</span>
                        <span>{{ $procedure->folio }}</span>
                    </div>

                   <div class="filing-inline-item">
                    <span class="filing-inline-label">Proyecto</span>
                    <span>{{ $procedure->project_name ?? '—' }} </span>
                </div>

                    <div class="filing-inline-item">
                        <span class="filing-inline-label">Etapa actual</span>
                        <span>{{ $stageState->stage_name ?? 'Presentación, orden de pago y acuse' }}</span>
                    </div>

                    <div class="filing-inline-item">
                        <span class="filing-inline-label">Estado general</span>
                        <span>{{ $procedure->status }}</span>
                    </div>
                </div>

                <div class="filing-kpis">
                    <div class="filing-kpi is-blue">
                        <div class="filing-kpi-top">
                            <div class="filing-kpi-label">Documentos base</div>
                            <span class="filing-kpi-icon"><i class="ti ti-files"></i></span>
                        </div>
                        <div class="filing-kpi-value">{{ $uploadedBaseDocs }}/3</div>
                    </div>

                    <div class="filing-kpi {{ !empty($invoice['uploaded']) ? 'is-green' : 'is-orange' }}">
                        <div class="filing-kpi-top">
                            <div class="filing-kpi-label">Factura biólogo</div>
                            <span class="filing-kpi-icon"><i class="ti ti-file-invoice"></i></span>
                        </div>
                        <div class="filing-kpi-value">{{ !empty($invoice['uploaded']) ? 'Cargada' : 'Pendiente' }}</div>
                    </div>

                    <div class="filing-kpi {{ $canComplete ? 'is-green' : 'is-orange' }}">
                        <div class="filing-kpi-top">
                            <div class="filing-kpi-label">Cumplimiento</div>
                            <span class="filing-kpi-icon"><i class="ti ti-checklist"></i></span>
                        </div>
                        <div class="filing-kpi-value">{{ $canComplete ? 'Completo' : 'Pendiente' }}</div>
                    </div>

                    <div class="filing-kpi is-orange">
                        <div class="filing-kpi-top">
                            <div class="filing-kpi-label">Plazo</div>
                            <span class="filing-kpi-icon"><i class="ti ti-hourglass"></i></span>
                        </div>
                        <div class="filing-kpi-value">{{ $timer['text'] ?? '—' }}</div>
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
                            {{ !empty($stageState?->started_at) ? \Illuminate\Support\Carbon::parse($stageState->started_at)->format('d/m/Y H:i') : '—' }}
                        </div>
                    </div>

                    <div class="filing-meta">
                        <div class="filing-meta-icon"><i class="ti ti-calendar-time"></i></div>
                        <div class="filing-meta-label">Vencimiento</div>
                        <div class="filing-meta-value">
                            {{ !empty($stageState?->due_at) ? \Illuminate\Support\Carbon::parse($stageState->due_at)->format('d/m/Y H:i') : '—' }}
                        </div>
                    </div>

                    <div class="filing-meta">
                        <div class="filing-meta-icon"><i class="ti ti-hourglass-high"></i></div>
                        <div class="filing-meta-label">Plazo</div>
                        <div class="filing-meta-value">
                            {{ $timer['text'] ?? '—' }}
                            @if(!empty($stageState?->due_at))
                                <div class="text-secondary small mt-1">
                                    Fecha límite: {{ \Illuminate\Support\Carbon::parse($stageState->due_at)->translatedFormat('d M Y · H:i') }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="filing-meta">
                        <div class="filing-meta-icon"><i class="ti ti-clipboard-data"></i></div>
                        <div class="filing-meta-label">Cumplimiento</div>
                        <div class="filing-meta-value">{{ $canComplete ? 'Completo' : 'Pendiente' }}</div>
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
    <div class="filing-content">
       

     <div class="card filing-block">
    <div class="card-header">
        <div>
            <h3 class="filing-section-title">
                <i class="ti ti-files"></i>
                Documentos de la etapa
            </h3>
            <div class="filing-section-subtitle">
                Sube, reemplaza y revisa los documentos base de presentación, orden de pago y acuse.
            </div>
        </div>
    </div>

    <div class="card-body">
        <div class="row g-3">
            @foreach($documents as $doc)
                <div class="col-xl-4">
                    <div class="filing-doc-card h-100">
                        <div class="filing-doc-head">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="filing-doc-title">
                                        <i class="ti ti-file-description me-1"></i>
                                        {{ $doc['label'] }}
                                    </div>
                                    <div class="filing-doc-sub">{{ $doc['key'] }}</div>
                                </div>

                                @if(!empty($doc['uploaded']))
                                    <span class="badge bg-green-lt text-green filing-status-badge">
                                        <i class="ti ti-check"></i>
                                        Cargado
                                    </span>
                                @else
                                    <span class="badge bg-warning-lt text-warning filing-status-badge">
                                        <i class="ti ti-clock-hour-4"></i>
                                        Pendiente
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="filing-doc-body">
                            @if(!empty($doc['attachment']))
                                <div class="filing-file-name">{{ $doc['attachment']->file_name }}</div>
                                <div class="filing-file-meta">
                                    {{ !empty($doc['uploaded_at']) ? \Illuminate\Support\Carbon::parse($doc['uploaded_at'])->format('d/m/Y H:i') : '—' }}
                                </div>

                               <div class="mt-3 d-flex gap-2 flex-wrap">
    <button type="button"
            class="btn btn-sm btn-outline-primary"
            data-open-doc
            data-doc-url="{{ route('portal.attachments.view', ['attachment' => $doc['attachment']->id]) }}"
            data-doc-title="{{ $doc['attachment']->file_name }}">
        <i class="ti ti-eye me-1"></i>
        Ver documento
    </button>

    <a href="{{ route('portal.attachments.download', ['attachment' => $doc['attachment']->id]) }}"
       class="btn btn-sm btn-primary">
        <i class="ti ti-download me-1"></i>
        Descargar
    </a>
</div>
                            @else
                                <div class="filing-empty-note mb-3">Sin archivo cargado.</div>
                            @endif

                            <form method="POST"
                                  action="{{ route('portal.procedures.filing-and-payment.document.upload', ['procedure' => $procedure->id]) }}"
                                  enctype="multipart/form-data"
                                  class="mt-3">
                                @csrf
                                <input type="hidden" name="document_key" value="{{ $doc['key'] }}">

                                <div class="mb-2">
                                    <input type="file"
                                           name="file"
                                           accept="application/pdf"
                                           class="form-control"
                                           required>
                                </div>

                                <button class="btn btn-primary btn-sm" type="submit">
                                    <i class="ti {{ !empty($doc['uploaded']) ? 'ti-refresh' : 'ti-upload' }} me-1"></i>
                                    {{ !empty($doc['uploaded']) ? 'Reemplazar PDF' : 'Subir PDF' }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

        @if($isCurrentStage)
           @if($isCurrentStage)
    <div class="card filing-block">
        <div class="card-header">
            <div>
                <h3 class="filing-section-title">
                    <i class="ti ti-flag-checkered"></i>
                    Cierre de fase
                </h3>
                <div class="filing-section-subtitle">
                    Esta fase se concluye cuando estén cargados presentación, orden de pago y acuse de ingreso.
                </div>
            </div>
        </div>

        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="filing-soft-box-title mb-1">
                        <i class="ti ti-progress-check"></i>
                        Avance actual
                    </div>
                    <div class="filing-file-meta">
                        Al concluir, el trámite avanzará a publicaciones.
                    </div>

                    @unless($canComplete)
                        <div class="text-warning small mt-2">
                            Aún faltan documentos obligatorios para habilitar el avance.
                        </div>
                    @endunless
                </div>

                <form method="POST"
                      action="{{ route('portal.procedures.filing-and-payment.complete', ['procedure' => $procedure->id]) }}"
                      class="js-confirm-submit"
                      data-confirm-title="¿Cerrar esta fase?"
                      data-confirm-text="El expediente se marcará como completo y avanzará a publicaciones."
                      data-confirm-button="Sí, cerrar fase"
                      data-cancel-button="Cancelar"
                      data-confirm-icon="question">
                    @csrf

                    <button type="submit"
                            class="btn btn-primary"
                            {{ $canComplete ? '' : 'disabled' }}>
                        <i class="ti ti-arrow-right me-1"></i>
                        Marcar fase terminada y pasar a publicaciones
                    </button>
                </form>
            </div>
        </div>
    </div>
@endif
        @endif
    </div>
</div>
@endsection

@section('portal_drawer')
<aside class="portal-drawer">
    <div class="portal-drawer-head">
        <div class="portal-drawer-head-main">
            <div class="portal-drawer-title">Panel de trabajo</div>
            <div class="portal-drawer-sub">{{ $procedure->folio }} · {{ $procedure->project->code ?? '—' }}</div>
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