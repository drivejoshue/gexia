@extends('layouts.applicant')

@section('title', 'Expediente del trámite')
@section('page_kicker', 'Expediente del trámite')
@section('page_title', $procedure->folio ?? 'Detalle del trámite')

@php
    $requirements = collect($requirements ?? [])
        ->filter(fn ($r) => ($r->requested_from ?? 'applicant') === 'applicant')
        ->values();

    $requiredApplicantRequirements = $requirements->filter(function ($r) {
        return (int) ($r->is_required ?? 1) === 1
            && (int) ($r->blocks_applicant_submission ?? 1) === 1;
    })->values();

    $timelineItems = collect($timeline ?? $history ?? [])->values();

    $procedureStatusMap = [
        'draft'     => ['Borrador', 'soft-badge-amber', 'ti-edit'],
        'returned'  => ['Devuelto para corrección', 'soft-badge-amber', 'ti-corner-down-left'],
        'submitted' => ['En verificación', 'soft-badge-blue', 'ti-send'],
        'in_review' => ['En proceso', 'soft-badge-blue', 'ti-loader-2'],
        'approved'  => ['Aprobado', 'soft-badge-green', 'ti-circle-check'],
        'rejected'  => ['Rechazado', 'soft-badge-red', 'ti-alert-circle'],
        'completed' => ['Completado', 'soft-badge-green', 'ti-rosette-discount-check'],
        'closed'    => ['Cerrado', 'soft-badge-gray', 'ti-lock'],
    ];

    $requirementStatusMap = [
        'pending'   => ['Pendiente', 'soft-badge-amber', 'ti-clock'],
        'uploaded'  => ['Subido', 'soft-badge-blue', 'ti-upload'],
        'observed'  => ['Observado', 'soft-badge-amber', 'ti-eye-exclamation'],
        'approved'  => ['Aprobado', 'soft-badge-green', 'ti-circle-check'],
        'rejected'  => ['Rechazado', 'soft-badge-red', 'ti-alert-circle'],
    ];

    [$procedureStatusLabel, $procedureStatusClass, $procedureStatusIcon] =
        $procedureStatusMap[$procedure->status] ?? [$procedure->status, 'soft-badge-gray', 'ti-history'];

    $currentStage = collect($stages ?? [])->firstWhere('stage_key', $procedure->current_stage_key);

    $canCorrect = $procedure->status === 'returned';

    $observedCount = $requiredApplicantRequirements->filter(fn ($r) => $r->status === 'observed')->count();
    $rejectedCount = $requiredApplicantRequirements->filter(fn ($r) => $r->status === 'rejected')->count();
    $issueCount = $observedCount + $rejectedCount;

    $missingCount = $requiredApplicantRequirements->filter(function ($r) {
        $hasFile = !empty($r->linkedAttachment) || collect($r->reusableDocs ?? [])->count() > 0;
        return !$hasFile;
    })->count();

    $canResubmit = $canCorrect
        && $requiredApplicantRequirements->count() > 0
        && $issueCount === 0
        && $missingCount === 0;

    $summaryUploadCount = (int) ($summary['upload_count'] ?? 0);
    $summaryReuseCount = (int) ($summary['reused_count'] ?? 0);
    $summaryMoves = $timelineItems->count();

    $activeStageLabel = $currentStage->name ?? ($procedure->current_stage_key ?: '—');

    $whoHasBall = match ($procedure->status) {
        'draft' => 'Solicitante',
        'returned' => 'Solicitante',
        'submitted', 'in_review' => 'Gestor / sistema',
        'approved', 'completed', 'closed' => 'Sistema',
        default => 'Sistema',
    };

    $whatHappensNow = match ($procedure->status) {
        'draft' => 'Carga documental inicial.',
        'returned' => 'Corrección y resubida de documentos observados.',
        'submitted' => 'Validación del expediente por parte del gestor.',
        'in_review' => 'El expediente sigue avanzando por sus fases internas.',
        'approved' => 'El trámite fue aprobado y conserva trazabilidad documental.',
        'completed' => 'El trámite terminó su flujo operativo.',
        'closed' => 'El expediente está cerrado.',
        default => 'Seguimiento del expediente.',
    };

    $userActionText = match ($procedure->status) {
        'draft' => 'Completar documentos y enviar',
        'returned' => 'Corregir documentos y reenviar',
        'submitted', 'in_review', 'approved', 'completed', 'closed' => 'Consultar expediente y documentos',
        default => 'Consultar expediente',
    };
@endphp

@php
    $stageLabelMap = [
        'request_submission' => 'Solicitud del proyecto',
        'requirements_upload' => 'Carga de requisitos',
        'manager_validation' => 'Validación del gestor',
        'biologist_review' => 'Dictamen / revisión técnica',
        'filing_and_payment' => 'Presentación, orden de pago y acuse',
        'publications' => 'Publicaciones y acuse de entrega',
        'resolution_upload' => 'Resolutivo',
        'registry_closure' => 'Cierre de registro',
    ];

    $activeStageLabel = $currentStage->name
        ?? ($stageLabelMap[$procedure->current_stage_key ?? ''] ?? ($procedure->current_stage_key ?: '—'));
@endphp

@section('header_actions')
    <a href="{{ route('applicant.procedures.in_progress') }}" class="btn btn-outline-primary">
        <i class="ti ti-briefcase me-1"></i>
        En trámite
    </a>

    <a href="{{ route('applicant.procedures.mine') }}" class="btn btn-outline-secondary">
        <i class="ti ti-file-text me-1"></i>
        Mis trámites
    </a>

    <button type="button" class="btn btn-primary" data-applicant-drawer-toggle>
        <i class="ti ti-layout-sidebar-right-expand me-1"></i>
        Actividad / visor
    </button>
@endsection

@push('styles')
<style>
    .applicant-show-shell{
        position: relative;
    }

    .applicant-show-grid{
        display:grid;
        grid-template-columns: minmax(0, 1.35fr) minmax(320px, .85fr);
        gap: 1rem;
    }

    @media (max-width: 1199.98px){
        .applicant-show-grid{
            grid-template-columns: 1fr;
        }
    }

    .app-exp-hero{
        border-radius: 22px;
        overflow: hidden;
        background:
            radial-gradient(circle at top right, rgba(91,143,185,.18), transparent 25%),
            linear-gradient(180deg, rgba(255,255,255,.96), rgba(245,249,253,.96));
        border: 1px solid rgba(31,78,121,.08);
    }

    .app-exp-hero .hero-sub{
        color: var(--inst-muted);
        max-width: 920px;
    }

    .app-exp-stage-rail{
        display:grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: .75rem;
    }

    .workflow-pill{
        border: 1px solid rgba(31,78,121,.10);
        border-radius: 16px;
        background: rgba(255,255,255,.92);
        padding: .95rem;
        min-height: 94px;
    }

    .workflow-pill.is-completed{
        background: rgba(46,125,50,.08);
        border-color: rgba(46,125,50,.20);
    }

    .workflow-pill.is-current{
        background: rgba(31,78,121,.08);
        border-color: rgba(31,78,121,.18);
        box-shadow: 0 10px 24px rgba(19,44,76,.05);
    }

    .workflow-pill-name{
        font-weight: 700;
        color: var(--inst-primary-dark);
        line-height: 1.2;
    }

    .workflow-pill-key{
        font-size: .75rem;
        color: var(--inst-muted);
        margin-top: .2rem;
    }

    .workflow-pill-state{
        margin-top: .55rem;
        font-size: .78rem;
        font-weight: 600;
        color: var(--inst-primary);
    }

    .exp-mini-panel{
        border-radius: 18px;
        border: 1px solid rgba(31,78,121,.08);
        background: rgba(255,255,255,.9);
        padding: 1rem;
        height: 100%;
    }

    .exp-mini-panel .k{
        font-size: .75rem;
        color: var(--inst-muted);
        margin-bottom: .2rem;
    }

    .exp-mini-panel .v{
        font-weight: 700;
        color: var(--inst-primary-dark);
    }

    .show-req-item{
        border: 1px solid rgba(31,78,121,.10);
        border-radius: 16px;
        background: rgba(255,255,255,.95);
    }

    .show-req-item > summary{
        list-style: none;
        cursor: pointer;
        padding: 1rem;
    }

    .show-req-item > summary::-webkit-details-marker{
        display: none;
    }

    .show-req-item-body{
        padding: 0 1rem 1rem 1rem;
    }

    .show-req-arrow{
        width: 2rem;
        height: 2rem;
        border-radius: 999px;
        border: 1px solid rgba(31,78,121,.12);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #fff;
        color: var(--inst-primary);
        transition: transform .18s ease;
    }

    .show-req-item[open] .show-req-arrow{
        transform: rotate(180deg);
    }

    .req-muted-box{
        border: 1px solid rgba(31,78,121,.08);
        border-radius: 14px;
        background: rgba(255,255,255,.82);
        padding: .9rem;
    }

    .applicant-drawer-backdrop{
        position: fixed;
        inset: 0;
        background: rgba(15, 28, 46, .35);
        opacity: 0;
        pointer-events: none;
        transition: .2s ease;
        z-index: 1040;
    }

    .applicant-drawer{
        position: fixed;
        top: 0;
        right: 0;
        height: 100vh;
        width: min(520px, 100vw);
        background: #f8fbfe;
        border-left: 1px solid rgba(31,78,121,.10);
        box-shadow: -8px 0 30px rgba(19,44,76,.14);
        transform: translateX(100%);
        transition: transform .22s ease;
        z-index: 1050;
        display: flex;
        flex-direction: column;
    }

    .applicant-drawer.is-open{
        transform: translateX(0);
    }

    .applicant-drawer-backdrop.is-open{
        opacity: 1;
        pointer-events: auto;
    }

    .applicant-drawer-head{
        display:flex;
        justify-content:space-between;
        align-items:flex-start;
        gap:1rem;
        padding:1rem 1rem .85rem 1rem;
        border-bottom:1px solid rgba(31,78,121,.08);
        background:rgba(255,255,255,.92);
    }

    .applicant-drawer-title{
        font-weight:700;
        color:var(--inst-primary-dark);
    }

    .applicant-drawer-sub{
        font-size:.82rem;
        color:var(--inst-muted);
    }

    .applicant-drawer-tabs{
        padding:.9rem 1rem .65rem 1rem;
        border-bottom:1px solid rgba(31,78,121,.06);
        background:rgba(255,255,255,.72);
    }

    .applicant-drawer-body{
        flex:1;
        overflow:auto;
        padding:1rem;
    }

    .applicant-tab-panel{
        display:none;
    }

    .applicant-tab-panel.is-active{
        display:block;
    }

    .workspace-viewer-toolbar{
        display:flex;
        justify-content:space-between;
        align-items:flex-start;
        gap:1rem;
        margin-bottom:1rem;
    }

    .workspace-viewer-title{
        font-weight:700;
        color:var(--inst-primary-dark);
    }

    .workspace-viewer-sub{
        font-size:.82rem;
        color:var(--inst-muted);
    }

    .portal-viewer-empty{
        border:1px dashed rgba(31,78,121,.18);
        border-radius:16px;
        background:rgba(255,255,255,.82);
        padding:1.25rem;
        color:var(--inst-muted);
    }

    .applicant-viewer-frame{
        width:100%;
        min-height:72vh;
        border:1px solid rgba(31,78,121,.10);
        border-radius:16px;
        background:#fff;
    }
</style>
<style>
    .app-stage-workspace{
        display:grid;
        grid-template-columns:minmax(0,1.1fr) minmax(320px,.9fr);
        gap:1rem;
    }

    @media (max-width: 1199.98px){
        .app-stage-workspace{
            grid-template-columns:1fr;
        }
    }

    .app-stage-detail{
        border:1px solid rgba(31,78,121,.10);
        border-radius:18px;
        background:rgba(255,255,255,.96);
        padding:1rem;
        min-height:100%;
    }

    .app-stage-detail-head{
        display:flex;
        justify-content:space-between;
        align-items:flex-start;
        gap:1rem;
        flex-wrap:wrap;
        margin-bottom:1rem;
    }

    .app-stage-detail-title{
        font-size:1.02rem;
        font-weight:700;
        color:var(--inst-primary-dark);
        line-height:1.2;
    }

    .app-stage-detail-sub{
        font-size:.82rem;
        color:var(--inst-muted);
        margin-top:.2rem;
    }

    .app-stage-meta-grid{
        display:grid;
        grid-template-columns:repeat(2,minmax(0,1fr));
        gap:.75rem;
        margin-bottom:1rem;
    }

    @media (max-width: 575.98px){
        .app-stage-meta-grid{
            grid-template-columns:1fr;
        }
    }

    .app-stage-meta{
        border:1px solid rgba(31,78,121,.08);
        border-radius:14px;
        background:rgba(255,255,255,.90);
        padding:.85rem;
    }

    .app-stage-meta .k{
        font-size:.73rem;
        color:var(--inst-muted);
        margin-bottom:.2rem;
    }

    .app-stage-meta .v{
        font-weight:700;
        color:var(--inst-primary-dark);
        line-height:1.25;
    }

    .app-stage-doc-list{
        display:flex;
        flex-direction:column;
        gap:.75rem;
    }

    .app-stage-doc{
        border:1px solid rgba(31,78,121,.10);
        border-radius:14px;
        background:rgba(255,255,255,.92);
        padding:.9rem;
    }

    .app-stage-doc-title{
        font-weight:700;
        color:var(--inst-primary-dark);
        line-height:1.2;
    }

    .app-stage-doc-sub{
        color:var(--inst-muted);
        font-size:.8rem;
        margin-top:.18rem;
    }

    .app-stage-doc-meta{
        color:var(--inst-muted);
        font-size:.8rem;
        margin-top:.28rem;
    }

    .app-stage-note{
        border:1px solid rgba(31,78,121,.08);
        border-radius:14px;
        background:rgba(248,251,254,.95);
        padding:.9rem;
        color:var(--inst-primary-dark);
        line-height:1.45;
    }

    .workflow-pill{
        cursor:pointer;
    }

    .workflow-pill[data-stage-target]{
        transition:.18s ease;
    }

    .workflow-pill[data-stage-target]:hover{
        transform:translateY(-1px);
        box-shadow:0 10px 24px rgba(19,44,76,.06);
    }

    .workflow-pill.is-selected{
        outline:2px solid rgba(31,78,121,.18);
        box-shadow:0 12px 26px rgba(19,44,76,.08);
    }

    .app-stage-panel{
        display:none;
    }

    .app-stage-panel.is-active{
        display:block;
    }
</style>
<style>
    .app-show-actions{
        display:flex;
        flex-wrap:wrap;
        gap:.5rem;
        margin-top:1rem;
    }

    .app-show-actions .btn{
        min-width:auto;
        padding:.7rem .9rem;
        border-radius:14px;
    }

    .app-show-actions .btn-square{
        width:44px;
        height:44px;
        padding:0;
        display:inline-flex;
        align-items:center;
        justify-content:center;
    }

    .app-hero-metrics{
        display:grid;
        grid-template-columns:repeat(3, minmax(0, 1fr));
        gap:.75rem;
    }

    @media (max-width: 767.98px){
        .app-hero-metrics{
            grid-template-columns:repeat(2, minmax(0, 1fr));
        }
    }

    .app-hero-metric{
        border:1px solid rgba(31,78,121,.08);
        border-radius:16px;
        background:rgba(255,255,255,.88);
        padding:.85rem .9rem;
    }

    .app-hero-metric .k{
        font-size:.72rem;
        color:var(--inst-muted);
        margin-bottom:.18rem;
    }

    .app-hero-metric .v{
        font-weight:700;
        color:var(--inst-primary-dark);
        line-height:1.2;
        font-size:1rem;
    }

    .app-stage-rail-inline{
        display:flex;
        gap:.75rem;
        overflow-x:auto;
        padding-bottom:.35rem;
        scroll-behavior:smooth;
    }

    .app-stage-rail-inline::-webkit-scrollbar{
        height:8px;
    }

    .app-stage-rail-inline::-webkit-scrollbar-thumb{
        background:rgba(31,78,121,.18);
        border-radius:999px;
    }

    .workflow-pill{
        flex:0 0 230px;
        min-height:auto;
        cursor:pointer;
        transition:.18s ease;
    }

    .workflow-pill:hover{
        transform:translateY(-1px);
        box-shadow:0 10px 24px rgba(19,44,76,.06);
    }

    .workflow-pill.is-selected{
        outline:2px solid rgba(31,78,121,.16);
        box-shadow:0 12px 26px rgba(19,44,76,.08);
    }

    .workflow-pill-key{
        min-height:2.2em;
    }

    .app-stage-detail-compact{
        border:1px solid rgba(31,78,121,.10);
        border-radius:18px;
        background:rgba(255,255,255,.96);
        padding:1rem;
        margin-top:1rem;
    }

    .app-stage-detail-compact .app-stage-panel{
        display:none;
    }

    .app-stage-detail-compact .app-stage-panel.is-active{
        display:block;
    }

    .app-stage-detail-head{
        display:flex;
        justify-content:space-between;
        align-items:flex-start;
        gap:1rem;
        flex-wrap:wrap;
        margin-bottom:.85rem;
    }

    .app-stage-detail-title{
        font-size:1rem;
        font-weight:700;
        color:var(--inst-primary-dark);
        line-height:1.2;
    }

    .app-stage-detail-sub{
        color:var(--inst-muted);
        font-size:.82rem;
        margin-top:.18rem;
    }

    .app-stage-meta-grid{
        display:grid;
        grid-template-columns:repeat(4, minmax(0, 1fr));
        gap:.65rem;
        margin-bottom:.9rem;
    }

    @media (max-width: 991.98px){
        .app-stage-meta-grid{
            grid-template-columns:repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px){
        .app-stage-meta-grid{
            grid-template-columns:1fr;
        }
    }

    .app-stage-meta{
        border:1px solid rgba(31,78,121,.08);
        border-radius:14px;
        background:rgba(255,255,255,.90);
        padding:.72rem .8rem;
    }

    .app-stage-meta .k{
        font-size:.72rem;
        color:var(--inst-muted);
        margin-bottom:.16rem;
    }

    .app-stage-meta .v{
        font-weight:700;
        color:var(--inst-primary-dark);
        line-height:1.25;
        font-size:.95rem;
    }

    .app-stage-doc-list{
        display:flex;
        flex-direction:column;
        gap:.65rem;
        max-height:340px;
        overflow:auto;
        padding-right:.15rem;
    }

    .app-stage-doc{
        border:1px solid rgba(31,78,121,.10);
        border-radius:14px;
        background:rgba(255,255,255,.92);
        padding:.8rem;
    }

    .app-stage-doc-title{
        font-weight:700;
        color:var(--inst-primary-dark);
        line-height:1.2;
        font-size:.95rem;
    }

    .app-stage-doc-sub,
    .app-stage-doc-meta{
        color:var(--inst-muted);
        font-size:.8rem;
    }

    .app-stage-doc-meta{
        margin-top:.22rem;
    }

    .app-stage-doc-actions{
        display:flex;
        gap:.45rem;
        flex-wrap:wrap;
        margin-top:.6rem;
    }

    .app-stage-note{
        border:1px solid rgba(31,78,121,.08);
        border-radius:14px;
        background:rgba(248,251,254,.95);
        padding:.8rem;
        color:var(--inst-primary-dark);
        line-height:1.4;
        font-size:.9rem;
    }

    .app-stage-comments{
        margin-top:.9rem;
        display:flex;
        flex-direction:column;
        gap:.55rem;
        max-height:180px;
        overflow:auto;
    }
</style>
@endpush

@section('content')
<div class="applicant-show-shell">
    <div class="card app-exp-hero border-0 mb-4">
        <div class="card-body p-4 p-xl-5">
            <div class="row g-4 align-items-start">
               <div class="col-xl-8">
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <span class="soft-badge {{ $procedureStatusClass }}">
            <i class="ti {{ $procedureStatusIcon }}"></i>
            {{ $procedureStatusLabel }}
        </span>

        <span class="soft-badge soft-badge-blue">
            <i class="ti ti-file-description"></i>
            {{ $procedure->procedure_type_name }}
        </span>

        <span class="soft-badge soft-badge-gray">
            <i class="ti ti-git-branch"></i>
            {{ $activeStageLabel }}
        </span>
    </div>

    <h1 class="mb-2" style="font-size:1.45rem; color:var(--inst-primary-dark);">
        {{ $procedure->project_name }}
    </h1>

    <div class="hero-sub">
        <b>{{ $procedure->procedure_type_name }}</b>
    </div>

   

    @if(!empty($procedure->title))
        <div class="hero-sub mt-3">
            {{ $procedure->title }}
        </div>
    @endif
 <div class="hero-sub mt-1">
        Clave de sistema del trámite: <b>{{ $procedure->folio }}</b>
        · Proyecto sistema: <b>{{ $procedure->project_code }}</b>
    </div>
    <div class="app-show-actions">
    @if($canCorrect)
        <a href="{{ route('applicant.projects.requirements', [
            'project' => $procedure->project_id,
            'open_procedure' => $procedure->id,
        ]) }}" class="btn btn-primary">
            <i class="ti ti-upload me-1"></i>
            Corregir
        </a>
    @endif

    <a href="{{ route('applicant.projects.requirements', [
        'project' => $procedure->project_id,
        'open_procedure' => $procedure->id,
    ]) }}" class="btn btn-outline-primary">
        <i class="ti ti-edit me-1"></i>
        Carga documental
    </a>

    <a href="{{ route('applicant.procedures.in_progress', ['focus' => $procedure->id]) }}"
       class="btn btn-outline-secondary">
        <i class="ti ti-list-details me-1"></i>
        Bandeja
    </a>

    <button type="button"
            class="btn btn-primary btn-square"
            data-applicant-drawer-toggle
            title="Actividad y visor"
            aria-label="Actividad y visor">
        <i class="ti ti-layout-sidebar-right-expand"></i>
    </button>
</div>

    @if($canCorrect)
        <div class="alert alert-warning mt-4 mb-0">
            <div class="fw-semibold mb-1">Trámite devuelto para corrección</div>
            <div class="small">
                Revisa los requisitos observados o rechazados, corrige los documentos necesarios y vuelve a enviar el expediente cuando ya no existan incidencias ni faltantes.
            </div>

            @if($canResubmit)
                <form method="POST"
                      action="{{ route('applicant.procedures.resubmit', ['procedure' => $procedure->id]) }}"
                      onsubmit="return confirm('¿Reenviar trámite corregido al gestor?');"
                      class="mt-3">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="ti ti-send me-1"></i>
                        Reenviar trámite
                    </button>
                </form>
            @else
                <div class="small mt-2">
                    Todavía no se puede reenviar porque siguen existiendo observaciones, rechazos o archivos pendientes.
                </div>
            @endif
        </div>
    @endif
</div>

                <div class="col-xl-4">
    <div class="app-hero-metrics">
        <div class="app-hero-metric">
            <div class="k">Requisitos</div>
            <div class="v">{{ $summary['required_total'] ?? 0 }}</div>
        </div>

        <div class="app-hero-metric">
            <div class="k">Completos</div>
            <div class="v">{{ $summary['completed_total'] ?? 0 }}</div>
        </div>

        <div class="app-hero-metric">
            <div class="k">Faltantes</div>
            <div class="v">{{ $summary['missing_total'] ?? 0 }}</div>
        </div>

        <div class="app-hero-metric">
            <div class="k">Incidencias</div>
            <div class="v">{{ $issueCount }}</div>
        </div>

        <div class="app-hero-metric">
            <div class="k">Cargas / reuse</div>
            <div class="v">{{ $summaryUploadCount + $summaryReuseCount }}</div>
        </div>

        <div class="app-hero-metric">
            <div class="k">Movimientos</div>
            <div class="v">{{ $summaryMoves }}</div>
        </div>
    </div>
</div>
            </div>
        </div>
    </div>

    <div class="applicant-show-grid">
        <div class="d-flex flex-column gap-3">
            <div class="card card-soft border-0">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-3">
                        <div>
                            <h3 class="section-title mb-1">Situación actual del expediente</h3>
                            <div class="text-secondary small">
                                Vista ejecutiva del trámite para saber quién tiene la acción y qué sigue.
                            </div>
                        </div>

                        <span class="soft-badge soft-badge-blue">
                            <i class="ti ti-pulse"></i>
                            En seguimiento
                        </span>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6 col-xl-3">
                            <div class="exp-mini-panel">
                                <div class="k">Responsable actual</div>
                                <div class="v">{{ $whoHasBall }}</div>
                            </div>
                        </div>

                        <div class="col-md-6 col-xl-3">
                            <div class="exp-mini-panel">
                                <div class="k">Estado de trabajo</div>
                                <div class="v">{{ $procedureStatusLabel }}</div>
                            </div>
                        </div>

                        <div class="col-md-6 col-xl-3">
                            <div class="exp-mini-panel">
                                <div class="k">Fase activa</div>
                                <div class="v">{{ $activeStageLabel }}</div>
                            </div>
                        </div>

                        <div class="col-md-6 col-xl-3">
                            <div class="exp-mini-panel">
                                <div class="k">Acción disponible</div>
                                <div class="v">{{ $userActionText }}</div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="exp-mini-panel">
                                <div class="k">Qué está ocurriendo</div>
                                <div class="v" style="font-size:.98rem; font-weight:600;">
                                    {{ $whatHappensNow }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

     <div class="card card-soft border-0">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-3">
            <div>
                <h3 class="section-title mb-1">Ruta del trámite</h3>
                <div class="text-secondary small">
                    Etapas operativas del expediente y evidencia visible por fase.
                </div>
            </div>

            <button type="button" class="btn btn-outline-secondary btn-sm" data-applicant-drawer-toggle>
                <i class="ti ti-layout-sidebar-right-expand me-1"></i>
                Timeline / visor
            </button>
        </div>

        @if(count($stages ?? []))
            @php
                $selectedStage = collect($stages ?? [])->firstWhere('state', 'current');

                if (!$selectedStage) {
                    $selectedStage = collect($stages ?? [])->last(function ($stage) {
                        return ($stage->state ?? null) === 'completed';
                    });
                }

                if (!$selectedStage) {
                    $selectedStage = collect($stages ?? [])->first();
                }

                $selectedStageKey = $selectedStage->stage_key ?? null;
                $canOpenApplicantRecord = \Illuminate\Support\Facades\Route::has('applicant.procedures.record');
                $canPrintApplicantRecord = \Illuminate\Support\Facades\Route::has('applicant.procedures.record.print');
            @endphp

            <div class="app-stage-rail-inline">
                @foreach($stages as $stage)
                    @php
                        $pillClass = $stage->state === 'completed'
                            ? 'is-completed'
                            : ($stage->state === 'current' ? 'is-current' : '');

                        $isSelected = $selectedStageKey === $stage->stage_key;
                        $stageDocCount = collect($stageDocuments[$stage->stage_key] ?? [])->count();
                    @endphp

                    <div class="workflow-pill {{ $pillClass }} {{ $isSelected ? 'is-selected' : '' }}"
                         data-stage-target="{{ $stage->stage_key }}">
                        <div class="workflow-pill-name">{{ $stage->name }}</div>
                        <div class="workflow-pill-key">{{ $stageLabelMap[$stage->stage_key] ?? $stage->stage_key }}</div>
                        <div class="workflow-pill-state">
                            @if($stage->state === 'completed')
                                Completada
                            @elseif($stage->state === 'current')
                                Actual
                            @else
                                Pendiente
                            @endif
                        </div>

                        <div class="text-secondary small mt-2">
                            @if($stageDocCount > 0)
                                {{ $stageDocCount }} documento(s)
                            @elseif($stage->state === 'current')
                                En proceso
                            @else
                                Sin evidencia visible
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="app-stage-detail-compact">
                @foreach($stages as $stage)
                    @php
                        $docs = collect($stageDocuments[$stage->stage_key] ?? []);
                        $notes = collect($stageComments[$stage->stage_key] ?? []);
                        $isSelected = $selectedStageKey === $stage->stage_key;

                        $showRecordAccess =
                            $stage->stage_key === 'registry_closure'
                            && in_array(($stage->state ?? ''), ['current', 'completed'], true)
                            && $canOpenApplicantRecord;
                    @endphp

                    <div class="app-stage-panel {{ $isSelected ? 'is-active' : '' }}"
                         data-stage-panel="{{ $stage->stage_key }}">

                        <div class="app-stage-detail-head">
                            <div>
                                <div class="app-stage-detail-title">{{ $stage->name }}</div>
                                <div class="app-stage-detail-sub">
                                    {{ $stageLabelMap[$stage->stage_key] ?? $stage->stage_key }}
                                </div>
                            </div>

                            <span class="soft-badge {{ $stage->state === 'completed' ? 'soft-badge-green' : ($stage->state === 'current' ? 'soft-badge-blue' : 'soft-badge-gray') }}">
                                <i class="ti {{ $stage->state === 'completed' ? 'ti-circle-check' : ($stage->state === 'current' ? 'ti-pulse' : 'ti-clock') }}"></i>
                                {{ $stage->state === 'completed' ? 'Completada' : ($stage->state === 'current' ? 'Actual' : 'Pendiente') }}
                            </span>
                        </div>

                        <div class="app-stage-meta-grid">
                            <div class="app-stage-meta">
                                <div class="k">Fase</div>
                                <div class="v">{{ $stage->name }}</div>
                            </div>

                            <div class="app-stage-meta">
                                <div class="k">Documentos</div>
                                <div class="v">{{ $docs->count() }}</div>
                            </div>

                            <div class="app-stage-meta">
                                <div class="k">Comentarios</div>
                                <div class="v">{{ $notes->count() }}</div>
                            </div>

                            <div class="app-stage-meta">
                                <div class="k">Estado</div>
                                <div class="v">
                                    {{ $stage->state === 'completed' ? 'Completada' : ($stage->state === 'current' ? 'En curso' : 'Pendiente') }}
                                </div>
                            </div>
                        </div>

                      @if($showRecordAccess)
    <div class="req-muted-box mb-3">
        <div class="fw-semibold mb-2">Ficha integral del expediente</div>
        <div class="text-secondary small mb-3">
            En la fase de cierre ya puedes consultar la ficha completa del trámite, con etapas, archivos visibles e historial acumulado.
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('applicant.procedures.record', ['procedure' => $procedure->id]) }}"
               class="btn btn-outline-primary btn-sm">
                <i class="ti ti-id-badge-2 me-1"></i>
                Abrir ficha completa
            </a>

            @if($canPrintApplicantRecord)
                <a href="{{ route('applicant.procedures.record.print', ['procedure' => $procedure->id]) }}"
                   target="_blank"
                   class="btn btn-outline-secondary btn-sm">
                    <i class="ti ti-printer me-1"></i>
                    Imprimir ficha
                </a>
            @endif

            @if(\Illuminate\Support\Facades\Route::has('applicant.procedures.record.download'))
                <a href="{{ route('applicant.procedures.record.download', ['procedure' => $procedure->id]) }}"
                   class="btn btn-primary btn-sm">
                    <i class="ti ti-file-zip me-1"></i>
                    Descargar ZIP
                </a>
            @endif
        </div>
    </div>
@endif

                        @if($docs->count())
                            <div class="app-stage-doc-list">
                                @foreach($docs as $doc)
                                    <div class="app-stage-doc">
                                        <div class="app-stage-doc-title">
                                            {{ $doc->label ?? $doc->name ?? 'Documento de etapa' }}
                                        </div>

                                        <div class="app-stage-doc-sub">
                                            {{ $doc->document_key ?? 'Documento interno' }}
                                        </div>

                                        @if(!empty($doc->file_name))
                                            <div class="app-stage-doc-meta">
                                                Archivo: {{ $doc->file_name }}
                                            </div>
                                        @endif

                                        @if(!empty($doc->uploaded_at))
                                            <div class="app-stage-doc-meta">
                                                Fecha: {{ \Illuminate\Support\Carbon::parse($doc->uploaded_at)->format('d/m/Y H:i') }}
                                            </div>
                                        @endif

                                        <div class="app-stage-doc-actions">
                                            @if(!empty($doc->view_url))
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-primary"
                                                        data-applicant-open-doc="{{ $doc->view_url }}"
                                                        data-applicant-doc-title="{{ $doc->file_name ?? ($doc->label ?? 'Documento') }}">
                                                    <i class="ti ti-eye me-1"></i>
                                                    Ver
                                                </button>
                                            @endif
                                        </div>

                                        @if(!empty($doc->notes))
                                            <div class="app-stage-note mt-3">
                                                {{ $doc->notes }}
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="req-muted-box">
                                @if($stage->state === 'current')
                                    Esta fase está en proceso. Aún no hay documentos visibles ni comentarios publicados para el solicitante.
                                @else
                                    Esta fase no tiene evidencia visible para el solicitante.
                                @endif
                            </div>
                        @endif

                        @if($notes->count())
                            <div class="app-stage-comments">
                                @foreach($notes as $note)
                                    <div class="app-stage-note">
                                        <div class="small text-secondary mb-1">
                                            {{ !empty($note->created_at) ? \Illuminate\Support\Carbon::parse($note->created_at)->format('d/m/Y H:i') : '—' }}
                                        </div>
                                        {{ $note->body ?? $note->notes ?? 'Sin comentario.' }}
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-secondary">
                Este trámite no tiene fases configuradas.
            </div>
        @endif
    </div>
</div>

            <div class="card card-soft border-0">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h3 class="section-title">Requisitos del solicitante</h3>
                        <span class="soft-badge soft-badge-blue">
                            <i class="ti ti-list-check"></i>
                            {{ $requirements->count() }} registros
                        </span>
                    </div>

                    @if($requirements->count())
                        <div class="d-flex flex-column gap-3">
                            @foreach($requirements as $req)
                                @php
                                    [$reqLabel, $reqClass, $reqIcon] =
                                        $requirementStatusMap[$req->status] ?? [$req->status, 'soft-badge-gray', 'ti-history'];

                                    $reusableDocs = collect($req->reusableDocs ?? []);
                                    $hasLinkedAttachment = !empty($req->linkedAttachment);
                                    $hasReusable = $reusableDocs->count() > 0;
                                    $hasFile = $hasLinkedAttachment || $hasReusable;
                                    $hasIssue = in_array($req->status, ['observed', 'rejected'], true);

                                    $canShowLinked = $hasLinkedAttachment && \Illuminate\Support\Facades\Route::has('applicant.attachments.view');
                                    $canDownloadLinked = $hasLinkedAttachment;

                                    $openReq = $hasIssue || !$hasFile;
                                @endphp

                                <details class="show-req-item" {{ $openReq ? 'open' : '' }}>
                                    <summary class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                        <div class="min-w-0">
                                            <div class="fw-semibold">{{ $req->name }}</div>
                                            <div class="text-secondary small">{{ $req->code }}</div>

                                            @if($req->description)
                                                <div class="text-secondary small mt-1">
                                                    {{ \Illuminate\Support\Str::limit($req->description, 170) }}
                                                </div>
                                            @endif
                                        </div>

                                        <div class="d-flex flex-wrap gap-2 align-items-center">
                                            <span class="soft-badge {{ $reqClass }}">
                                                <i class="ti {{ $reqIcon }}"></i>
                                                {{ $reqLabel }}
                                            </span>

                                            @if($hasFile)
                                                <span class="soft-badge soft-badge-green">
                                                    <i class="ti ti-paperclip"></i>
                                                    Con archivo
                                                </span>
                                            @else
                                                <span class="soft-badge soft-badge-amber">
                                                    <i class="ti ti-file-alert"></i>
                                                    Sin archivo
                                                </span>
                                            @endif

                                            <span class="show-req-arrow">
                                                <i class="ti ti-chevron-down"></i>
                                            </span>
                                        </div>
                                    </summary>

                                    <div class="show-req-item-body">
                                        @if($req->observation)
                                            <div class="alert alert-danger mb-3">
                                                <div class="fw-semibold mb-1">Observación</div>
                                                <div class="small">{{ $req->observation }}</div>
                                            </div>
                                        @endif

                                        @if($hasIssue)
                                            <div class="alert alert-warning mb-3">
                                                <div class="fw-semibold mb-1">Documento con incidencia</div>
                                                <div class="small mb-2">
                                                    Este requisito fue {{ $req->status === 'rejected' ? 'rechazado' : 'observado' }} y debe corregirse antes de reenviar el trámite.
                                                </div>

                                                <a href="{{ route('applicant.projects.requirements', [
                                                    'project' => $procedure->project_id,
                                                    'open_procedure' => $procedure->id,
                                                    'focus_requirement' => $req->id,
                                                ]) }}"
                                                   class="btn btn-primary btn-sm">
                                                    <i class="ti ti-upload me-1"></i>
                                                    Ir a resubir documento
                                                </a>
                                            </div>
                                        @endif

                                        <div class="req-muted-box">
                                            <div class="text-secondary small mb-2">Archivo asociado</div>

                                            @if($hasLinkedAttachment)
                                                <div class="fw-semibold mb-1">{{ $req->linkedAttachment->file_name }}</div>

                                                <div class="d-flex flex-wrap gap-2">
                                                    @if($canShowLinked)
                                                        <a href="{{ route('applicant.attachments.view', ['attachment' => $req->linkedAttachment->id]) }}"
                                                           target="_blank"
                                                           class="btn btn-outline-primary btn-sm"
                                                           data-viewer-url="{{ route('applicant.attachments.view', ['attachment' => $req->linkedAttachment->id]) }}"
                                                           data-viewer-title="{{ $req->linkedAttachment->file_name }}">
                                                            <i class="ti ti-eye me-1"></i>
                                                            Ver PDF
                                                        </a>
                                                    @else
                                                        <button type="button" class="btn btn-outline-secondary btn-sm" disabled>
                                                            <i class="ti ti-eye me-1"></i>
                                                            Ver PDF
                                                        </button>
                                                    @endif

                                                    @if($canDownloadLinked)
                                                        <a href="{{ route('applicant.attachments.download', ['attachment' => $req->linkedAttachment->id]) }}"
                                                           class="btn btn-outline-secondary btn-sm">
                                                            <i class="ti ti-download me-1"></i>
                                                            Descargar
                                                        </a>
                                                    @endif
                                                </div>
                                            @elseif($hasReusable)
                                                <div class="text-secondary small">
                                                    Este requisito se cubre actualmente con un documento reusable del proyecto.
                                                </div>
                                            @else
                                                <div class="text-secondary small mb-2">
                                                    Todavía no hay archivo asociado a este requisito.
                                                </div>

                                                <button type="button" class="btn btn-outline-secondary btn-sm" disabled>
                                                    <i class="ti ti-eye me-1"></i>
                                                    Ver PDF
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </details>
                            @endforeach
                        </div>
                    @else
                        <div class="text-secondary">
                            Este trámite no tiene requisitos configurados.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="d-flex flex-column gap-3">
            <div class="card card-soft border-0">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <h3 class="section-title mb-1">Resumen ejecutivo</h3>
                            <div class="text-secondary small">
                                Vista rápida del comportamiento del expediente.
                            </div>
                        </div>

                        <span class="soft-badge soft-badge-gray">
                            <i class="ti ti-history"></i>
                            {{ $timelineItems->count() }} movimientos
                        </span>
                    </div>

                    <div class="d-flex flex-column gap-3">
                        <div class="exp-mini-panel">
                            <div class="k">Última fase visible</div>
                            <div class="v">{{ $activeStageLabel }}</div>
                        </div>

                        <div class="exp-mini-panel">
                            <div class="k">Pendientes del solicitante</div>
                            <div class="v">{{ $missingCount }}</div>
                        </div>

                        <div class="exp-mini-panel">
                            <div class="k">Incidencias abiertas</div>
                            <div class="v">{{ $issueCount }}</div>
                        </div>

                        <div class="exp-mini-panel">
                            <div class="k">Actividad del expediente</div>
                            <div class="v">{{ $summaryMoves }} movimientos registrados</div>
                        </div>

                        <button type="button" class="btn btn-outline-primary w-100" data-applicant-drawer-toggle>
                            <i class="ti ti-layout-sidebar-right-expand me-1"></i>
                            Abrir actividad / visor
                        </button>
                    </div>
                </div>
            </div>

            <div class="card card-soft border-0">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="section-title">Accesos rápidos</h3>
                    </div>

                    <div class="d-grid gap-2">
                       <a href="{{ route('applicant.procedures.in_progress', ['focus' => $procedure->id]) }}"
   class="btn btn-outline-secondary">
    <i class="ti ti-list-details me-1"></i>
    Ir a expedientes en trámite
</a>

                        <a href="{{ route('applicant.projects.requirements', [
                            'project' => $procedure->project_id,
                            'open_procedure' => $procedure->id,
                        ]) }}" class="btn btn-outline-secondary">
                            <i class="ti ti-upload me-1"></i>
                            Ir a carga documental
                        </a>

                        <a href="{{ route('applicant.procedures.mine') }}" class="btn btn-outline-secondary">
                            <i class="ti ti-list-details me-1"></i>
                            Volver a mis trámites
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('applicant_drawer')
<div class="applicant-drawer-backdrop" data-applicant-drawer-backdrop></div>

<aside class="applicant-drawer" data-applicant-drawer>
    <div class="applicant-drawer-head">
        <div>
            <div class="applicant-drawer-title">Panel del expediente</div>
            <div class="applicant-drawer-sub">{{ $procedure->folio }} · {{ $procedure->project_code }}</div>
        </div>

        <button type="button" class="btn btn-sm btn-outline-secondary" data-applicant-drawer-close>
            Cerrar
        </button>
    </div>

    <div class="applicant-drawer-tabs">
        <div class="nav nav-pills nav-pills-sm gap-2">
            <button type="button" class="btn btn-outline-secondary active" data-applicant-drawer-tab="timeline">
                Timeline
            </button>
            <button type="button" class="btn btn-outline-secondary" data-applicant-drawer-tab="viewer">
                Documento
            </button>
        </div>
    </div>

    <div class="applicant-drawer-body">
        <div class="applicant-tab-panel is-active" data-applicant-drawer-panel="timeline">
            @include('applicant.components.procedure-timeline-compact', ['timeline' => $timelineItems])
        </div>

        <div class="applicant-tab-panel" data-applicant-drawer-panel="viewer">
            <div class="workspace-viewer-toolbar">
                <div>
                    <div class="workspace-viewer-title" data-applicant-viewer-title>Documento</div>
                    <div class="workspace-viewer-sub">Vista integrada del expediente</div>
                </div>

                <button type="button"
                        class="btn btn-sm btn-outline-secondary"
                        data-applicant-drawer-tab="timeline">
                    Volver a timeline
                </button>
            </div>

            <div data-applicant-viewer-empty class="portal-viewer-empty">
                Selecciona un documento desde la timeline o desde los requisitos para verlo aquí sin salir de esta vista.
            </div>

            <iframe
                data-applicant-viewer-frame
                class="applicant-viewer-frame d-none"
                title="Documento del expediente">
            </iframe>
        </div>
    </div>
</aside>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const drawer = document.querySelector('[data-applicant-drawer]');
    const backdrop = document.querySelector('[data-applicant-drawer-backdrop]');
    const openers = document.querySelectorAll('[data-applicant-drawer-toggle]');
    const closers = document.querySelectorAll('[data-applicant-drawer-close]');
    const tabButtons = document.querySelectorAll('[data-applicant-drawer-tab]');
    const panels = document.querySelectorAll('[data-applicant-drawer-panel]');
    const viewerFrame = document.querySelector('[data-applicant-viewer-frame]');
    const viewerEmpty = document.querySelector('[data-applicant-viewer-empty]');
    const viewerTitle = document.querySelector('[data-applicant-viewer-title]');
    const stageRail = document.querySelector('.app-stage-rail-inline');

    function openDrawer() {
        if (!drawer || !backdrop) return;
        drawer.classList.add('is-open');
        backdrop.classList.add('is-open');
        document.body.classList.add('overflow-hidden');
    }

    function closeDrawer() {
        if (!drawer || !backdrop) return;
        drawer.classList.remove('is-open');
        backdrop.classList.remove('is-open');
        document.body.classList.remove('overflow-hidden');
    }

    function setDrawerTab(name) {
        tabButtons.forEach(function (btn) {
            const active = btn.getAttribute('data-applicant-drawer-tab') === name;
            btn.classList.toggle('active', active);
        });

        panels.forEach(function (panel) {
            const active = panel.getAttribute('data-applicant-drawer-panel') === name;
            panel.classList.toggle('is-active', active);
        });
    }

    function openViewer(url, title) {
        if (!url || !viewerFrame || !viewerEmpty) return;

        viewerFrame.src = url;
        viewerFrame.classList.remove('d-none');
        viewerEmpty.classList.add('d-none');

        if (viewerTitle) {
            viewerTitle.textContent = title || 'Documento';
        }

        openDrawer();
        setDrawerTab('viewer');
    }

    function activateStage(key) {
        if (!key) return;

        document.querySelectorAll('[data-stage-target]').forEach(function (el) {
            el.classList.remove('is-selected');
        });

        document.querySelectorAll('[data-stage-panel]').forEach(function (panel) {
            panel.classList.remove('is-active');
        });

        const selectedPill = document.querySelector('[data-stage-target="' + key + '"]');
        const selectedPanel = document.querySelector('[data-stage-panel="' + key + '"]');

        if (selectedPill) {
            selectedPill.classList.add('is-selected');
        }

        if (selectedPanel) {
            selectedPanel.classList.add('is-active');
        }

        centerSelectedStagePill();
    }

    function centerSelectedStagePill() {
        if (!stageRail) return;

        const selected = stageRail.querySelector('.workflow-pill.is-selected');
        if (!selected) return;

        const targetLeft = selected.offsetLeft - (stageRail.clientWidth / 2) + (selected.clientWidth / 2);

        stageRail.scrollTo({
            left: Math.max(0, targetLeft),
            behavior: 'smooth'
        });
    }

    openers.forEach(function (btn) {
        btn.addEventListener('click', openDrawer);
    });

    closers.forEach(function (btn) {
        btn.addEventListener('click', closeDrawer);
    });

    if (backdrop) {
        backdrop.addEventListener('click', closeDrawer);
    }

    tabButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            setDrawerTab(this.getAttribute('data-applicant-drawer-tab'));
            openDrawer();
        });
    });

    document.addEventListener('click', function (e) {
        const legacyTrigger = e.target.closest('[data-viewer-url]');
        if (legacyTrigger) {
            if (legacyTrigger.tagName === 'A') {
                e.preventDefault();
            }

            openViewer(
                legacyTrigger.getAttribute('data-viewer-url'),
                legacyTrigger.getAttribute('data-viewer-title')
            );
            return;
        }

        const stageDocTrigger = e.target.closest('[data-applicant-open-doc]');
        if (stageDocTrigger) {
            e.preventDefault();

            openViewer(
                stageDocTrigger.getAttribute('data-applicant-open-doc'),
                stageDocTrigger.getAttribute('data-applicant-doc-title')
            );
            return;
        }

        const stagePill = e.target.closest('[data-stage-target]');
        if (stagePill) {
            e.preventDefault();
            activateStage(stagePill.getAttribute('data-stage-target'));
            return;
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeDrawer();
        }
    });

    const initialSelectedPill = document.querySelector('[data-stage-target].is-selected');
    if (initialSelectedPill) {
        activateStage(initialSelectedPill.getAttribute('data-stage-target'));
    } else {
        const currentPill = document.querySelector('[data-stage-target][data-stage-state="current"]');
        const completedPills = document.querySelectorAll('[data-stage-target][data-stage-state="completed"]');

        if (currentPill) {
            activateStage(currentPill.getAttribute('data-stage-target'));
        } else if (completedPills.length) {
            const lastCompleted = completedPills[completedPills.length - 1];
            activateStage(lastCompleted.getAttribute('data-stage-target'));
        }
    }
});
</script>
@endpush