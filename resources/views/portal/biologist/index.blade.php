@extends('layouts.portal')

@section('title', 'Dictámenes / Revisión biológica')
@section('header_subtitle', 'Bandeja operativa agrupada por proyecto y estado biológico')

@push('styles')
<style>
    .biologist-shell{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .biologist-top{
        display:grid;
        grid-template-columns:minmax(0,1.05fr) minmax(360px,.95fr);
        gap:1rem;
        align-items:stretch;
    }

    .biologist-panel,
    .biologist-group,
    .biologist-state-block{
        border:1px solid rgba(15,23,42,.08);
        border-radius:20px;
        background:#fff;
        box-shadow:0 8px 24px rgba(15,23,42,.04);
        overflow:hidden;
    }

    .biologist-panel-body{
        padding:1rem 1.05rem;
    }

    .biologist-title{
        margin:0;
        font-size:1.14rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.15;
    }

    .biologist-sub{
        margin-top:.34rem;
        color:var(--tblr-secondary);
        font-size:.9rem;
        line-height:1.5;
    }

    .biologist-kpis{
        margin-top:1rem;
        display:grid;
        grid-template-columns:repeat(4,minmax(0,1fr));
        gap:.75rem;
    }

    .biologist-kpi{
        border:1px solid rgba(15,23,42,.07);
        border-radius:16px;
        background:#fbfcfe;
        padding:.88rem .95rem;
    }

    .biologist-kpi-label{
        font-size:.73rem;
        color:var(--tblr-secondary);
        margin-bottom:.18rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        line-height:1.2;
    }

    .biologist-kpi-value{
        font-size:1rem;
        font-weight:500;
        line-height:1.1;
    }

    .biologist-filters-head{
        margin-bottom:.85rem;
    }

    .biologist-filters-title{
        margin:0;
        font-size:.98rem;
        font-weight:500;
        line-height:1.2;
    }

    .biologist-filters-sub{
        margin-top:.2rem;
        color:var(--tblr-secondary);
        font-size:.84rem;
    }

    .biologist-filters{
        display:grid;
        grid-template-columns:1.15fr 1fr 1fr 1fr auto;
        gap:.75rem;
        align-items:end;
    }

    .biologist-filter-actions{
        display:flex;
        gap:.5rem;
        flex-wrap:wrap;
    }

    .biologist-results{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .biologist-group-head{
        padding:1rem 1rem .92rem;
        border-bottom:1px solid rgba(15,23,42,.06);
        background:linear-gradient(180deg, rgba(15,23,42,.02), rgba(15,23,42,0));
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:1rem;
        flex-wrap:wrap;
    }

    .biologist-group-title{
        margin:0;
        font-size:1.02rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.15;
    }

    .biologist-group-sub{
        margin-top:.24rem;
        font-size:.84rem;
        color:var(--tblr-secondary);
    }

    .biologist-group-badges,
    .biologist-state-badges{
        display:flex;
        gap:.45rem;
        flex-wrap:wrap;
    }

    .biologist-group-body{
        padding:1rem;
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .biologist-state-head{
        padding:.95rem 1rem .9rem;
        border-bottom:1px solid rgba(15,23,42,.06);
        background:#fbfcfe;
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:1rem;
        flex-wrap:wrap;
    }

    .biologist-state-title{
        margin:0;
        font-size:.96rem;
        font-weight:500;
        line-height:1.15;
    }

    .biologist-state-sub{
        margin-top:.18rem;
        color:var(--tblr-secondary);
        font-size:.82rem;
    }

    .biologist-table th{
        font-size:.73rem;
        font-weight:500;
        letter-spacing:.04em;
        color:var(--tblr-secondary);
        text-transform:uppercase;
        white-space:nowrap;
    }

    .biologist-table td{
        vertical-align:middle;
    }

    .biologist-item-title{
        font-weight:500;
        line-height:1.3;
    }

    .biologist-item-sub{
        color:var(--tblr-secondary);
        font-size:.82rem;
        line-height:1.42;
        margin-top:.14rem;
    }

    .badge{
        font-weight:500;
    }

    @media (max-width: 1399.98px){
        .biologist-top{
            grid-template-columns:1fr;
        }
    }

    @media (max-width: 1199.98px){
        .biologist-filters{
            grid-template-columns:1fr 1fr;
        }
    }

    @media (max-width: 991.98px){
        .biologist-kpis{
            grid-template-columns:repeat(2,minmax(0,1fr));
        }
    }

    @media (max-width: 767.98px){
        .biologist-filters{
            grid-template-columns:1fr;
        }

        .biologist-kpis{
            grid-template-columns:1fr 1fr;
        }
    }

    @media (max-width: 575.98px){
        .biologist-kpis{
            grid-template-columns:1fr;
        }
    }
</style>
@endpush

@section('content')
@php
    $pageItems = $items->getCollection();
@endphp

<div class="biologist-shell">
    @if(session('ok'))
        <div class="alert alert-success mb-0">{{ session('ok') }}</div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning mb-0">{{ session('warning') }}</div>
    @endif

    <div class="biologist-top">
        <div class="biologist-panel">
            <div class="biologist-panel-body">
                <h2 class="biologist-title">Bandeja de revisión biológica</h2>
                <div class="biologist-sub">
                    Vista operativa agrupada por proyecto y estado biológico para ubicar expedientes, pagos y dictámenes con menos ruido visual.
                </div>

                <div class="biologist-kpis">
                    <div class="biologist-kpi">
                        <div class="biologist-kpi-label">Registros visibles</div>
                        <div class="biologist-kpi-value">{{ $pageItems->count() }}</div>
                    </div>

                    <div class="biologist-kpi">
                        <div class="biologist-kpi-label">Proyectos visibles</div>
                        <div class="biologist-kpi-value">{{ $pageItems->groupBy('project_name')->count() }}</div>
                    </div>

                    <div class="biologist-kpi">
                        <div class="biologist-kpi-label">Pendientes</div>
                        <div class="biologist-kpi-value">{{ $pageItems->where('current_stage_key', 'biologist_review')->count() }}</div>
                    </div>

                    <div class="biologist-kpi">
                        <div class="biologist-kpi-label">Total filtrado</div>
                        <div class="biologist-kpi-value">{{ $items->total() }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="biologist-panel">
            <div class="biologist-panel-body">
                <div class="biologist-filters-head">
                    <h3 class="biologist-filters-title">Filtros</h3>
                    <div class="biologist-filters-sub">Busca por folio, proyecto, trámite, solicitante o combina con vista y catálogo.</div>
                </div>

                <form method="GET" action="{{ route('portal.biologist.index') }}">
                    <div class="biologist-filters">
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
                                <option value="dictaminados" {{ ($filters['scope'] ?? 'pending') === 'dictaminados' ? 'selected' : '' }}>Dictaminados</option>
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

                        <div class="biologist-filter-actions">
                            <button type="submit" class="btn btn-primary">Filtrar</button>
                            <a href="{{ route('portal.biologist.index') }}" class="btn btn-outline-secondary">Limpiar</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if($groupedItems->count())
        <div class="biologist-results">
            @foreach($groupedItems as $projectName => $states)
                @php
                    $projectTotal = $states->flatten(1)->count();
                    $projectCode = optional($states->flatten(1)->first())->project_code;
                @endphp

                <div class="biologist-group">
                    <div class="biologist-group-head">
                        <div>
                            <h3 class="biologist-group-title">{{ $projectName }}</h3>
                            <div class="biologist-group-sub">
                                {{ $projectCode ?: 'Sin código' }} · expedientes agrupados por estado biológico
                            </div>
                        </div>

                        <div class="biologist-group-badges">
                            <span class="badge bg-secondary-lt text-secondary">{{ $projectTotal }} registro(s)</span>
                            <span class="badge bg-azure-lt text-azure">{{ $states->count() }} grupo(s)</span>
                        </div>
                    </div>

                    <div class="biologist-group-body">
                        @foreach($states as $stateKey => $stateItems)
                            @php
                                $stateRef = $stateItems->first();
                            @endphp

                            <div class="biologist-state-block">
                                <div class="biologist-state-head">
                                    <div>
                                        <h4 class="biologist-state-title">{{ $stateRef->biologist_stage_badge['label'] ?? 'Estado' }}</h4>
                                        <div class="biologist-state-sub">Subgrupo operativo dentro del proyecto.</div>
                                    </div>

                                    <div class="biologist-state-badges">
                                        <span class="badge {{ $stateRef->biologist_stage_badge['class'] ?? 'bg-secondary-lt text-secondary' }}">
                                            {{ $stateRef->biologist_stage_badge['label'] ?? 'Estado' }}
                                        </span>
                                        <span class="badge bg-secondary-lt text-secondary">{{ $stateItems->count() }} registro(s)</span>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-vcenter biologist-table mb-0">
                                        <thead>
                                            <tr>
                                                <th>Folio</th>
                                                <th>Trámite</th>
                                                <th>Solicitante</th>
                                                <th>Etapa actual</th>
                                                <th>Plazo</th>
                                                <th class="text-center">Pagos</th>
                                                <th class="text-center">Dictamen</th>
                                                <th class="text-end">Acción</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($stateItems as $item)
                                                <tr>
                                                    <td>
                                                        <div class="biologist-item-title">{{ $item->folio }}</div>
                                                        <div class="biologist-item-sub">{{ $item->status }}</div>
                                                    </td>

                                                    <td>
                                                        <div class="biologist-item-title">{{ $item->procedure_type_name }}</div>
                                                        @if(!empty($item->title))
                                                            <div class="biologist-item-sub">{{ $item->title }}</div>
                                                        @endif
                                                    </td>

                                                    <td>
                                                        <div>{{ $item->applicant_name ?? '—' }}</div>
                                                    </td>

                                                    <td>
                                                        <div>{{ $item->current_stage_label ?: '—' }}</div>
                                                        <div class="biologist-item-sub">{{ $item->current_stage_key ?: '—' }}</div>
                                                    </td>

                                                    <td>
                                                        @if($item->current_stage_key === 'biologist_review' && $item->timer)
                                                            <span class="badge {{ $item->timer['class'] }}">{{ $item->timer['label'] }}</span>
                                                            <div class="biologist-item-sub mt-1">{{ $item->timer['text'] }}</div>
                                                            <div class="biologist-item-sub">
                                                                Vence: {{ \Illuminate\Support\Carbon::parse($item->biologist_due_at)->format('d/m/Y H:i') }}
                                                            </div>
                                                        @elseif(!empty($item->biologist_completed_at))
                                                            <span class="badge bg-green-lt text-green">Dictaminado</span>
                                                            <div class="biologist-item-sub mt-1">
                                                                {{ \Illuminate\Support\Carbon::parse($item->biologist_completed_at)->format('d/m/Y H:i') }}
                                                            </div>
                                                        @else
                                                            <span class="text-secondary">—</span>
                                                        @endif
                                                    </td>

                                                    <td class="text-center">{{ (int) $item->payments_count }}</td>

                                                    <td class="text-center">
                                                        @if($item->biologist_dictamen_attachment_id)
                                                            <span class="badge bg-green-lt text-green">Cargado</span>
                                                        @else
                                                            <span class="badge bg-warning-lt text-warning">Pendiente</span>
                                                        @endif
                                                    </td>

                                                    <td class="text-end">
                                                        <a href="{{ route('portal.biologist.show', ['procedure' => $item->id]) }}"
                                                           class="btn btn-sm btn-primary">
                                                            Abrir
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
                No hay trámites pendientes en revisión biológica.
            @elseif(($filters['scope'] ?? 'pending') === 'dictaminados')
                No hay trámites dictaminados con ese filtro.
            @else
                No hay trámites registrados en revisión biológica.
            @endif
        </div>
    @endif

    <div>
        {{ $items->links() }}
    </div>
</div>
@endsection