@extends('layouts.portal')

@section('title', 'Validación documental')
@section('header_subtitle', '')

@push('styles')
<style>
    .validation-index{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .validation-top{
        display:grid;
        grid-template-columns:minmax(0,1.15fr) minmax(360px,.85fr);
        gap:1rem;
        align-items:stretch;
    }

    .validation-panel{
        border:1px solid rgba(15,23,42,.08);
        border-radius:20px;
        background:#fff;
        box-shadow:0 6px 20px rgba(15,23,42,.04);
        overflow:hidden;
    }

    .validation-panel-body{
        padding:1rem 1.05rem;
    }

    .validation-intro-title{
        margin:0;
        font-size:1.18rem;
        font-weight:400;
        letter-spacing:-.01em;
    }

    .validation-intro-sub{
        margin-top:.35rem;
        color:var(--tblr-secondary);
        font-size:.9rem;
        line-height:1.5;
    }

    .validation-kpis{
        margin-top:1rem;
        display:grid;
        grid-template-columns:repeat(3,minmax(0,1fr));
        gap:.75rem;
    }

    .validation-kpi{
        border:1px solid rgba(15,23,42,.08);
        border-radius:16px;
        padding:.9rem .95rem;
        background:#f9fbfd;
    }

    .validation-kpi-label{
        font-size:.73rem;
        color:var(--tblr-secondary);
        margin-bottom:.24rem;
        letter-spacing:.02em;
        text-transform:uppercase;
    }

    .validation-kpi-value{
        font-size:1.02rem;
        font-weight:500;
        line-height:1.1;
    }

    .validation-filters-head{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:.75rem;
        margin-bottom:.9rem;
    }

    .validation-filters-title{
        margin:0;
        font-size:.96rem;
        font-weight:400;
    }

    .validation-filters-sub{
        margin-top:.2rem;
        font-size:.82rem;
        color:var(--tblr-secondary);
    }

    .validation-filters{
        display:grid;
        grid-template-columns:1fr 1fr;
        gap:.75rem;
        align-items:end;
    }

    .validation-filters .validation-filter-full{
        grid-column:1 / -1;
    }

    .validation-filter-actions{
        display:flex;
        gap:.5rem;
        flex-wrap:wrap;
    }

    .validation-results{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .validation-project-block{
        border:1px solid rgba(15,23,42,.08);
        border-radius:20px;
        background:#fff;
        overflow:hidden;
        box-shadow:0 6px 20px rgba(15,23,42,.04);
    }

    .validation-project-head{
        padding:1rem 1rem .92rem;
        border-bottom:1px solid rgba(15,23,42,.06);
        background:linear-gradient(180deg, rgba(15,23,42,.02), rgba(15,23,42,0));
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:1rem;
        flex-wrap:wrap;
    }

    .validation-project-title{
        margin:0;
        font-size:1rem;
        font-weight:400;
        letter-spacing:-.01em;
    }

    .validation-project-sub{
        margin-top:.26rem;
        color:var(--tblr-secondary);
        font-size:.84rem;
    }

    .validation-project-badges{
        display:flex;
        flex-wrap:wrap;
        gap:.4rem;
    }

    .validation-index-table th{
        font-size:.73rem;
        font-weight:500;
        letter-spacing:.04em;
        color:var(--tblr-secondary);
        text-transform:uppercase;
        white-space:nowrap;
    }

    .validation-index-table td{
        vertical-align:middle;
    }

    .validation-procedure-name{
        font-weight:400;
        line-height:1.34;
    }

    .validation-subtle{
        color:var(--tblr-secondary);
        font-size:.82rem;
    }

    .validation-progress{
        min-width:126px;
    }

    .validation-progress .progress{
        height:7px;
    }

    .validation-date{
        white-space:nowrap;
    }

    .badge{
        font-weight:500;
    }

    @media (max-width: 1399.98px){
        .validation-top{
            grid-template-columns:1fr;
        }
    }

    @media (max-width: 991.98px){
        .validation-kpis{
            grid-template-columns:repeat(2,minmax(0,1fr));
        }

        .validation-filters{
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
@endpush

@section('content')
@php
    $statusMap = [
        'submitted' => ['En verificación', 'bg-blue-lt text-blue'],
        'in_review' => ['En revisión', 'bg-azure-lt text-azure'],
        'returned'  => ['Devuelto', 'bg-orange-lt text-orange'],
        'approved'  => ['Aprobado', 'bg-green-lt text-green'],
        'rejected'  => ['Rechazado', 'bg-red-lt text-red'],
        'draft'     => ['Borrador', 'bg-yellow-lt text-yellow'],
        'closed'    => ['Cerrado', 'bg-secondary-lt text-secondary'],
    ];
@endphp

<div class="validation-index">
    @if(session('ok'))
        <div class="alert alert-success mb-0">{{ session('ok') }}</div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning mb-0">{{ session('warning') }}</div>
    @endif

    <div class="validation-top">
        <div class="validation-panel">
            <div class="validation-panel-body">
                <h2 class="validation-intro-title">Validación documental</h2>
                <div class="validation-intro-sub">
                    Consulta pendientes, revisiones y devoluciones desde una sola vista.
                </div>

                <div class="validation-kpis">
                    <div class="validation-kpi">
                        <div class="validation-kpi-label">Trámites activos</div>
                        <div class="validation-kpi-value">{{ $summary['total'] ?? 0 }}</div>
                    </div>

                    <div class="validation-kpi">
                        <div class="validation-kpi-label">En verificación</div>
                        <div class="validation-kpi-value">{{ $summary['submitted'] ?? 0 }}</div>
                    </div>

                    <div class="validation-kpi">
                        <div class="validation-kpi-label">En revisión</div>
                        <div class="validation-kpi-value">{{ $summary['in_review'] ?? 0 }}</div>
                    </div>

                    <div class="validation-kpi">
                        <div class="validation-kpi-label">Devueltos</div>
                        <div class="validation-kpi-value">{{ $summary['returned'] ?? 0 }}</div>
                    </div>

                    <div class="validation-kpi">
                        <div class="validation-kpi-label">Con incidencia</div>
                        <div class="validation-kpi-value">{{ $summary['with_issues'] ?? 0 }}</div>
                    </div>

                    <div class="validation-kpi">
                        <div class="validation-kpi-label">Proyectos</div>
                        <div class="validation-kpi-value">{{ $summary['projects'] ?? 0 }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="validation-panel">
            <div class="validation-panel-body">
                <div class="validation-filters-head">
                    <div>
                        <h3 class="validation-filters-title">Filtros</h3>
                        <div class="validation-filters-sub">Ubica por folio, trámite, proyecto, fase o estado.</div>
                    </div>
                </div>

                <form method="GET" action="{{ route('portal.validation.index') }}">
                    <div class="validation-filters">
                        <div class="validation-filter-full">
                            <label class="form-label">Buscar</label>
                            <input
                                type="text"
                                name="q"
                                class="form-control"
                                placeholder="Folio, trámite, proyecto, solicitante o fase"
                                value="{{ $filters['q'] ?? '' }}"
                            >
                        </div>

                        <div>
                            <label class="form-label">Proyecto</label>
                            <select name="project_id" class="form-select">
                                <option value="0">Todos</option>
                                @foreach($projectsFilter as $project)
                                    <option value="{{ $project->id }}" {{ (int)($filters['project_id'] ?? 0) === (int)$project->id ? 'selected' : '' }}>
                                        {{ $project->name }} · {{ $project->code }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="form-label">Trámite</label>
                            <select name="procedure_type_id" class="form-select">
                                <option value="0">Todos</option>
                                @foreach($procedureTypesFilter as $type)
                                    <option value="{{ $type->id }}" {{ (int)($filters['procedure_type_id'] ?? 0) === (int)$type->id ? 'selected' : '' }}>
                                        {{ $type->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="form-label">Estado</label>
                            <select name="status" class="form-select">
                                <option value="">Todos</option>
                                <option value="submitted" {{ ($filters['status'] ?? '') === 'submitted' ? 'selected' : '' }}>En verificación</option>
                                <option value="in_review" {{ ($filters['status'] ?? '') === 'in_review' ? 'selected' : '' }}>En revisión</option>
                                <option value="returned" {{ ($filters['status'] ?? '') === 'returned' ? 'selected' : '' }}>Devuelto</option>
                                <option value="approved" {{ ($filters['status'] ?? '') === 'approved' ? 'selected' : '' }}>Aprobado</option>
                                <option value="rejected" {{ ($filters['status'] ?? '') === 'rejected' ? 'selected' : '' }}>Rechazado</option>
                            </select>
                        </div>

                        <div class="validation-filter-actions">
                            <button type="submit" class="btn btn-primary">Filtrar</button>
                            <a href="{{ route('portal.validation.index') }}" class="btn btn-outline-secondary">Limpiar</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if($groupedProcedures->count())
        <div class="validation-results">
            @foreach($groupedProcedures as $projectId => $items)
                @php
                    $project = $items->first();
                    $total = $items->count();
                    $submittedCount = $items->where('status', 'submitted')->count();
                    $reviewCount = $items->where('status', 'in_review')->count();
                    $returnedCount = $items->where('status', 'returned')->count();
                @endphp

                <div class="validation-project-block">
                    <div class="validation-project-head">
                        <div>
                            <h3 class="validation-project-title">{{ $project->project_name }}</h3>
                            <div class="validation-project-sub">
                                {{ $project->project_code }}
                                @if(!empty($project->applicant_name))
                                    · {{ $project->applicant_name }}
                                @endif
                            </div>
                        </div>

                        <div class="validation-project-badges">
                            <span class="badge bg-secondary-lt text-secondary">{{ $total }} trámite(s)</span>
                            <span class="badge bg-blue-lt text-blue">{{ $submittedCount }} en verificación</span>
                            <span class="badge bg-azure-lt text-azure">{{ $reviewCount }} en revisión</span>
                            <span class="badge bg-orange-lt text-orange">{{ $returnedCount }} devuelto(s)</span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-vcenter validation-index-table mb-0">
                            <thead>
                                <tr>
                                    <th>Folio</th>
                                    <th>Trámite</th>
                                    <th>Estado</th>
                                    <th>Fase</th>
                                    <th>Progreso</th>
                                    <th>Actualizado</th>
                                    <th class="text-end">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($items as $row)
                                    @php
                                        [$statusLabel, $statusClass] = $statusMap[$row->status] ?? [$row->status, 'bg-secondary-lt text-secondary'];
                                        $percent = $row->required_total > 0
                                            ? (int) round(($row->approved_count / $row->required_total) * 100)
                                            : 0;
                                    @endphp

                                    <tr>
                                        <td>
                                            <div>{{ $row->folio }}</div>
                                        </td>

                                        <td>
                                            <div class="validation-procedure-name">{{ $row->procedure_type_name }}</div>
                                            @if(!empty($row->title))
                                                <div class="validation-subtle">{{ $row->title }}</div>
                                            @endif
                                        </td>

                                        <td>
                                            <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                        </td>

                                        <td>
                                            <div>{{ $row->current_stage_key }}</div>
                                            @if((int) $row->issue_count > 0)
                                                <div class="validation-subtle text-orange">{{ $row->issue_count }} incidencia(s)</div>
                                            @endif
                                        </td>

                                        <td class="validation-progress">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="validation-subtle">{{ $row->approved_count }}/{{ $row->required_total }}</span>
                                                <span class="validation-subtle">{{ $percent }}%</span>
                                            </div>
                                            <div class="progress progress-sm">
                                                <div class="progress-bar" style="width: {{ $percent }}%"></div>
                                            </div>
                                        </td>

                                        <td class="validation-date">
                                            <div>{{ \Illuminate\Support\Carbon::parse($row->updated_at)->format('d/m/Y') }}</div>
                                            <div class="validation-subtle">{{ \Illuminate\Support\Carbon::parse($row->updated_at)->format('H:i') }}</div>
                                        </td>

                                        <td class="text-end">
                                            <a href="{{ route('portal.validation.show', ['procedure' => $row->id]) }}"
                                               class="btn btn-sm btn-primary">
                                                Abrir ficha
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="alert alert-warning mb-0">
            No se encontraron trámites con los filtros actuales.
        </div>
    @endif
</div>
@endsection