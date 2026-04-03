@extends('layouts.portal')

@section('title', 'Resolutivo')
@section('header_subtitle', 'Bandeja operativa agrupada por proyecto y estado de fase')

@push('styles')
<style>
    .pub-shell{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .pub-top{
        display:grid;
        grid-template-columns:minmax(0,1.05fr) minmax(360px,.95fr);
        gap:1rem;
        align-items:stretch;
    }

    .pub-panel,
    .pub-group,
    .pub-state-block{
        border:1px solid rgba(15,23,42,.08);
        border-radius:20px;
        background:#fff;
        box-shadow:0 8px 24px rgba(15,23,42,.04);
        overflow:hidden;
    }

    .pub-panel-body{
        padding:1rem 1.05rem;
    }

    .pub-title{
        margin:0;
        font-size:1.14rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.15;
    }

    .pub-sub{
        margin-top:.34rem;
        color:var(--tblr-secondary);
        font-size:.9rem;
        line-height:1.5;
    }

    .pub-kpis{
        margin-top:1rem;
        display:grid;
        grid-template-columns:repeat(4,minmax(0,1fr));
        gap:.75rem;
    }

    .pub-kpi{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        background:#fbfcfe;
        padding:.88rem .95rem;
    }

    .pub-kpi-label{
        font-size:.73rem;
        color:var(--tblr-secondary);
        margin-bottom:.18rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        line-height:1.2;
    }

    .pub-kpi-value{
        font-size:1rem;
        font-weight:500;
        line-height:1.1;
    }

    .pub-filters-head{
        margin-bottom:.85rem;
    }

    .pub-filters-title{
        margin:0;
        font-size:.98rem;
        font-weight:500;
        line-height:1.2;
    }

    .pub-filters-sub{
        margin-top:.2rem;
        color:var(--tblr-secondary);
        font-size:.84rem;
    }

    .pub-filters{
        display:grid;
        grid-template-columns:1.15fr 1fr 1fr 1fr auto;
        gap:.75rem;
        align-items:end;
    }

    .pub-filter-actions{
        display:flex;
        gap:.5rem;
        flex-wrap:wrap;
    }

    .pub-results{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .pub-group-head{
        padding:1rem 1rem .92rem;
        border-bottom:1px solid rgba(15,23,42,.06);
        background:linear-gradient(180deg, rgba(15,23,42,.02), rgba(15,23,42,0));
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:1rem;
        flex-wrap:wrap;
    }

    .pub-group-title{
        margin:0;
        font-size:1.02rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.15;
    }

    .pub-group-sub{
        margin-top:.24rem;
        font-size:.84rem;
        color:var(--tblr-secondary);
    }

    .pub-group-badges,
    .pub-state-badges{
        display:flex;
        gap:.45rem;
        flex-wrap:wrap;
    }

    .pub-group-body{
        padding:1rem;
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .pub-state-head{
        padding:.95rem 1rem .9rem;
        border-bottom:1px solid rgba(15,23,42,.06);
        background:#fbfcfe;
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:1rem;
        flex-wrap:wrap;
    }

    .pub-state-title{
        margin:0;
        font-size:.96rem;
        font-weight:500;
        line-height:1.15;
    }

    .pub-state-sub{
        margin-top:.18rem;
        color:var(--tblr-secondary);
        font-size:.82rem;
    }

    .pub-table th{
        font-size:.73rem;
        font-weight:500;
        letter-spacing:.04em;
        color:var(--tblr-secondary);
        text-transform:uppercase;
        white-space:nowrap;
    }

    .pub-table td{
        vertical-align:middle;
    }

    .pub-item-title{
        font-weight:500;
        line-height:1.3;
    }

    .pub-item-sub{
        color:var(--tblr-secondary);
        font-size:.82rem;
        line-height:1.42;
        margin-top:.14rem;
    }

    .badge{
        font-weight:500;
    }

    .btn-icon-text{
        display:inline-flex;
        align-items:center;
        gap:.45rem;
    }

    @media (max-width: 1399.98px){
        .pub-top{
            grid-template-columns:1fr;
        }
    }

    @media (max-width: 1199.98px){
        .pub-filters{
            grid-template-columns:1fr 1fr;
        }
    }

    @media (max-width: 991.98px){
        .pub-kpis{
            grid-template-columns:repeat(2,minmax(0,1fr));
        }
    }

    @media (max-width: 767.98px){
        .pub-filters{
            grid-template-columns:1fr;
        }

        .pub-kpis{
            grid-template-columns:1fr 1fr;
        }
    }

    @media (max-width: 575.98px){
        .pub-kpis{
            grid-template-columns:1fr;
        }
    }
</style>
@endpush

@section('content')
@php
    $filters = $filters ?? [
        'q' => $q ?? '',
        'scope' => $scope ?? 'pending',
        'project_id' => (int)($project_id ?? 0),
        'procedure_type_id' => (int)($procedure_type_id ?? 0),
    ];

    $projectsFilter = $projectsFilter ?? collect();
    $procedureTypesFilter = $procedureTypesFilter ?? collect();

    $pageItems = $items->getCollection();

    $groupedItems = $groupedItems ?? $pageItems
        ->groupBy(fn ($row) => $row->project_name ?: 'Sin proyecto')
        ->map(function ($projectRows) {
            return $projectRows->groupBy(function ($row) {
                return $row->current_stage_key ?: 'sin_estado';
            });
        });
@endphp

<div class="pub-shell">
    @if(session('ok'))
        <div class="alert alert-success mb-0">{{ session('ok') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger mb-0">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="pub-top">
        <div class="pub-panel">
            <div class="pub-panel-body">
                <h2 class="pub-title">Bandeja de resolutivos</h2>
                <div class="pub-sub">
                    Vista operativa agrupada por proyecto y estado para ubicar expedientes, revisar avance y entrar directo a la ficha de resolutivo.
                </div>

                <div class="pub-kpis">
                    <div class="pub-kpi">
                        <div class="pub-kpi-label">Registros visibles</div>
                        <div class="pub-kpi-value">{{ $pageItems->count() }}</div>
                    </div>

                    <div class="pub-kpi">
                        <div class="pub-kpi-label">Proyectos visibles</div>
                        <div class="pub-kpi-value">{{ $pageItems->groupBy('project_name')->count() }}</div>
                    </div>

                    <div class="pub-kpi">
                        <div class="pub-kpi-label">Pendientes</div>
                        <div class="pub-kpi-value">{{ $pageItems->where('current_stage_key', 'resolution_upload')->count() }}</div>
                    </div>

                    <div class="pub-kpi">
                        <div class="pub-kpi-label">Total filtrado</div>
                        <div class="pub-kpi-value">{{ $items->total() }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="pub-panel">
            <div class="pub-panel-body">
                <div class="pub-filters-head">
                    <h3 class="pub-filters-title">Filtros</h3>
                    <div class="pub-filters-sub">Busca por folio, proyecto, trámite o solicitante y combina con vista y catálogo.</div>
                </div>

                <form method="GET" action="{{ route('portal.resolution.index') }}">
                    <div class="pub-filters">
                        <div>
                            <label class="form-label">Buscar</label>
                            <input
                                type="text"
                                name="q"
                                class="form-control"
                                placeholder="Folio, proyecto, código, trámite o solicitante"
                                value="{{ $filters['q'] ?? '' }}"
                            >
                        </div>

                        <div>
                            <label class="form-label">Vista</label>
                            <select name="scope" class="form-select">
                                <option value="pending" {{ ($filters['scope'] ?? 'pending') === 'pending' ? 'selected' : '' }}>Pendientes</option>
                                <option value="all" {{ ($filters['scope'] ?? 'pending') === 'all' ? 'selected' : '' }}>Todos</option>
                                <option value="concluidos" {{ ($filters['scope'] ?? 'pending') === 'concluidos' ? 'selected' : '' }}>Concluidos</option>
                            </select>
                        </div>

                        <div>
                            <label class="form-label">Proyecto</label>
                            <select name="project_id" class="form-select">
                                <option value="0">Todos</option>
                                @foreach($projectsFilter as $project)
                                    <option value="{{ $project->id }}" {{ (int)($filters['project_id'] ?? 0) === (int)$project->id ? 'selected' : '' }}>
                                        {{ $project->name }}{{ !empty($project->code) ? ' · '.$project->code : '' }}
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

                        <div class="pub-filter-actions">
                            <button type="submit" class="btn btn-primary">
                                <span class="btn-icon-text">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-1" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 4h18l-7 8v6l-4 2v-8L3 4z"/>
                                    </svg>
                                    Filtrar
                                </span>
                            </button>

                            <a href="{{ route('portal.resolution.index') }}" class="btn btn-outline-secondary">Limpiar</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if($groupedItems->count())
        <div class="pub-results">
            @foreach($groupedItems as $projectName => $states)
                @php
                    $projectTotal = $states->flatten(1)->count();
                    $projectCode = optional($states->flatten(1)->first())->project_code;
                @endphp

                <div class="pub-group">
                    <div class="pub-group-head">
                        <div>
                            <h3 class="pub-group-title">{{ $projectName }}</h3>
                            <div class="pub-group-sub">
                                {{ $projectCode ?: 'Sin código' }} · expedientes agrupados por estado de fase
                            </div>
                        </div>

                        <div class="pub-group-badges">
                            <span class="badge bg-secondary-lt text-secondary">{{ $projectTotal }} registro(s)</span>
                            <span class="badge bg-azure-lt text-azure">{{ $states->count() }} grupo(s)</span>
                        </div>
                    </div>

                    <div class="pub-group-body">
                        @foreach($states as $stateKey => $stateItems)
                            @php
                                $stateRef = $stateItems->first();
                                $stateLabel = $stateRef->resolution_stage_badge['label']
                                    ?? ($stateRef->current_stage_name ?: \Illuminate\Support\Str::headline(str_replace('_', ' ', (string) $stateRef->current_stage_key)));
                                $stateClass = $stateRef->resolution_stage_badge['class'] ?? 'bg-secondary-lt text-secondary';
                            @endphp

                            <div class="pub-state-block">
                                <div class="pub-state-head">
                                    <div>
                                        <h4 class="pub-state-title">{{ $stateLabel }}</h4>
                                        <div class="pub-state-sub">Subgrupo operativo dentro del proyecto.</div>
                                    </div>

                                    <div class="pub-state-badges">
                                        <span class="badge {{ $stateClass }}">{{ $stateLabel }}</span>
                                        <span class="badge bg-secondary-lt text-secondary">{{ $stateItems->count() }} registro(s)</span>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-vcenter pub-table mb-0">
                                        <thead>
                                            <tr>
                                                <th>Folio</th>
                                                <th>Trámite</th>
                                                <th>Solicitante</th>
                                                <th>Fase actual</th>
                                                <th>Estado</th>
                                                <th class="text-end">Acción</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($stateItems as $item)
                                                <tr>
                                                    <td>
                                                        <div class="pub-item-title">{{ $item->folio }}</div>
                                                        <div class="pub-item-sub">{{ $item->project_code ?: 'Sin código' }}</div>
                                                    </td>

                                                    <td>
                                                        <div class="pub-item-title">{{ $item->procedure_type_name }}</div>
                                                        @if(!empty($item->title))
                                                            <div class="pub-item-sub">{{ $item->title }}</div>
                                                        @endif
                                                    </td>

                                                    <td>
                                                        <div>{{ $item->applicant_name ?? '—' }}</div>
                                                    </td>

                                                    <td>
                                                        <div>{{ $item->current_stage_name ?: '—' }}</div>
                                                        <div class="pub-item-sub">
                                                            Actualizado:
                                                            {{ !empty($item->updated_at) ? \Illuminate\Support\Carbon::parse($item->updated_at)->format('d/m/Y H:i') : '—' }}
                                                        </div>
                                                    </td>

                                                    <td>
                                                        <span class="badge bg-secondary-lt text-secondary">{{ $item->status }}</span>
                                                    </td>

                                                    <td class="text-end">
                                                        <a href="{{ route('portal.procedures.resolution.show', ['procedure' => $item->id]) }}"
                                                           class="btn btn-sm btn-primary">
                                                            <span class="btn-icon-text">
                                                                <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-1" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                                    <path d="M12 5l7 7-7 7"/>
                                                                    <path d="M5 12h14"/>
                                                                </svg>
                                                                Abrir
                                                            </span>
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
            @if(($filters['scope'] ?? 'pending') === 'pending')
                No hay trámites pendientes en esta fase.
            @elseif(($filters['scope'] ?? 'pending') === 'concluidos')
                No hay trámites concluidos con ese filtro.
            @else
                No hay trámites registrados para esta fase.
            @endif
        </div>
    @endif

    <div>
        {{ $items->links() }}
    </div>
</div>
@endsection