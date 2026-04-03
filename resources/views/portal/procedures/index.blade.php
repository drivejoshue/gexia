@extends('layouts.portal')

@section('title', 'Trámites')
@section('header_subtitle', 'Listado operativo agrupado por proyecto y estado')

@section('workspace_header_actions')
    <a href="{{ route('portal.procedures.create') }}" class="btn btn-primary">
        Nuevo trámite
    </a>
@endsection

@push('styles')
<style>
    .procedures-shell{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .procedures-top{
        display:grid;
        grid-template-columns:minmax(0,1.1fr) minmax(360px,.9fr);
        gap:1rem;
        align-items:stretch;
    }

    .procedures-panel,
    .procedures-group,
    .procedures-status-block{
        border:1px solid rgba(15,23,42,.08);
        border-radius:20px;
        background:#fff;
        box-shadow:0 8px 24px rgba(15,23,42,.04);
        overflow:hidden;
    }

    .procedures-panel-body{
        padding:1rem 1.05rem;
    }

    .procedures-title{
        margin:0;
        font-size:1.14rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.15;
    }

    .procedures-sub{
        margin-top:.34rem;
        color:var(--tblr-secondary);
        font-size:.9rem;
        line-height:1.5;
    }

    .procedures-kpis{
        margin-top:1rem;
        display:grid;
        grid-template-columns:repeat(4,minmax(0,1fr));
        gap:.75rem;
    }

    .procedures-kpi{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        background:#fbfcfe;
        padding:.88rem .95rem;
    }

    .procedures-kpi-label{
        font-size:.73rem;
        color:var(--tblr-secondary);
        margin-bottom:.18rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        line-height:1.2;
    }

    .procedures-kpi-value{
        font-size:1rem;
        font-weight:500;
        line-height:1.1;
    }

    .procedures-filters-head{
        margin-bottom:.85rem;
    }

    .procedures-filters-title{
        margin:0;
        font-size:.98rem;
        font-weight:500;
        line-height:1.2;
    }

    .procedures-filters-sub{
        margin-top:.2rem;
        color:var(--tblr-secondary);
        font-size:.84rem;
    }

    .procedures-filters{
        display:grid;
        grid-template-columns:1.15fr 1fr 1fr 1fr auto;
        gap:.75rem;
        align-items:end;
    }

    .procedures-filter-actions{
        display:flex;
        gap:.5rem;
        flex-wrap:wrap;
    }

    .procedures-results{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .procedures-group-head{
        padding:1rem 1rem .92rem;
        border-bottom:1px solid rgba(15,23,42,.06);
        background:linear-gradient(180deg, rgba(15,23,42,.02), rgba(15,23,42,0));
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:1rem;
        flex-wrap:wrap;
    }

    .procedures-group-title{
        margin:0;
        font-size:1.02rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.15;
    }

    .procedures-group-sub{
        margin-top:.24rem;
        font-size:.84rem;
        color:var(--tblr-secondary);
    }

    .procedures-group-badges,
    .procedures-status-badges{
        display:flex;
        gap:.45rem;
        flex-wrap:wrap;
    }

    .procedures-group-body{
        padding:1rem;
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .procedures-status-head{
        padding:.95rem 1rem .9rem;
        border-bottom:1px solid rgba(15,23,42,.06);
        background:#fbfcfe;
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:1rem;
        flex-wrap:wrap;
    }

    .procedures-status-title{
        margin:0;
        font-size:.96rem;
        font-weight:500;
        line-height:1.15;
    }

    .procedures-status-sub{
        margin-top:.18rem;
        color:var(--tblr-secondary);
        font-size:.82rem;
    }

    .procedures-table th{
        font-size:.73rem;
        font-weight:500;
        letter-spacing:.04em;
        color:var(--tblr-secondary);
        text-transform:uppercase;
        white-space:nowrap;
    }

    .procedures-table td{
        vertical-align:middle;
    }

    .procedures-item-title{
        font-weight:500;
        line-height:1.3;
    }

    .procedures-item-sub{
        color:var(--tblr-secondary);
        font-size:.82rem;
        line-height:1.42;
        margin-top:.14rem;
    }

    .badge{
        font-weight:500;
    }

    @media (max-width: 1399.98px){
        .procedures-top{
            grid-template-columns:1fr;
        }
    }

    @media (max-width: 1199.98px){
        .procedures-filters{
            grid-template-columns:1fr 1fr;
        }
    }

    @media (max-width: 991.98px){
        .procedures-kpis{
            grid-template-columns:repeat(2,minmax(0,1fr));
        }
    }

    @media (max-width: 767.98px){
        .procedures-filters{
            grid-template-columns:1fr;
        }

        .procedures-kpis{
            grid-template-columns:1fr 1fr;
        }
    }

    @media (max-width: 575.98px){
        .procedures-kpis{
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

    $pageItems = $items->getCollection();
@endphp

<div class="procedures-shell">
    @if(session('ok'))
        <div class="alert alert-success mb-0">{{ session('ok') }}</div>
    @endif

    <div class="procedures-top">
        <div class="procedures-panel">
            <div class="procedures-panel-body">
                <h2 class="procedures-title">Trámites operativos</h2>
                <div class="procedures-sub">
                    Vista agrupada por proyecto y estado para ubicar expedientes, responsables y avance sin perder contexto.
                </div>

                <div class="procedures-kpis">
                    <div class="procedures-kpi">
                        <div class="procedures-kpi-label">Expedientes</div>
                        <div class="procedures-kpi-value">{{ $pageItems->count() }}</div>
                    </div>

                    <div class="procedures-kpi">
                        <div class="procedures-kpi-label">Proyectos visibles</div>
                        <div class="procedures-kpi-value">{{ $pageItems->groupBy('project_name')->count() }}</div>
                    </div>

                    <div class="procedures-kpi">
                        <div class="procedures-kpi-label">Estados visibles</div>
                        <div class="procedures-kpi-value">{{ $pageItems->groupBy('status')->count() }}</div>
                    </div>

                    <div class="procedures-kpi">
                        <div class="procedures-kpi-label">Página</div>
                        <div class="procedures-kpi-value">{{ $items->currentPage() }} / {{ max($items->lastPage(), 1) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="procedures-panel">
            <div class="procedures-panel-body">
                <div class="procedures-filters-head">
                    <h3 class="procedures-filters-title">Filtros</h3>
                    <div class="procedures-filters-sub">Busca por folio, proyecto, trámite, sitio, etapa, solicitante o estado.</div>
                </div>

                <form method="GET" action="{{ route('portal.procedures.index') }}">
                    <div class="procedures-filters">
                        <div>
                            <label class="form-label">Buscar</label>
                            <input
                                type="text"
                                name="q"
                                class="form-control"
                                placeholder="Folio, proyecto, trámite, sitio o solicitante"
                                value="{{ $filters['q'] ?? '' }}"
                            >
                        </div>

                        <div>
                            <label class="form-label">Proyecto</label>
                            <select name="project_id" class="form-select">
                                <option value="0">Todos</option>
                                @foreach($projectsFilter as $project)
                                    <option value="{{ $project->id }}" {{ (int)($filters['project_id'] ?? 0) === (int)$project->id ? 'selected' : '' }}>
                                        {{ $project->name }}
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
                                @foreach($statusOptions as $statusKey => $statusLabel)
                                    <option value="{{ $statusKey }}" {{ ($filters['status'] ?? '') === $statusKey ? 'selected' : '' }}>
                                        {{ $statusLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="procedures-filter-actions">
                            <button type="submit" class="btn btn-primary">Filtrar</button>
                            <a href="{{ route('portal.procedures.index') }}" class="btn btn-outline-secondary">Limpiar</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if($groupedItems->count())
        <div class="procedures-results">
            @foreach($groupedItems as $projectName => $statuses)
                @php
                    $projectTotal = $statuses->flatten(1)->count();
                @endphp

                <div class="procedures-group">
                    <div class="procedures-group-head">
                        <div>
                            <h3 class="procedures-group-title">{{ $projectName }}</h3>
                            <div class="procedures-group-sub">Expedientes agrupados por estado operativo.</div>
                        </div>

                        <div class="procedures-group-badges">
                            <span class="badge bg-secondary-lt text-secondary">{{ $projectTotal }} expediente(s)</span>
                            <span class="badge bg-azure-lt text-azure">{{ $statuses->count() }} estado(s)</span>
                        </div>
                    </div>

                    <div class="procedures-group-body">
                        @foreach($statuses as $statusKey => $statusItems)
                            @php
                                [$statusClass, $statusLabel] = $statusMap[$statusKey] ?? ['bg-secondary-lt text-secondary', $statusKey];
                            @endphp

                            <div class="procedures-status-block">
                                <div class="procedures-status-head">
                                    <div>
                                        <h4 class="procedures-status-title">{{ $statusLabel }}</h4>
                                        <div class="procedures-status-sub">Estado actual del grupo.</div>
                                    </div>

                                    <div class="procedures-status-badges">
                                        <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                        <span class="badge bg-secondary-lt text-secondary">{{ $statusItems->count() }} registro(s)</span>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-vcenter procedures-table mb-0">
                                        <thead>
                                            <tr>
                                                <th>Folio</th>
                                                <th>Trámite</th>
                                                <th>Sitio</th>
                                                <th>Etapa</th>
                                                <th>Solicitó</th>
                                                <th>Actualizado</th>
                                                <th class="text-end">Acción</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        @foreach($statusItems as $item)
                                            <tr>
                                                <td>
                                                    <div class="procedures-item-title">{{ $item->folio }}</div>
                                                </td>

                                                <td>
                                                    <div class="procedures-item-title">{{ $item->procedure_type_name ?: '—' }}</div>
                                                    @if(!empty($item->title))
                                                        <div class="procedures-item-sub">{{ $item->title }}</div>
                                                    @endif
                                                </td>

                                                <td>
                                                    <div>{{ $item->site_name ?: '—' }}</div>
                                                </td>

                                                <td>
                                                    <span class="badge bg-secondary-lt text-secondary">
                                                        {{ $item->current_stage_key ?: '—' }}
                                                    </span>
                                                </td>

                                                <td>
                                                    <div>{{ $item->requested_by_name ?: '—' }}</div>
                                                </td>

                                                <td>
                                                    <div>{{ \Illuminate\Support\Carbon::parse($item->updated_at)->format('d/m/Y') }}</div>
                                                    <div class="procedures-item-sub">{{ \Illuminate\Support\Carbon::parse($item->updated_at)->format('H:i') }}</div>
                                                </td>

                                                <td class="text-end">
                                                    <a href="{{ route('portal.procedures.show', ['id' => $item->id]) }}" class="btn btn-primary btn-sm">
                                                        Abrir expediente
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
                </div>
            @endforeach
        </div>
    @else
        <div class="alert alert-warning mb-0">
            No hay trámites registrados con los filtros actuales.
        </div>
    @endif

    <div>
        {{ $items->links() }}
    </div>
</div>
@endsection