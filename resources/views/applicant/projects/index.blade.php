@extends('layouts.applicant')

@section('title', 'Mis proyectos')
@section('page_kicker', 'Portal del solicitante')
@section('page_title', 'Mis proyectos')

@php
    $projectsCollection = collect($projects);

    $totalProjects = $projectsCollection->count();
    $totalProcedures = $projectsCollection->sum(fn ($p) => (int) ($p->procedure_total ?? 0));
    $totalPendingRequirements = $projectsCollection->sum(fn ($p) => (int) ($p->pending_requirements ?? 0));
    $totalFinished = $projectsCollection->sum(fn ($p) => (int) ($p->procedure_completed ?? 0) + (int) ($p->procedure_closed ?? 0));
@endphp

@section('content')
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card card-soft border-0 overflow-hidden">
            <div class="card-body p-4 p-xl-5">
                <div class="row g-4 align-items-center">
                    <div class="col-xl-8">
                        <span class="soft-badge soft-badge-blue mb-3">
                            <i class="ti ti-folders"></i>
                            Expedientes del solicitante
                        </span>

                        <h1 class="mb-2" style="font-size:1.55rem; color:var(--inst-primary-dark);">
                            Revisa el avance de tus proyectos y continúa la carga de requisitos
                        </h1>

                        <div class="text-secondary" style="max-width:900px;">
                            Cada proyecto agrupa sus trámites y documentos relacionados. Desde aquí puedes entrar a continuar carga,
                            revisar pendientes y abrir el expediente cuando el flujo ya esté en seguimiento.
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <a href="{{ route('applicant.projects.create') }}" class="btn btn-primary">
                                <i class="ti ti-folder-plus me-1"></i>
                                Nuevo proyecto
                            </a>

                            <a href="{{ route('applicant.procedures.mine') }}" class="btn btn-outline-primary">
                                <i class="ti ti-file-text me-1"></i>
                                Mis trámites
                            </a>

                            <a href="{{ route('applicant.procedures.index') }}" class="btn btn-outline-secondary">
                                <i class="ti ti-layout-grid me-1"></i>
                                Trámites disponibles
                            </a>
                        </div>
                    </div>

                    <div class="col-xl-4">
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="metric-card p-3 h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="metric-icon"><i class="ti ti-folder"></i></span>
                                        <span class="soft-badge soft-badge-gray">Total</span>
                                    </div>
                                    <div class="text-secondary small">Proyectos</div>
                                    <div class="fs-1 fw-bold">{{ $totalProjects }}</div>
                                </div>
                            </div>

                            <div class="col-6">
                                <div class="metric-card p-3 h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="metric-icon"><i class="ti ti-files"></i></span>
                                        <span class="soft-badge soft-badge-blue">Activos</span>
                                    </div>
                                    <div class="text-secondary small">Trámites</div>
                                    <div class="fs-1 fw-bold">{{ $totalProcedures }}</div>
                                </div>
                            </div>

                            <div class="col-6">
                                <div class="metric-card p-3 h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="metric-icon"><i class="ti ti-alert-triangle"></i></span>
                                        <span class="soft-badge soft-badge-amber">Atención</span>
                                    </div>
                                    <div class="text-secondary small">Pendientes doc.</div>
                                    <div class="fs-1 fw-bold">{{ $totalPendingRequirements }}</div>
                                </div>
                            </div>

                            <div class="col-6">
                                <div class="metric-card p-3 h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="metric-icon"><i class="ti ti-circle-check"></i></span>
                                        <span class="soft-badge soft-badge-green">Avance</span>
                                    </div>
                                    <div class="text-secondary small">Concluidos</div>
                                    <div class="fs-1 fw-bold">{{ $totalFinished }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if($projectsCollection->count())
    <div class="row row-cards">
        @foreach($projects as $project)
            @php
                $procedureTotal = (int) ($project->procedure_total ?? 0);
                $pendingRequirements = (int) ($project->pending_requirements ?? 0);
                $draftTotal = (int) ($project->procedure_draft ?? 0);
                $finishedTotal = (int) ($project->procedure_completed ?? 0) + (int) ($project->procedure_closed ?? 0);
                $progressPercent = $procedureTotal > 0 ? (int) round(($finishedTotal / $procedureTotal) * 100) : 0;

                $attentionLevel = $pendingRequirements > 0
                    ? ['soft-badge-amber', 'Requiere carga']
                    : ($procedureTotal > 0 ? ['soft-badge-green', 'Al corriente'] : ['soft-badge-gray', 'Sin trámites']);
            @endphp

            <div class="col-12">
                <div class="card card-soft border-0">
                    <div class="card-body p-4">
                        <div class="row g-4 align-items-start">
                            <div class="col-xl-4">
                                <div class="d-flex align-items-start justify-content-between gap-3">
                                    <div class="min-w-0">
                                        <div class="d-flex flex-wrap gap-2 mb-2">
                                            <span class="soft-badge {{ $attentionLevel[0] }}">
                                                <i class="ti ti-activity-heartbeat"></i>
                                                {{ $attentionLevel[1] }}
                                            </span>
                                        </div>

                                        <h3 class="mb-1" style="font-size:1.1rem;">
                                            {{ $project->name }}
                                        </h3>

                                        <div class="text-secondary small">
                                            {{ $project->code }} · {{ $project->project_type_name ?? 'Sin tipo' }}
                                        </div>

                                        @if($project->description)
                                            <div class="text-secondary mt-3">
                                                {{ $project->description }}
                                            </div>
                                        @else
                                            <div class="text-secondary mt-3">
                                                Proyecto registrado y listo para continuar con sus trámites y documentos.
                                            </div>
                                        @endif
                                    </div>

                                    <div class="metric-icon flex-shrink-0" style="width:3rem;height:3rem;">
                                        <i class="ti ti-briefcase"></i>
                                    </div>
                                </div>

                                <div class="mt-3 text-secondary small">
                                    Creado: {{ \Illuminate\Support\Carbon::parse($project->created_at)->format('d/m/Y H:i') }}
                                </div>
                            </div>

                            <div class="col-xl-5">
                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <div class="toolbar-card border p-3 h-100">
                                            <div class="text-secondary small">Trámites</div>
                                            <div class="fs-2 fw-bold">{{ $procedureTotal }}</div>
                                        </div>
                                    </div>

                                    <div class="col-sm-6">
                                        <div class="toolbar-card border p-3 h-100">
                                            <div class="text-secondary small">Pendientes doc.</div>
                                            <div class="fs-2 fw-bold">{{ $pendingRequirements }}</div>
                                        </div>
                                    </div>

                                    <div class="col-sm-6">
                                        <div class="toolbar-card border p-3 h-100">
                                            <div class="text-secondary small">Borrador</div>
                                            <div class="fs-2 fw-bold">{{ $draftTotal }}</div>
                                        </div>
                                    </div>

                                    <div class="col-sm-6">
                                        <div class="toolbar-card border p-3 h-100">
                                            <div class="text-secondary small">Concluidos</div>
                                            <div class="fs-2 fw-bold">{{ $finishedTotal }}</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="toolbar-card border p-3 mt-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="text-secondary small">Avance general del proyecto</div>
                                        <div class="fw-semibold">{{ $progressPercent }}%</div>
                                    </div>

                                    <div class="progress progress-sm">
                                        <div class="progress-bar" style="width: {{ $progressPercent }}%;" role="progressbar" aria-valuenow="{{ $progressPercent }}" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xl-3">
                                <div class="d-grid gap-2">
                                    <a href="{{ route('applicant.projects.requirements', ['project' => $project->id]) }}"
                                       class="btn btn-primary">
                                        <i class="ti ti-upload me-1"></i>
                                        Continuar carga
                                    </a>

                                    <a href="{{ route('applicant.procedures.mine', ['project_id' => $project->id]) }}"
                                       class="btn btn-outline-primary">
                                        <i class="ti ti-file-search me-1"></i>
                                        Ver trámites
                                    </a>
                                </div>

                                <div class="toolbar-card border p-3 mt-3">
                                    <div class="text-secondary small mb-2">Resumen rápido</div>

                                    @if($pendingRequirements > 0)
                                        <div class="d-flex align-items-start gap-2 text-warning">
                                            <i class="ti ti-alert-triangle mt-1"></i>
                                            <div class="small">
                                                Hay documentos pendientes por subir o corregir.
                                            </div>
                                        </div>
                                    @elseif($procedureTotal > 0)
                                        <div class="d-flex align-items-start gap-2 text-success">
                                            <i class="ti ti-circle-check mt-1"></i>
                                            <div class="small">
                                                El proyecto no tiene pendientes documentales inmediatos.
                                            </div>
                                        </div>
                                    @else
                                        <div class="d-flex align-items-start gap-2 text-secondary">
                                            <i class="ti ti-info-circle mt-1"></i>
                                            <div class="small">
                                                El proyecto está creado pero todavía no muestra trámites asociados.
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="card card-soft border-0">
        <div class="card-body p-5 text-center">
            <div class="mb-2">
                <span class="metric-icon"><i class="ti ti-folder-off"></i></span>
            </div>
            <h3 class="mb-1">Aún no tienes proyectos creados</h3>
            <div class="text-secondary mb-4">
                Crea tu primer proyecto para comenzar la carga de requisitos y abrir sus trámites.
            </div>

            <a href="{{ route('applicant.projects.create') }}" class="btn btn-primary">
                <i class="ti ti-folder-plus me-1"></i>
                Crear primer proyecto
            </a>
        </div>
    </div>
@endif
@endsection