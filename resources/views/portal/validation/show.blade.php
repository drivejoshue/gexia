@extends('layouts.portal')

@section('title', 'Validación documental')
@section('header_subtitle', 'Mesa de control documental del expediente')

@section('workspace_header_actions')
    <a href="{{ route('portal.validation.index') }}" class="btn btn-outline-secondary">
        Volver a validación
    </a>
@endsection

@push('styles')
<style>
    .validation-shell{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .validation-page-head{
        display:flex;
        flex-wrap:wrap;
        align-items:flex-start;
        justify-content:space-between;
        gap:1rem;
    }

    .validation-page-title{
        margin:0;
        font-size:1.28rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.1;
    }

    .validation-page-sub{
        margin-top:.3rem;
        color:var(--tblr-secondary);
        max-width:880px;
        line-height:1.55;
        font-size:.92rem;
    }

    .validation-alerts{
        display:flex;
        flex-direction:column;
        gap:.75rem;
    }

    .validation-alert-title{
        margin-bottom:.2rem;
        font-size:.9rem;
        font-weight:500;
    }

    .validation-summary-card,
    .validation-stage-rail,
    .validation-block,
    .validation-req-card,
    .validation-manager-card{
        border-radius:20px;
        border:1px solid rgba(15,23,42,.08);
        background:#fff;
        box-shadow:0 10px 24px rgba(15,23,42,.04);
    }

    .validation-summary-card .card-body,
    .validation-stage-rail .card-body,
    .validation-block .card-body,
    .validation-manager-card .card-body{
        padding:1rem 1.05rem;
    }

    .validation-block .card-header,
    .validation-manager-card .card-header{
        padding:1rem 1.05rem .9rem;
        background:linear-gradient(180deg, rgba(15,23,42,.02), rgba(15,23,42,0));
        border-bottom:1px solid rgba(15,23,42,.06);
    }

    .validation-section-title{
        margin:0;
        font-size:.98rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.2;
    }

    .validation-section-subtitle{
        margin-top:.2rem;
        color:var(--tblr-secondary);
        font-size:.86rem;
        line-height:1.45;
    }

    .validation-summary-grid{
        display:grid;
        gap:1rem;
        grid-template-columns:minmax(0,1.2fr) minmax(320px,.8fr);
    }

    .validation-procedure-row{
        display:flex;
        flex-wrap:wrap;
        gap:.55rem;
        align-items:center;
        margin-bottom:.35rem;
    }

    .validation-procedure-title{
        margin:0;
        font-size:1.1rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.15;
    }

    .validation-procedure-sub{
        margin-top:.35rem;
        color:var(--tblr-secondary);
        line-height:1.5;
        font-size:.9rem;
    }

    .validation-inline-meta{
        display:grid;
        gap:.4rem;
        margin-top:.65rem;
    }

    .validation-inline-item{
        display:flex;
        flex-wrap:wrap;
        gap:.35rem;
        color:var(--tblr-secondary);
        font-size:.9rem;
        line-height:1.45;
    }

    .validation-inline-label{
        color:var(--tblr-body-color);
        font-weight:500;
    }

    .validation-kpis{
        display:grid;
        gap:.75rem;
        grid-template-columns:repeat(4,minmax(0,1fr));
        margin-top:1rem;
    }

    .validation-kpi{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        background:#fbfcfe;
        padding:.88rem .95rem;
    }

    .validation-kpi-label{
        font-size:.73rem;
        color:var(--tblr-secondary);
        margin-bottom:.18rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        line-height:1.2;
    }

    .validation-kpi-value{
        font-size:1.02rem;
        font-weight:500;
        line-height:1.1;
    }

    .validation-actions{
        display:grid;
        gap:.6rem;
    }

    .validation-actions form,
    .validation-actions .btn{
        width:100%;
    }

    .validation-soft-hint{
        font-size:.82rem;
        color:var(--tblr-secondary);
        line-height:1.45;
        padding:.15rem .05rem 0;
    }

    .validation-meta-grid{
        display:grid;
        grid-template-columns:repeat(2,minmax(0,1fr));
        gap:.75rem;
        margin-top:.95rem;
    }

    .validation-meta{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        padding:.85rem .9rem;
        background:#fbfcfe;
    }

    .validation-meta-label{
        font-size:.72rem;
        color:var(--tblr-secondary);
        margin-bottom:.18rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        line-height:1.2;
    }

    .validation-meta-value{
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

    .validation-content{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .validation-req-card{
        overflow:hidden;
        background:#fff;
        border:1px solid rgba(15,23,42,.08);
        border-radius:18px;
    }

    .validation-req-head{
        padding:.95rem 1rem .9rem;
        border-bottom:1px solid rgba(15,23,42,.06);
        background:linear-gradient(180deg, rgba(15,23,42,.02), rgba(15,23,42,0));
    }

    .validation-req-body{
        padding:1rem;
    }

    .validation-req-title{
        font-size:.97rem;
        font-weight:500;
        line-height:1.25;
        color:var(--tblr-body-color);
    }

    .validation-req-code{
        margin-top:.2rem;
        color:var(--tblr-secondary);
        font-size:.8rem;
    }

    .validation-req-text{
        margin-top:.35rem;
        color:var(--tblr-secondary);
        font-size:.86rem;
        line-height:1.5;
    }

    .validation-observation{
        margin-top:.55rem;
        border:1px solid rgba(220,53,69,.14);
        background:rgba(220,53,69,.04);
        border-radius:14px;
        padding:.75rem .85rem;
    }

    .validation-observation-label{
        font-size:.73rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        color:#b42318;
        margin-bottom:.18rem;
    }

    .validation-observation-text{
        color:#b42318;
        font-size:.86rem;
        line-height:1.45;
    }

    .validation-soft-box{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        padding:.95rem;
        background:#fbfcfe;
        height:100%;
    }

    .validation-soft-box-title{
        font-size:.9rem;
        font-weight:500;
        margin-bottom:.25rem;
        color:var(--tblr-body-color);
    }

    .validation-file-name{
        font-size:.94rem;
        font-weight:500;
        line-height:1.3;
        color:var(--tblr-body-color);
    }

    .validation-file-meta{
        color:var(--tblr-secondary);
        font-size:.82rem;
        line-height:1.45;
        margin-top:.2rem;
    }

    .validation-empty-note{
        color:var(--tblr-secondary);
        font-size:.88rem;
        line-height:1.45;
    }

    .doc-open-btn{
        white-space:nowrap;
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

    .badge{
        font-weight:500;
    }

    @media (max-width: 1199.98px){
        .validation-summary-grid{
            grid-template-columns:1fr;
        }
    }

    @media (max-width: 991.98px){
        .validation-kpis{
            grid-template-columns:repeat(2,minmax(0,1fr));
        }

        .validation-meta-grid{
            grid-template-columns:1fr;
        }
    }

    @media (max-width: 767.98px){
        .validation-kpis{
            grid-template-columns:1fr 1fr;
        }
    }

    @media (max-width: 575.98px){
        .validation-kpis{
            grid-template-columns:1fr;
        }
    }
</style>
<style>
    .validation-status-badge{
        display:inline-flex;
        align-items:center;
        gap:.38rem;
        font-weight:600;
    }

    .validation-summary-card{
        background:
            radial-gradient(circle at top right, rgba(32,107,196,.10), transparent 26%),
            linear-gradient(180deg, #ffffff 0%, #fbfcfe 100%);
    }

    .validation-hero-line{
        display:flex;
        flex-wrap:wrap;
        gap:.55rem;
        align-items:center;
        margin-bottom:.55rem;
    }

    .validation-procedure-title{
        font-size:1.2rem;
        font-weight:600;
    }

    .validation-kpi{
        position:relative;
        overflow:hidden;
    }

    .validation-kpi::before{
        content:"";
        position:absolute;
        inset:0 auto 0 0;
        width:4px;
        background:rgba(32,107,196,.35);
    }

    .validation-kpi.is-green::before{ background:rgba(46,184,92,.45); }
    .validation-kpi.is-orange::before{ background:rgba(255,146,43,.48); }
    .validation-kpi.is-red::before{ background:rgba(214,57,57,.42); }
    .validation-kpi.is-blue::before{ background:rgba(32,107,196,.45); }

    .validation-kpi-top{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:.5rem;
        margin-bottom:.35rem;
    }

    .validation-kpi-icon{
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

    .validation-meta{
        position:relative;
    }

    .validation-meta-icon{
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

    .validation-req-card{
        transition:box-shadow .18s ease, transform .18s ease, border-color .18s ease;
    }

    .validation-req-card:hover{
        box-shadow:0 14px 28px rgba(15,23,42,.06);
        transform:translateY(-1px);
    }

    .validation-req-card.border-primary{
        border-color:rgba(32,107,196,.32) !important;
        box-shadow:0 10px 24px rgba(32,107,196,.08);
    }

    .validation-req-head{
        position:relative;
    }

    .validation-req-head::before{
        content:"";
        position:absolute;
        left:0;
        top:0;
        bottom:0;
        width:4px;
        background:rgba(15,23,42,.06);
    }

    .validation-req-card.is-approved .validation-req-head::before{
        background:#2fb85c;
    }

    .validation-req-card.is-observed .validation-req-head::before{
        background:#ff922b;
    }

    .validation-req-card.is-rejected .validation-req-head::before{
        background:#d63939;
    }

    .validation-req-card.is-uploaded .validation-req-head::before{
        background:#206bc4;
    }

    .validation-req-card.is-pending .validation-req-head::before{
        background:#c47f17;
    }

    .validation-soft-box-title{
        display:flex;
        align-items:center;
        gap:.4rem;
    }

    .validation-block .btn,
    .validation-manager-card .btn{
        font-weight:600;
    }
</style>


@endpush

@section('content')
@php
    $procedureStatusMap = [
        'draft'     => ['Borrador', 'bg-yellow-lt text-yellow', 'ti-edit'],
        'returned'  => ['Devuelto', 'bg-orange-lt text-orange', 'ti-corner-down-left'],
        'submitted' => ['En verificación', 'bg-blue-lt text-blue', 'ti-shield-search'],
        'in_review' => ['En revisión', 'bg-azure-lt text-azure', 'ti-progress-check'],
        'approved'  => ['Aprobado', 'bg-green-lt text-green', 'ti-circle-check'],
        'rejected'  => ['Rechazado', 'bg-red-lt text-red', 'ti-alert-circle'],
        'closed'    => ['Cerrado', 'bg-secondary-lt text-secondary', 'ti-lock'],
    ];

    $requirementStatusMap = [
        'pending'   => ['Pendiente', 'bg-yellow-lt text-yellow', 'ti-clock-hour-4'],
        'uploaded'  => ['Subido', 'bg-blue-lt text-blue', 'ti-upload'],
        'observed'  => ['Observado', 'bg-orange-lt text-orange', 'ti-eye-exclamation'],
        'approved'  => ['Aprobado', 'bg-green-lt text-green', 'ti-circle-check'],
        'rejected'  => ['Rechazado', 'bg-red-lt text-red', 'ti-alert-octagon'],
    ];

    [$procedureStatusLabel, $procedureStatusClass, $procedureStatusIcon] =
        $procedureStatusMap[$procedure->status] ?? [$procedure->status, 'bg-secondary-lt text-secondary', 'ti-history'];

    $requiredTotal = $requirements->count();
    $approvedCount = $requirements->where('status', 'approved')->count();
    $issueCount    = $requirements->filter(fn($r) => in_array($r->status, ['observed', 'rejected'], true))->count();
    $uploadedCount = $requirements->where('status', 'uploaded')->count();
    $pendingCount  = $requirements->where('status', 'pending')->count();
    $fileMissingCount = $requirements->filter(fn($r) => empty($r->linkedAttachment))->count();

    $canReturn = in_array($procedure->status, ['submitted', 'in_review', 'returned'], true) && $issueCount > 0;

    $currentStage = collect($stages)->firstWhere('stage_key', $procedure->display_stage_key ?? $procedure->current_stage_key);

    $focusRequirement = (int) session('focus_requirement', 0);
    $collapseRequirement = (int) session('collapse_requirement', 0);

    $managerRequirements = collect($managerRequirements ?? []);
    $managerTotal = $managerRequirements->count();
    $managerAttachedCount = $managerRequirements->filter(fn($r) => !empty($r->linkedAttachment))->count();
    $managerReusableAvailableCount = $managerRequirements->filter(fn($r) => empty($r->linkedAttachment) && !empty($r->managerReusable))->count();
    $managerMissingCount = $managerRequirements->filter(fn($r) => empty($r->linkedAttachment) && empty($r->managerReusable))->count();

    $canStart = in_array($procedure->status, ['submitted', 'in_review', 'returned'], true)
        && $requiredTotal > 0
        && $approvedCount === $requiredTotal
        && $issueCount === 0
        && $fileMissingCount === 0
        && $managerTotal === $managerAttachedCount;
@endphp
<div class="validation-shell">
    <div class="validation-page-head">
        <div>
            <div class="page-pretitle">Operación interna</div>
            <h2 class="validation-page-title">Ficha de validación documental</h2>
            <div class="validation-page-sub">
                Opera el expediente completo desde una sola pantalla. El historial y el visor viven en el panel lateral.
            </div>
        </div>
    </div>

    <div class="validation-alerts">
        @if(session('ok'))
            <div class="alert alert-success mb-0">{{ session('ok') }}</div>
        @endif

        @if(session('warning'))
            <div class="alert alert-warning mb-0">{{ session('warning') }}</div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger mb-0">{{ session('error') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger mb-0">
                <div class="validation-alert-title">Corrige lo siguiente:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

  <div class="card validation-summary-card">
    <div class="card-body">
        <div class="validation-summary-grid">
            <div>
                <div class="validation-hero-line">
                    <span class="badge {{ $procedureStatusClass }} validation-status-badge">
                        <i class="ti {{ $procedureStatusIcon }}"></i>
                        {{ $procedureStatusLabel }}
                    </span>

                    <span class="badge bg-indigo-lt text-indigo validation-status-badge">
                        <i class="ti ti-file-description"></i>
                        {{ $procedure->procedure_type_name }}
                    </span>

                    @if($currentStage)
                        <span class="badge bg-azure-lt text-azure validation-status-badge">
                            <i class="ti ti-git-branch"></i>
                            {{ $currentStage->name }}
                        </span>
                    @endif
                </div>

                <h3 class="validation-procedure-title">{{ $procedure->procedure_type_name }}</h3>

                <div class="validation-inline-meta">
                    <div class="validation-inline-item">
                        <span class="validation-inline-label">Proyecto</span>
                        <span>{{ $procedure->project_name }} </span>
                    </div>

                    <div class="validation-inline-item">
                        <span class="validation-inline-label">Folio de sistema</span>
                        <span>{{ $procedure->folio }}</span>
                    </div>

                    <div class="validation-inline-item">
                        <span class="validation-inline-label">Solicitante</span>
                        <span>{{ $procedure->applicant_name ?? '—' }}</span>
                    </div>

                    <div class="validation-inline-item">
                        <span class="validation-inline-label">Fase actual</span>
                        <span>{{ $currentStage->name ?? ($procedure->current_stage_key ?: '—') }}</span>
                    </div>
                </div>

                @if(!empty($procedure->title))
                    <div class="validation-procedure-sub">{{ $procedure->title }}</div>
                @endif

                <div class="validation-kpis">
                    <div class="validation-kpi is-blue">
                        <div class="validation-kpi-top">
                            <div class="validation-kpi-label">Requisitos</div>
                            <span class="validation-kpi-icon"><i class="ti ti-list-check"></i></span>
                        </div>
                        <div class="validation-kpi-value">{{ $requiredTotal }}</div>
                    </div>

                    <div class="validation-kpi is-green">
                        <div class="validation-kpi-top">
                            <div class="validation-kpi-label">Aprobados</div>
                            <span class="validation-kpi-icon"><i class="ti ti-circle-check"></i></span>
                        </div>
                        <div class="validation-kpi-value">{{ $approvedCount }}</div>
                    </div>

                    <div class="validation-kpi is-orange">
                        <div class="validation-kpi-top">
                            <div class="validation-kpi-label">Con incidencia</div>
                            <span class="validation-kpi-icon"><i class="ti ti-alert-triangle"></i></span>
                        </div>
                        <div class="validation-kpi-value">{{ $issueCount }}</div>
                    </div>

                    <div class="validation-kpi is-blue">
                        <div class="validation-kpi-top">
                            <div class="validation-kpi-label">Pendientes / subidos</div>
                            <span class="validation-kpi-icon"><i class="ti ti-upload"></i></span>
                        </div>
                        <div class="validation-kpi-value">{{ $pendingCount + $uploadedCount }}</div>
                    </div>
                </div>
            </div>

            <div>
                <div class="validation-actions">
                    @if($canReturn)
                        <form method="POST"
                              action="{{ route('portal.validation.procedures.return', ['procedure' => $procedure->id]) }}"
                              class="js-confirm-submit"
                              data-confirm-title="¿Devolver trámite?"
                              data-confirm-text="El expediente volverá al solicitante para corrección de requisitos observados o rechazados."
                              data-confirm-button="Sí, devolver"
                              data-cancel-button="Cancelar"
                              data-confirm-icon="warning">
                            @csrf
                            <button type="submit" class="btn btn-warning">
                                <i class="ti ti-corner-down-left me-1"></i>
                                Devolver al solicitante
                            </button>
                        </form>
                    @else
                        <button type="button" class="btn btn-warning" disabled>
                            <i class="ti ti-corner-down-left me-1"></i>
                            Devolver al solicitante
                        </button>
                    @endif

                    @if($canStart)
                        <form method="POST"
                              action="{{ route('portal.validation.procedures.approve', ['procedure' => $procedure->id]) }}"
                              class="js-confirm-submit"
                              data-confirm-title="¿Iniciar trámite?"
                              data-confirm-text="La validación documental quedará concluida y el expediente avanzará a la siguiente fase."
                              data-confirm-button="Sí, iniciar trámite"
                              data-cancel-button="Cancelar"
                              data-confirm-icon="question">
                            @csrf
                            <button type="submit" class="btn btn-success">
                                <i class="ti ti-player-play me-1"></i>
                                Iniciar trámite
                            </button>
                        </form>
                    @else
                        <button type="button" class="btn btn-success" disabled>
                            <i class="ti ti-player-play me-1"></i>
                            Iniciar trámite
                        </button>
                    @endif

                    <div class="validation-soft-hint">
                        El panel lateral ya abre por defecto. Úsalo para timeline y visor sin salir de esta pantalla.
                    </div>
                </div>

                <div class="validation-meta-grid">
                    <div class="validation-meta">
                        <div class="validation-meta-icon"><i class="ti ti-flag-3"></i></div>
                        <div class="validation-meta-label">Estado</div>
                        <div class="validation-meta-value">{{ $procedureStatusLabel }}</div>
                    </div>

                    <div class="validation-meta">
                        <div class="validation-meta-icon"><i class="ti ti-clock-hour-4"></i></div>
                        <div class="validation-meta-label">Última actualización</div>
                        <div class="validation-meta-value">{{ \Illuminate\Support\Carbon::parse($procedure->updated_at)->format('d/m/Y H:i') }}</div>
                    </div>

                    <div class="validation-meta">
                        <div class="validation-meta-icon"><i class="ti ti-link"></i></div>
                        <div class="validation-meta-label">Documentos internos ligados</div>
                        <div class="validation-meta-value">{{ $managerAttachedCount }}/{{ $managerTotal }}</div>
                    </div>

                    <div class="validation-meta">
                        <div class="validation-meta-icon"><i class="ti ti-stack-2"></i></div>
                        <div class="validation-meta-label">Reusable disponible</div>
                        <div class="validation-meta-value">{{ $managerReusableAvailableCount }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

    <div class="card validation-stage-rail">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-3">
                <div>
                    <h3 class="validation-section-title">Ruta del trámite</h3>
                    <div class="validation-section-subtitle">Etapas ordenadas del expediente operativo.</div>
                </div>

                <button type="button" class="btn btn-outline-secondary btn-sm" data-drawer-toggle>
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
                <div class="text-secondary">Este trámite no tiene fases configuradas.</div>
            @endif
        </div>
    </div>

    <div class="validation-content">
        <div class="card validation-block">
            <div class="card-header">
                <div>
                    <h3 class="validation-section-title">Checklist documental</h3>
                    <div class="validation-section-subtitle">
                        Valida cada documento, registra observaciones o rechazo y revisa archivos sin abrir nuevas pestañas.
                    </div>
                </div>
            </div>

            <div class="card-body">
                @if(count($requirements))
                    <div class="d-flex flex-column gap-3">
                        @foreach($requirements as $req)
       @php
    [$reqLabel, $reqClass, $reqIcon] = $requirementStatusMap[$req->status] ?? [$req->status, 'bg-secondary-lt text-secondary', 'ti-history'];
    $hasFile = !empty($req->linkedAttachment);
    $isFocused = $focusRequirement === (int) $req->id;
    $linkedAttachmentId = (int) ($req->linkedAttachment->attachment_id ?? $req->linkedAttachment->id ?? 0);

    $reqStateClass = match($req->status) {
        'approved' => 'is-approved',
        'observed' => 'is-observed',
        'rejected' => 'is-rejected',
        'uploaded' => 'is-uploaded',
        default    => 'is-pending',
    };
@endphp

                         <div id="requirement-card-{{ $req->id }}" class="validation-req-card {{ $reqStateClass }} {{ $isFocused ? 'border-primary' : '' }}">
                                <div class="validation-req-head">
                                    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                        <div class="flex-grow-1">
                                           <div class="d-flex flex-wrap align-items-center gap-2">
    <div class="validation-req-title">{{ $req->name }}</div>

    <span class="badge {{ $reqClass }} validation-status-badge">
        <i class="ti {{ $reqIcon }}"></i>
        {{ $reqLabel }}
    </span>

    <span class="badge bg-azure-lt text-azure validation-status-badge">
        <i class="ti ti-layers-linked"></i>
        Reusable: {{ $req->reusable_level }}
    </span>

    @if($hasFile)
        <span class="badge bg-indigo-lt text-indigo validation-status-badge">
            <i class="ti ti-paperclip"></i>
            Con archivo
        </span>
    @else
        <span class="badge bg-warning-lt text-warning validation-status-badge">
            <i class="ti ti-file-alert"></i>
            Sin archivo
        </span>
    @endif

    @if($req->status === 'approved')
        <span class="badge bg-green-lt text-green validation-status-badge">
            <i class="ti ti-shield-check"></i>
            Documento validado
        </span>
    @endif
</div>

                                            <div class="validation-req-code">{{ $req->code }}</div>

                                            @if($req->description)
                                                <div class="validation-req-text">{{ $req->description }}</div>
                                            @endif

                                            @if($req->observation)
                                                <div class="validation-observation">
                                                    <div class="validation-observation-label">Observación actual</div>
                                                    <div class="validation-observation-text">{{ $req->observation }}</div>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            @if($hasFile && $linkedAttachmentId > 0)
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary doc-open-btn"
                                        data-open-doc
                                        data-doc-url="{{ route('portal.attachments.view', ['attachment' => $linkedAttachmentId]) }}"
                                        data-doc-title="{{ $req->linkedAttachment->file_name }}">
                                    Ver documento
                                </button>
                            @endif

                                         <button class="btn btn-sm btn-outline-secondary"
        type="button"
        onclick="const el=document.getElementById('requirement-body-{{ $req->id }}'); if(el){ el.classList.toggle('d-none'); }">
    Detalle
</button>
                                        </div>
                                    </div>
                                </div>

                            <div id="requirement-body-{{ $req->id }}">
                                    <div class="validation-req-body">
                                        @if($hasFile)
                                            <div class="mb-3">
                                                <div class="validation-soft-box">
                                                    <div class="validation-soft-box-title">Archivo actual</div>
                                                    <div class="validation-file-name">{{ $req->linkedAttachment->file_name }}</div>
                                                    <div class="validation-file-meta">
                                                        Subido:
                                                        {{ \Illuminate\Support\Carbon::parse($req->linkedAttachment->created_at)->format('d/m/Y H:i') }}
                                                        @if(!empty($req->linkedAttachment->uploaded_by_name))
                                                            · por {{ $req->linkedAttachment->uploaded_by_name }}
                                                        @endif
                                                    </div>

                                                    <div class="mt-3 d-flex gap-2 flex-wrap">
    @if($linkedAttachmentId > 0)
        <button type="button"
                class="btn btn-sm btn-outline-primary"
                data-open-doc
                data-doc-url="{{ route('portal.attachments.view', ['attachment' => $linkedAttachmentId]) }}"
                data-doc-title="{{ $req->linkedAttachment->file_name }}">
            Ver
        </button>

        <a href="{{ route('portal.attachments.download', ['attachment' => $linkedAttachmentId]) }}"
           class="btn btn-sm btn-primary">
            Descargar
        </a>
    @endif

    @if($req->status !== 'approved')
        <form method="POST"
              action="{{ route('portal.validation.requirements.approve', ['requirement' => $req->id]) }}"
              class="js-requirement-action-form">
            @csrf
            <input type="hidden" name="focus_requirement" value="{{ $req->id }}">
          
            <button type="submit" class="btn btn-sm btn-success">
                Aprobar documento
            </button>
        </form>
    @endif
</div>
                                                </div>
                                            </div>
                                        @else
                                            <div class="validation-empty-note mb-3">Sin archivo ligado.</div>
                                        @endif

                                        @if($req->status !== 'approved')
                                            <div class="row g-3">
                                                <div class="col-lg-6">
                                                  <form method="POST"
      action="{{ route('portal.validation.requirements.observe', ['requirement' => $req->id]) }}"
      class="validation-soft-box js-requirement-action-form">
                                                        @csrf
                                                       
                                                        <input type="hidden" name="focus_requirement" value="{{ $req->id }}">

                                                        <div class="validation-soft-box-title">Observar requisito</div>
                                                        <textarea name="observation"
                                                                  rows="4"
                                                                  class="form-control"
                                                                  placeholder="Describe la corrección necesaria..."
                                                                  required></textarea>
                                                        <div class="text-end mt-3">
                                                            <button type="submit" class="btn btn-warning btn-sm">Guardar observación</button>
                                                        </div>
                                                    </form>
                                                </div>

                                                <div class="col-lg-6">
                                                  <form method="POST"
      action="{{ route('portal.validation.requirements.reject', ['requirement' => $req->id]) }}"
      class="validation-soft-box js-requirement-action-form">
                                                        @csrf
                                                      
                                                        <input type="hidden" name="focus_requirement" value="{{ $req->id }}">

                                                        <div class="validation-soft-box-title">Rechazar requisito</div>
                                                        <textarea name="observation"
                                                                  rows="4"
                                                                  class="form-control"
                                                                  placeholder="Indica el motivo del rechazo..."
                                                                  required></textarea>
                                                        <div class="text-end mt-3">
                                                            <button type="submit" class="btn btn-danger btn-sm">Rechazar requisito</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-secondary">Este trámite no tiene requisitos configurados.</div>
                @endif
            </div>
        </div>

        @if($managerRequirements->count())
            <div class="card validation-manager-card">
                <div class="card-header">
                    <div class="w-100 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h3 class="validation-section-title">Documentos internos del gestor</h3>
                            <div class="validation-section-subtitle">
                                Estos archivos se ligan al trámite sin depender del solicitante.
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge bg-green-lt text-green">Adjuntos: {{ $managerAttachedCount }}/{{ $managerTotal }}</span>
                            <span class="badge bg-azure-lt text-azure">Reusable disponible: {{ $managerReusableAvailableCount }}</span>
                            <span class="badge bg-warning-lt text-warning">Falta cargar: {{ $managerMissingCount }}</span>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <div class="d-flex flex-column gap-3">
                        @foreach($managerRequirements as $req)
                          @php
    $hasLinked = !empty($req->linkedAttachment);
    $hasReusable = !empty($req->managerReusable);
    $linkedAttachmentId = (int) ($req->linkedAttachment->attachment_id ?? $req->linkedAttachment->id ?? 0);
    $managerReusableAttachmentId = (int) ($req->managerReusable->attachment_id ?? 0);
@endphp

                            <div class="validation-req-card">
                                <div class="validation-req-body">
                                    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-3">
                                        <div class="flex-grow-1">
                                            <div class="d-flex flex-wrap align-items-center gap-2">
                                                <div class="validation-req-title">{{ $req->name }}</div>

                                                @if($hasLinked)
                                                    <span class="badge bg-green-lt text-green">Adjunto al trámite</span>
                                                @elseif($hasReusable)
                                                    <span class="badge bg-azure-lt text-azure">Reusable disponible</span>
                                                @else
                                                    <span class="badge bg-warning-lt text-warning">Falta cargar reusable</span>
                                                @endif

                                                <span class="badge bg-secondary-lt text-secondary">Gestor</span>
                                            </div>

                                            <div class="validation-req-code">{{ $req->code }}</div>

                                            @if($req->description)
                                                <div class="validation-req-text">{{ $req->description }}</div>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-lg-6">
                                            <div class="validation-soft-box">
                                                <div class="validation-soft-box-title">Adjunto actual en este trámite</div>

                                                @if($hasLinked)
                                                    <div class="validation-file-name">{{ $req->linkedAttachment->file_name }}</div>
                                                    <div class="validation-file-meta">
                                                        Ligado:
                                                        {{ \Illuminate\Support\Carbon::parse($req->linkedAttachment->created_at)->format('d/m/Y H:i') }}
                                                        @if(!empty($req->linkedAttachment->uploaded_by_name))
                                                            · por {{ $req->linkedAttachment->uploaded_by_name }}
                                                        @endif
                                                    </div>

                                                    <div class="mt-3 d-flex gap-2 flex-wrap">
                                                      <button type="button"
        class="btn btn-sm btn-outline-primary"
        data-open-doc
        data-doc-url="{{ route('portal.attachments.view', ['attachment' => $linkedAttachmentId]) }}"
        data-doc-title="{{ $req->linkedAttachment->file_name }}">
    Ver adjunto
</button>

<a href="{{ route('portal.attachments.download', ['attachment' => $linkedAttachmentId]) }}"
   class="btn btn-sm btn-primary">
    Descargar
</a>
                                                    </div>
                                                @else
                                                    <div class="validation-empty-note">Aún no está ligado a este trámite.</div>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="col-lg-6">
                                            <div class="validation-soft-box">
                                                <div class="validation-soft-box-title">Reusable del gestor</div>

                                                @if($hasReusable)
                                                    <div class="validation-file-name">{{ $req->managerReusable->file_name }}</div>
                                                    <div class="validation-file-meta">
                                                        Disponible desde:
                                                        {{ \Illuminate\Support\Carbon::parse($req->managerReusable->created_at)->format('d/m/Y H:i') }}
                                                    </div>

                                                    <div class="mt-3 d-flex gap-2 flex-wrap">
                                                       <button type="button"
        class="btn btn-sm btn-outline-primary"
        data-open-doc
        data-doc-url="{{ route('portal.attachments.view', ['attachment' => $managerReusableAttachmentId]) }}"
        data-doc-title="{{ $req->managerReusable->file_name }}">
    Ver reusable
</button>

                                                        @if(!$hasLinked)
                                                            <form method="POST"
                                                                  action="{{ route('portal.validation.manager-attach', ['procedureRequirement' => $req->id]) }}">
                                                                @csrf
                                                             
                                                                <input type="hidden" name="focus_requirement" value="{{ $req->id }}">
                                                                <button type="submit" class="btn btn-sm btn-success">
                                                                    Adjuntar reusable al trámite
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                @else
                                                    <div class="validation-empty-note mb-2">No hay reusable activo para este documento.</div>
                                                @endif

                                                <hr class="my-3">

                                                <form method="POST"
                                                      action="{{ route('portal.validation.manager-upload', ['procedureRequirement' => $req->id]) }}"
                                                      enctype="multipart/form-data">
                                                    @csrf
                                                   
                                                    <input type="hidden" name="focus_requirement" value="{{ $req->id }}">

                                                    <label class="form-label small text-secondary">
                                                        {{ $hasReusable ? 'Reemplazar reusable y adjuntar' : 'Subir reusable y adjuntar' }}
                                                    </label>

                                                    <div class="input-group">
                                                        <input type="file"
                                                               name="file"
                                                               class="form-control"
                                                               accept=".pdf,.jpg,.jpeg,.png"
                                                               required>
                                                        <button type="submit" class="btn btn-primary">
                                                            {{ $hasReusable ? 'Reemplazar y adjuntar' : 'Subir y adjuntar' }}
                                                        </button>
                                                    </div>

                                                    <div class="form-hint mt-2">
                                                        Este archivo se guarda en tus reutilizables y además se adjunta automáticamente al trámite.
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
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
            <div class="portal-drawer-sub">{{ $procedure->folio }} · {{ $procedure->project_code }}</div>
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
    const focusRequirement = @json($focusRequirement ?? 0);

    if (!focusRequirement) return;

    const card = document.getElementById('requirement-card-' + focusRequirement);
    if (card) {
        setTimeout(() => {
            card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 120);
    }
});
</script>
@endpush
