@extends('layouts.portal')

@section('title', 'Presentación, orden de pago y acuse')
@section('header_subtitle', 'Bandeja operativa agrupada por proyecto y estado de fase')

@push('styles')
<style>
    .filing-shell{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .filing-top{
        display:grid;
        grid-template-columns:minmax(0,1.05fr) minmax(360px,.95fr);
        gap:1rem;
        align-items:stretch;
    }

    .filing-panel,
    .filing-group,
    .filing-state-block{
        border:1px solid rgba(15,23,42,.08);
        border-radius:20px;
        background:#fff;
        box-shadow:0 8px 24px rgba(15,23,42,.04);
        overflow:hidden;
    }

    .filing-panel-body{
        padding:1rem 1.05rem;
    }

    .filing-title{
        margin:0;
        font-size:1.14rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.15;
    }

    .filing-sub{
        margin-top:.34rem;
        color:var(--tblr-secondary);
        font-size:.9rem;
        line-height:1.5;
    }

    .filing-kpis{
        margin-top:1rem;
        display:grid;
        grid-template-columns:repeat(4,minmax(0,1fr));
        gap:.75rem;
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
        font-size:1rem;
        font-weight:500;
        line-height:1.1;
    }

    .filing-filters-head{
        margin-bottom:.85rem;
    }

    .filing-filters-title{
        margin:0;
        font-size:.98rem;
        font-weight:500;
        line-height:1.2;
    }

    .filing-filters-sub{
        margin-top:.2rem;
        color:var(--tblr-secondary);
        font-size:.84rem;
    }

    .filing-filters{
        display:grid;
        grid-template-columns:1.15fr 1fr 1fr 1fr auto;
        gap:.75rem;
        align-items:end;
    }

    .filing-filter-actions{
        display:flex;
        gap:.5rem;
        flex-wrap:wrap;
    }

    .filing-results{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .filing-group-head{
        padding:1rem 1rem .92rem;
        border-bottom:1px solid rgba(15,23,42,.06);
        background:linear-gradient(180deg, rgba(15,23,42,.02), rgba(15,23,42,0));
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:1rem;
        flex-wrap:wrap;
    }

    .filing-group-title{
        margin:0;
        font-size:1.02rem;
        font-weight:500;
        letter-spacing:-.01em;
        line-height:1.15;
    }

    .filing-group-sub{
        margin-top:.24rem;
        font-size:.84rem;
        color:var(--tblr-secondary);
    }

    .filing-group-badges,
    .filing-state-badges{
        display:flex;
        gap:.45rem;
        flex-wrap:wrap;
    }

    .filing-group-body{
        padding:1rem;
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .filing-state-head{
        padding:.95rem 1rem .9rem;
        border-bottom:1px solid rgba(15,23,42,.06);
        background:#fbfcfe;
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:1rem;
        flex-wrap:wrap;
    }

    .filing-state-title{
        margin:0;
        font-size:.96rem;
        font-weight:500;
        line-height:1.15;
    }

    .filing-state-sub{
        margin-top:.18rem;
        color:var(--tblr-secondary);
        font-size:.82rem;
    }

    .filing-table th{
        font-size:.73rem;
        font-weight:500;
        letter-spacing:.04em;
        color:var(--tblr-secondary);
        text-transform:uppercase;
        white-space:nowrap;
    }

    .filing-table td{
        vertical-align:middle;
    }

    .filing-item-title{
        font-weight:500;
        line-height:1.3;
    }

    .filing-item-sub{
        color:var(--tblr-secondary);
        font-size:.82rem;
        line-height:1.42;
        margin-top:.14rem;
    }

    .badge{
        font-weight:500;
    }

    @media (max-width: 1399.98px){
        .filing-top{
            grid-template-columns:1fr;
        }
    }

    @media (max-width: 1199.98px){
        .filing-filters{
            grid-template-columns:1fr 1fr;
        }
    }

    @media (max-width: 991.98px){
        .filing-kpis{
            grid-template-columns:repeat(2,minmax(0,1fr));
        }
    }

    @media (max-width: 767.98px){
        .filing-filters{
            grid-template-columns:1fr;
        }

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
@endpush

@section('content')
@php
    $pageItems = $items->getCollection();
@endphp

<div class="filing-shell">
    @if(session('ok'))
        <div class="alert alert-success mb-0">{{ session('ok') }}</div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning mb-0">{{ session('warning') }}</div>
    @endif

    <div class="filing-top">
        <div class="filing-panel">
            <div class="filing-panel-body">
                <h2 class="filing-title">Bandeja de presentación / pago / acuse</h2>
                <div class="filing-sub">
                    Vista operativa agrupada por proyecto y estado de la fase para ubicar expedientes, pagos y vencimientos sin ruido visual.
                </div>

                <div class="filing-kpis">
                    <div class="filing-kpi">
                        <div class="filing-kpi-label">Registros visibles</div>
                        <div class="filing-kpi-value">{{ $pageItems->count() }}</div>
                    </div>

                    <div class="filing-kpi">
                        <div class="filing-kpi-label">Proyectos visibles</div>
                        <div class="filing-kpi-value">{{ $pageItems->groupBy('project_name')->count() }}</div>
                    </div>

                    <div class="filing-kpi">
                        <div class="filing-kpi-label">Pendientes</div>
                        <div class="filing-kpi-value">{{ $pageItems->where('current_stage_key', 'filing_and_payment')->count() }}</div>
                    </div>

                    <div class="filing-kpi">
                        <div class="filing-kpi-label">Total filtrado</div>
                        <div class="filing-kpi-value">{{ $items->total() }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="filing-panel">
            <div class="filing-panel-body">
                <div class="filing-filters-head">
                    <h3 class="filing-filters-title">Filtros</h3>
                    <div class="filing-filters-sub">Busca por folio, proyecto, trámite, solicitante o combina con vista y catálogo.</div>
                </div>

                <form method="GET" action="{{ route('portal.filing-and-payment.index') }}">
                    <div class="filing-filters">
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

                        <div class="filing-filter-actions">
                            <button type="submit" class="btn btn-primary">Filtrar</button>
                            <a href="{{ route('portal.filing-and-payment.index') }}" class="btn btn-outline-secondary">Limpiar</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if($groupedItems->count())
        <div class="filing-results">
            @foreach($groupedItems as $projectName => $states)
                @php
                    $projectTotal = $states->flatten(1)->count();
                    $projectCode = optional($states->flatten(1)->first())->project_code;
                @endphp

                <div class="filing-group">
                    <div class="filing-group-head">
                        <div>
                            <h3 class="filing-group-title">{{ $projectName }}</h3>
                            <div class="filing-group-sub">
                                {{ $projectCode ?: 'Sin código' }} · expedientes agrupados por estado de fase
                            </div>
                        </div>

                        <div class="filing-group-badges">
                            <span class="badge bg-secondary-lt text-secondary">{{ $projectTotal }} registro(s)</span>
                            <span class="badge bg-azure-lt text-azure">{{ $states->count() }} grupo(s)</span>
                        </div>
                    </div>

                    <div class="filing-group-body">
                        @foreach($states as $stateKey => $stateItems)
                            @php
                                $stateRef = $stateItems->first();
                            @endphp

                            <div class="filing-state-block">
                                <div class="filing-state-head">
                                    <div>
                                        <h4 class="filing-state-title">{{ $stateRef->filing_stage_badge['label'] ?? 'Estado' }}</h4>
                                        <div class="filing-state-sub">Subgrupo operativo dentro del proyecto.</div>
                                    </div>

                                    <div class="filing-state-badges">
                                        <span class="badge {{ $stateRef->filing_stage_badge['class'] ?? 'bg-secondary-lt text-secondary' }}">
                                            {{ $stateRef->filing_stage_badge['label'] ?? 'Estado' }}
                                        </span>
                                        <span class="badge bg-secondary-lt text-secondary">{{ $stateItems->count() }} registro(s)</span>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-vcenter filing-table mb-0">
                                        <thead>
                                            <tr>
                                                <th>Folio</th>
                                                <th>Trámite</th>
                                                <th>Solicitante</th>
                                                <th>Etapa actual</th>
                                                <th>Plazo</th>
                                                <th class="text-center">Pagos</th>
                                                <th class="text-end">Acción</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($stateItems as $item)
                                                <tr>
                                                    <td>
                                                        <div class="filing-item-title">{{ $item->folio }}</div>
                                                        <div class="filing-item-sub">{{ $item->status }}</div>
                                                    </td>

                                                    <td>
                                                        <div class="filing-item-title">{{ $item->procedure_type_name }}</div>
                                                        @if(!empty($item->title))
                                                            <div class="filing-item-sub">{{ $item->title }}</div>
                                                        @endif
                                                    </td>

                                                    <td>
                                                        <div>{{ $item->applicant_name ?? '—' }}</div>
                                                    </td>

                                                    <td>
                                                        <div>{{ $item->current_stage_label ?: '—' }}</div>
                                                        <div class="filing-item-sub">{{ $item->current_stage_key ?: '—' }}</div>
                                                    </td>

                                                    <td>
                                                        @if($item->current_stage_key === 'filing_and_payment' && $item->timer)
                                                            <span class="badge {{ $item->timer['class'] }}">{{ $item->timer['label'] }}</span>
                                                            <div class="filing-item-sub mt-1">{{ $item->timer['text'] }}</div>
                                                            <div class="filing-item-sub">
                                                                Vence: {{ \Illuminate\Support\Carbon::parse($item->filing_due_at)->format('d/m/Y H:i') }}
                                                            </div>
                                                        @elseif(!empty($item->filing_completed_at))
                                                            <span class="badge bg-green-lt text-green">Concluida</span>
                                                            <div class="filing-item-sub mt-1">
                                                                {{ \Illuminate\Support\Carbon::parse($item->filing_completed_at)->format('d/m/Y H:i') }}
                                                            </div>
                                                        @else
                                                            <span class="text-secondary">—</span>
                                                        @endif
                                                    </td>

                                                    <td class="text-center">{{ (int) ($item->payments_count ?? 0) }}</td>

                                                    <td class="text-end">
                                                        <a href="{{ route('portal.procedures.filing-and-payment.show', ['procedure' => $item->id]) }}"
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