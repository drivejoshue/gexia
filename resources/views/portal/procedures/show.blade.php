@extends('layouts.portal')

@section('title', $procedure->folio)
@section('header_subtitle', 'Expediente operativo con timeline y auditoría de actividad')

@section('workspace_header_actions')
    <a href="{{ route('portal.procedures.index') }}" class="btn btn-outline-secondary">
        Volver a trámites
    </a>
@endsection

@push('styles')
<style>
    .procedure-show-shell{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .procedure-show-head{
        display:flex;
        flex-wrap:wrap;
        align-items:flex-start;
        justify-content:space-between;
        gap:1rem;
    }

    .procedure-show-title{
        margin:0;
        font-size:1.26rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.12;
    }

    .procedure-show-sub{
        margin-top:.3rem;
        color:var(--tblr-secondary);
        font-size:.9rem;
        line-height:1.52;
        max-width:900px;
    }

    .procedure-card,
    .procedure-req-card{
        border:1px solid rgba(15,23,42,.08);
        border-radius:20px;
        background:#fff;
        box-shadow:0 8px 24px rgba(15,23,42,.04);
        overflow:hidden;
    }

    .procedure-card .card-body{
        padding:1rem 1.05rem;
    }

    .procedure-card .card-header{
        padding:1rem 1.05rem .92rem;
        border-bottom:1px solid rgba(15,23,42,.06);
        background:linear-gradient(180deg, rgba(15,23,42,.02), rgba(15,23,42,0));
    }

    .procedure-section-title{
        margin:0;
        font-size:.98rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.18;
    }

    .procedure-section-sub{
        margin-top:.2rem;
        color:var(--tblr-secondary);
        font-size:.85rem;
        line-height:1.45;
    }

    .procedure-summary-grid{
        display:grid;
        gap:1rem;
        grid-template-columns:minmax(0,1.15fr) minmax(320px,.85fr);
    }

    .procedure-title-row{
        display:flex;
        align-items:center;
        gap:.55rem;
        flex-wrap:wrap;
        margin-bottom:.4rem;
    }

    .procedure-main-title{
        margin:0;
        font-size:1.1rem;
        font-weight:500;
        line-height:1.16;
        letter-spacing:-.01em;
    }

    .procedure-inline-list{
        display:grid;
        gap:.45rem;
        margin-top:.75rem;
    }

    .procedure-inline-item{
        display:flex;
        flex-wrap:wrap;
        gap:.35rem;
        font-size:.9rem;
        line-height:1.45;
        color:var(--tblr-secondary);
    }

    .procedure-inline-label{
        color:var(--tblr-body-color);
        font-weight:500;
    }

    .procedure-kpis{
        display:grid;
        grid-template-columns:repeat(4,minmax(0,1fr));
        gap:.75rem;
        margin-top:1rem;
    }

    .procedure-kpi{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        background:#fbfcfe;
        padding:.88rem .95rem;
    }

    .procedure-kpi-label{
        font-size:.73rem;
        color:var(--tblr-secondary);
        margin-bottom:.18rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        line-height:1.2;
    }

    .procedure-kpi-value{
        font-size:1rem;
        font-weight:500;
        line-height:1.1;
    }

    .procedure-meta-grid{
        display:grid;
        grid-template-columns:repeat(2,minmax(0,1fr));
        gap:.75rem;
    }

    .procedure-meta{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        background:#fbfcfe;
        padding:.88rem .95rem;
    }

    .procedure-meta-label{
        font-size:.72rem;
        color:var(--tblr-secondary);
        margin-bottom:.18rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        line-height:1.2;
    }

    .procedure-meta-value{
        font-size:.92rem;
        font-weight:500;
        line-height:1.35;
    }

    .procedure-actions{
        display:flex;
        gap:.6rem;
        flex-wrap:wrap;
        margin-top:.95rem;
    }

    .procedure-req-list{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .procedure-req-card{
        border-radius:18px;
    }

    .procedure-req-head{
        padding:.95rem 1rem .9rem;
        border-bottom:1px solid rgba(15,23,42,.06);
        background:linear-gradient(180deg, rgba(15,23,42,.02), rgba(15,23,42,0));
    }

    .procedure-req-body{
        padding:1rem;
    }

    .procedure-req-title{
        font-size:.96rem;
        font-weight:500;
        line-height:1.25;
        color:var(--tblr-body-color);
    }

    .procedure-req-code{
        margin-top:.18rem;
        color:var(--tblr-secondary);
        font-size:.8rem;
    }

    .procedure-req-desc{
        margin-top:.32rem;
        color:var(--tblr-secondary);
        font-size:.86rem;
        line-height:1.5;
    }

    .procedure-req-grid{
        display:grid;
        grid-template-columns:repeat(2,minmax(0,1fr));
        gap:.75rem;
        margin-top:.95rem;
    }

    .procedure-soft-box{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        background:#fbfcfe;
        padding:.92rem;
        height:100%;
    }

    .procedure-soft-title{
        font-size:.88rem;
        font-weight:500;
        margin-bottom:.22rem;
        color:var(--tblr-body-color);
    }

    .procedure-soft-text{
        color:var(--tblr-secondary);
        font-size:.84rem;
        line-height:1.45;
    }

    .procedure-file-name{
        font-size:.94rem;
        font-weight:500;
        line-height:1.3;
        color:var(--tblr-body-color);
    }

    .procedure-observation{
        margin-top:.7rem;
        border:1px solid rgba(180,35,24,.14);
        border-radius:14px;
        background:rgba(180,35,24,.04);
        padding:.75rem .85rem;
    }

    .procedure-observation-label{
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        color:#b42318;
        margin-bottom:.16rem;
    }

    .procedure-observation-text{
        font-size:.86rem;
        line-height:1.45;
        color:#b42318;
    }

    .procedure-feed{
        display:flex;
        flex-direction:column;
        gap:.85rem;
    }

    .procedure-feed-item{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        background:#fbfcfe;
        padding:.9rem;
    }

    .procedure-feed-top{
        display:flex;
        justify-content:space-between;
        gap:.75rem;
        flex-wrap:wrap;
    }

    .procedure-feed-title{
        font-size:.92rem;
        font-weight:500;
        line-height:1.2;
    }

    .procedure-feed-when{
        color:var(--tblr-secondary);
        font-size:.8rem;
        white-space:nowrap;
    }

    .procedure-feed-sub,
    .procedure-feed-by,
    .procedure-feed-detail{
        color:var(--tblr-secondary);
        font-size:.83rem;
        line-height:1.45;
        margin-top:.22rem;
    }

    .drawer-head-title{
        margin:0;
        font-size:.96rem;
        font-weight:500;
        line-height:1.2;
    }

    .drawer-head-sub{
        margin-top:.16rem;
        color:var(--tblr-secondary);
        font-size:.82rem;
        line-height:1.4;
        white-space:nowrap;
        overflow:hidden;
        text-overflow:ellipsis;
    }

    .drawer-tab-panel{
        display:none;
    }

    .drawer-tab-panel.is-active{
        display:block;
    }

    .drawer-timeline{
        display:flex;
        flex-direction:column;
        gap:.9rem;
    }

    .drawer-timeline-item{
        position:relative;
        padding-left:1rem;
        border-left:2px solid rgba(15,23,42,.08);
    }

    .drawer-timeline-item::before{
        content:'';
        position:absolute;
        left:-6px;
        top:.3rem;
        width:10px;
        height:10px;
        border-radius:999px;
        background:#206bc4;
        box-shadow:0 0 0 3px rgba(32,107,196,.12);
    }

    .drawer-timeline-title{
        font-size:.92rem;
        font-weight:500;
        line-height:1.2;
    }

    .drawer-timeline-meta,
    .drawer-timeline-notes{
        color:var(--tblr-secondary);
        font-size:.83rem;
        line-height:1.45;
        margin-top:.18rem;
    }

    .badge{
        font-weight:500;
    }

    @media (max-width: 1199.98px){
        .procedure-summary-grid{
            grid-template-columns:1fr;
        }
    }

    @media (max-width: 991.98px){
        .procedure-kpis{
            grid-template-columns:repeat(2,minmax(0,1fr));
        }

        .procedure-meta-grid,
        .procedure-req-grid{
            grid-template-columns:1fr;
        }
    }

    @media (max-width: 575.98px){
        .procedure-kpis{
            grid-template-columns:1fr;
        }
    }
</style>
@endpush

@section('content')
@php
    $statusMap = [
        'draft' => ['bg-secondary-lt text-secondary', 'Borrador'],
        'submitted' => ['bg-blue-lt text-blue', 'Enviado'],
        'requirements_review' => ['bg-azure-lt text-azure', 'Revisión documental'],
        'needs_correction' => ['bg-yellow-lt text-yellow', 'Corrección'],
        'ready_to_file' => ['bg-indigo-lt text-indigo', 'Expediente completo'],
        'filed' => ['bg-cyan-lt text-cyan', 'Ingresado'],
        'in_progress' => ['bg-orange-lt text-orange', 'En trámite'],
        'conditioned' => ['bg-red-lt text-red', 'Condicionado'],
        'completed' => ['bg-green-lt text-green', 'Concluido'],
        'closed' => ['bg-dark-lt text-dark', 'Cerrado'],
    ];

    $reqMap = [
        'pending' => ['bg-secondary-lt text-secondary', 'Pendiente'],
        'uploaded' => ['bg-blue-lt text-blue', 'Cargado'],
        'observed' => ['bg-yellow-lt text-yellow', 'Observado'],
        'approved' => ['bg-green-lt text-green', 'Aprobado'],
        'rejected' => ['bg-red-lt text-red', 'Rechazado'],
    ];

    [$statusClass, $statusLabel] = $statusMap[$procedure->status] ?? ['bg-secondary-lt text-secondary', $procedure->status];

    $requirementsTotal = $requirements->count();
    $uploadedCount = $requirements->where('status', 'uploaded')->count();
    $approvedCount = $requirements->where('status', 'approved')->count();
    $issueCount = $requirements->filter(fn($r) => in_array($r->status, ['observed', 'rejected'], true))->count();
@endphp

<div class="procedure-show-shell">
    <div class="procedure-show-head">
        <div>
            <div class="page-pretitle">Expediente</div>
            <h2 class="procedure-show-title">{{ $procedure->title ?: $procedure->folio }}</h2>
            <div class="procedure-show-sub">
                Vista consolidada del trámite, sus requisitos, la última carga de documentos y los movimientos operativos del expediente.
            </div>
        </div>
    </div>

    <div class="procedure-card">
        <div class="card-body">
            <div class="procedure-summary-grid">
                <div>
                    <div class="procedure-title-row">
                        <h3 class="procedure-main-title">{{ $procedure->procedure_type_name ?: 'Trámite' }}</h3>
                        <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                    </div>

                    <div class="procedure-inline-list">
                        <div class="procedure-inline-item">
                            <span class="procedure-inline-label">Folio</span>
                            <span>{{ $procedure->folio }}</span>
                        </div>

                        <div class="procedure-inline-item">
                            <span class="procedure-inline-label">Proyecto</span>
                            <span>{{ $procedure->project_name ?: 'Sin proyecto' }}</span>
                        </div>

                        <div class="procedure-inline-item">
                            <span class="procedure-inline-label">Sitio</span>
                            <span>{{ $procedure->site_name ?: '—' }}</span>
                        </div>

                        <div class="procedure-inline-item">
                            <span class="procedure-inline-label">Etapa actual</span>
                            <span>{{ $procedure->current_stage_key ?: '—' }}</span>
                        </div>
                    </div>

                    <div class="procedure-kpis">
                        <div class="procedure-kpi">
                            <div class="procedure-kpi-label">Requisitos</div>
                            <div class="procedure-kpi-value">{{ $requirementsTotal }}</div>
                        </div>

                        <div class="procedure-kpi">
                            <div class="procedure-kpi-label">Cargados</div>
                            <div class="procedure-kpi-value">{{ $uploadedCount }}</div>
                        </div>

                        <div class="procedure-kpi">
                            <div class="procedure-kpi-label">Aprobados</div>
                            <div class="procedure-kpi-value">{{ $approvedCount }}</div>
                        </div>

                        <div class="procedure-kpi">
                            <div class="procedure-kpi-label">Con incidencia</div>
                            <div class="procedure-kpi-value">{{ $issueCount }}</div>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="procedure-meta-grid">
                        <div class="procedure-meta">
                            <div class="procedure-meta-label">Solicitó</div>
                            <div class="procedure-meta-value">{{ $procedure->requested_by_name ?: '—' }}</div>
                        </div>

                        <div class="procedure-meta">
                            <div class="procedure-meta-label">Asignado a</div>
                            <div class="procedure-meta-value">{{ $procedure->assigned_to_name ?: 'Sin asignar' }}</div>
                        </div>

                        <div class="procedure-meta">
                            <div class="procedure-meta-label">Creado</div>
                            <div class="procedure-meta-value">{{ $procedure->created_at ? \Illuminate\Support\Carbon::parse($procedure->created_at)->format('d/m/Y H:i') : '—' }}</div>
                        </div>

                        <div class="procedure-meta">
                            <div class="procedure-meta-label">Enviado</div>
                            <div class="procedure-meta-value">{{ $procedure->submitted_at ? \Illuminate\Support\Carbon::parse($procedure->submitted_at)->format('d/m/Y H:i') : '—' }}</div>
                        </div>

                        <div class="procedure-meta">
                            <div class="procedure-meta-label">Vence</div>
                            <div class="procedure-meta-value">{{ $procedure->due_at ? \Illuminate\Support\Carbon::parse($procedure->due_at)->format('d/m/Y H:i') : '—' }}</div>
                        </div>

                        <div class="procedure-meta">
                            <div class="procedure-meta-label">Concluido</div>
                            <div class="procedure-meta-value">{{ $procedure->concluded_at ? \Illuminate\Support\Carbon::parse($procedure->concluded_at)->format('d/m/Y H:i') : '—' }}</div>
                        </div>
                    </div>

                    <div class="procedure-actions">
                        <button type="button" class="btn btn-outline-secondary" data-drawer-toggle>
                            Abrir timeline / actividad
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="procedure-card">
        <div class="card-header">
            <div>
                <h3 class="procedure-section-title">Checklist del expediente</h3>
                <div class="procedure-section-sub">
                    Aquí ya ves el estado del requisito, quién validó, cuándo se validó y cuál fue la última carga ligada.
                </div>
            </div>
        </div>

        <div class="card-body">
            @if($requirements->count())
                <div class="procedure-req-list">
                    @foreach($requirements as $req)
                        @php
                            [$reqClass, $reqLabel] = $reqMap[$req->status] ?? ['bg-secondary-lt text-secondary', $req->status];
                            $attachment = $req->latest_attachment;
                        @endphp

                        <div class="procedure-req-card">
                            <div class="procedure-req-head">
                                <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <div class="procedure-req-title">{{ $req->requirement_name ?: 'Requisito' }}</div>
                                            <span class="badge {{ $reqClass }}">{{ $reqLabel }}</span>
                                        </div>

                                        @if(!empty($req->requirement_code))
                                            <div class="procedure-req-code">{{ $req->requirement_code }}</div>
                                        @endif

                                        @if(!empty($req->requirement_description))
                                            <div class="procedure-req-desc">{{ $req->requirement_description }}</div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="procedure-req-body">
                                <div class="procedure-req-grid">
                                    <div class="procedure-soft-box">
                                        <div class="procedure-soft-title">Última carga ligada</div>

                                        @if($attachment)
                                            <div class="procedure-file-name">{{ $attachment->file_name ?: 'Archivo' }}</div>
                                            <div class="procedure-soft-text">
                                                Subido por {{ $attachment->uploaded_by_name ?: 'Sin dato' }}
                                                · {{ $attachment->created_at ? \Illuminate\Support\Carbon::parse($attachment->created_at)->format('d/m/Y H:i') : '—' }}
                                            </div>

                                            @if($attachment->attachment_id && \Illuminate\Support\Facades\Route::has('portal.validation.attachments.view'))
                                                <div class="mt-3 d-flex gap-2 flex-wrap">
                                                    <a href="{{ route('portal.validation.attachments.view', ['attachment' => $attachment->attachment_id]) }}"
                                                       target="_blank"
                                                       class="btn btn-sm btn-outline-primary">
                                                        Ver archivo
                                                    </a>

                                                    @if(\Illuminate\Support\Facades\Route::has('portal.validation.attachments.download'))
                                                        <a href="{{ route('portal.validation.attachments.download', ['attachment' => $attachment->attachment_id]) }}"
                                                           class="btn btn-sm btn-primary">
                                                            Descargar
                                                        </a>
                                                    @endif
                                                </div>
                                            @endif
                                        @else
                                            <div class="procedure-soft-text">No hay archivo ligado a este requisito.</div>
                                        @endif
                                    </div>

                                    <div class="procedure-soft-box">
                                        <div class="procedure-soft-title">Validación</div>
                                        <div class="procedure-soft-text">
                                            Estatus: {{ $reqLabel }}
                                        </div>
                                        <div class="procedure-soft-text">
                                            Validó: {{ $req->validated_by_name ?: '—' }}
                                        </div>
                                        <div class="procedure-soft-text">
                                            Fecha: {{ $req->validated_at ? \Illuminate\Support\Carbon::parse($req->validated_at)->format('d/m/Y H:i') : '—' }}
                                        </div>

                                        @if(!empty($req->observation))
                                            <div class="procedure-observation">
                                                <div class="procedure-observation-label">Observación</div>
                                                <div class="procedure-observation-text">{{ $req->observation }}</div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-secondary">No hay requisitos cargados para este expediente.</div>
            @endif
        </div>
    </div>
</div>
@endsection

@section('portal_drawer')
<aside class="portal-drawer">
    <div class="portal-drawer-head">
        <div>
            <h3 class="drawer-head-title">Expediente</h3>
            <div class="drawer-head-sub">{{ $procedure->folio }} · {{ $procedure->project_name ?: 'Sin proyecto' }}</div>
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
            <button type="button" class="btn btn-outline-secondary" data-drawer-tab="activity">
                Actividad
            </button>
        </div>
    </div>

  <div class="portal-drawer-body">
<div class="drawer-tab-panel is-active" data-drawer-panel="timeline">
    <div class="workspace-drawer-section">
        @include('portal.components.procedure-timeline-compact', ['timeline' => $timeline])
    </div>
</div>

    <div class="drawer-tab-panel" data-drawer-panel="activity">
        @if($activityFeed->count())
            <div class="procedure-feed">
                @foreach($activityFeed as $event)
                    @php
                        $eventTitle = $event->title
                            ?: ($event->event ? ucfirst(str_replace('_', ' ', $event->event)) : 'Movimiento');

                        $eventWhen = $event->occurred_at ?? null;

                        $eventSubtitleParts = [];
                        if (!empty($event->event)) {
                            $eventSubtitleParts[] = $event->event;
                        }
                        if (!empty($event->from_stage_key) || !empty($event->to_stage_key)) {
                            $eventSubtitleParts[] = trim(($event->from_stage_key ?: '—') . ' → ' . ($event->to_stage_key ?: '—'));
                        }
                        if (!empty($event->status_from) || !empty($event->status_to)) {
                            $eventSubtitleParts[] = trim(($event->status_from ?: '—') . ' → ' . ($event->status_to ?: '—'));
                        }

                        $eventSubtitle = implode(' · ', array_filter($eventSubtitleParts));

                        $eventBy = $event->actor_name ?? null;
                        if (!empty($event->actor_role)) {
                            $eventBy = trim(($eventBy ?: 'Sistema') . ' · ' . $event->actor_role);
                        }

                        $eventDetail = $event->notes ?? null;
                    @endphp

                    <div class="procedure-feed-item">
                        <div class="procedure-feed-top">
                            <div class="procedure-feed-title">{{ $eventTitle }}</div>
                            <div class="procedure-feed-when">
                                {{ $eventWhen ? \Illuminate\Support\Carbon::parse($eventWhen)->format('d/m/Y H:i') : '—' }}
                            </div>
                        </div>

                        @if($eventSubtitle !== '')
                            <div class="procedure-feed-sub">{{ $eventSubtitle }}</div>
                        @endif

                        @if(!empty($eventBy))
                            <div class="procedure-feed-by">Por: {{ $eventBy }}</div>
                        @endif

                        @if(!empty($eventDetail))
                            <div class="procedure-feed-detail">{{ $eventDetail }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-secondary">Sin actividad complementaria.</div>
        @endif
    </div>
</div>
</aside>
@endsection