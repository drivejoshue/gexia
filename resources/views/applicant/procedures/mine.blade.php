@extends('layouts.applicant')

@section('title', 'Mis trámites')

@section('content')
@php
    $statusMap = [
        'draft'     => ['Borrador', 'bg-yellow-lt text-yellow'],
        'returned'  => ['Devuelto para corrección', 'bg-orange-lt text-orange'],
        'submitted' => ['En verificación', 'bg-blue-lt text-blue'],
        'in_review' => ['En proceso', 'bg-azure-lt text-azure'],
        'approved'  => ['Aprobado', 'bg-green-lt text-green'],
        'rejected'  => ['Rechazado', 'bg-red-lt text-red'],
        'completed' => ['Completado', 'bg-green-lt text-green'],
        'closed'    => ['Cerrado', 'bg-secondary-lt text-secondary'],
    ];
@endphp

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <div class="page-pretitle">Portal del solicitante</div>
        <h2 class="page-title mb-1">Mis trámites</h2>
        <div class="text-secondary">
            Seguimiento de trámites agrupados por proyecto. Aquí puedes ver en qué fase va cada uno y abrir su expediente.
        </div>
    </div>

    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('applicant.projects.index') }}" class="btn btn-outline-secondary">
            Mis proyectos
        </a>
        <a href="{{ route('applicant.procedures.index') }}" class="btn btn-primary">
            Trámites disponibles
        </a>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('applicant.procedures.mine') }}">
            <div class="row g-2 align-items-end">
                <div class="col-lg-4">
                    <label class="form-label">Buscar</label>
                    <input
                        type="text"
                        name="q"
                        class="form-control"
                        placeholder="Proyecto, folio, trámite o fase..."
                        value="{{ $filters['q'] ?? '' }}"
                    >
                </div>

                <div class="col-lg-3">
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

                <div class="col-lg-3">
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

                <div class="col-lg-2">
                    <label class="form-label">Estado</label>
                    <select name="status" class="form-select">
                        <option value="">Todos</option>
                        <option value="submitted" {{ ($filters['status'] ?? '') === 'submitted' ? 'selected' : '' }}>En verificación</option>
                        <option value="in_review" {{ ($filters['status'] ?? '') === 'in_review' ? 'selected' : '' }}>En proceso</option>
                        <option value="returned" {{ ($filters['status'] ?? '') === 'returned' ? 'selected' : '' }}>Devuelto</option>
                        <option value="approved" {{ ($filters['status'] ?? '') === 'approved' ? 'selected' : '' }}>Aprobado</option>
                        <option value="rejected" {{ ($filters['status'] ?? '') === 'rejected' ? 'selected' : '' }}>Rechazado</option>
                        <option value="completed" {{ ($filters['status'] ?? '') === 'completed' ? 'selected' : '' }}>Completado</option>
                        <option value="closed" {{ ($filters['status'] ?? '') === 'closed' ? 'selected' : '' }}>Cerrado</option>
                    </select>
                </div>

                <div class="col-12">
                    <div class="d-flex gap-2 mt-2">
                        <button type="submit" class="btn btn-primary">
                            Filtrar
                        </button>

                        <a href="{{ route('applicant.procedures.mine') }}" class="btn btn-outline-secondary">
                            Limpiar
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@if($groupedProcedures->count())
    <div class="row row-cards">
        @foreach($groupedProcedures as $projectId => $items)
            @php
                $project = $items->first();

                $total = $items->count();
                $submittedCount = $items->where('status', 'submitted')->count();
                $reviewCount = $items->where('status', 'in_review')->count();
                $returnedCount = $items->where('status', 'returned')->count();
                $approvedCount = $items->where('status', 'approved')->count();
                $rejectedCount = $items->where('status', 'rejected')->count();
                $completedCount = $items->where('status', 'completed')->count();
                $closedCount = $items->where('status', 'closed')->count();
            @endphp

            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-start gap-3 flex-wrap">
                        <div>
                            <h3 class="card-title mb-1">{{ $project->project_name }}</h3>
                            <div class="text-secondary small">
                                Código: {{ $project->project_code }}
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge bg-secondary-lt text-secondary">{{ $total }} trámites</span>

                            @if($submittedCount)
                                <span class="badge bg-blue-lt text-blue">{{ $submittedCount }} en verificación</span>
                            @endif

                            @if($reviewCount)
                                <span class="badge bg-azure-lt text-azure">{{ $reviewCount }} en proceso</span>
                            @endif

                            @if($returnedCount)
                                <span class="badge bg-orange-lt text-orange">{{ $returnedCount }} devueltos</span>
                            @endif

                            @if($approvedCount)
                                <span class="badge bg-green-lt text-green">{{ $approvedCount }} aprobados</span>
                            @endif

                            @if($rejectedCount)
                                <span class="badge bg-red-lt text-red">{{ $rejectedCount }} rechazados</span>
                            @endif

                            @if($completedCount)
                                <span class="badge bg-green-lt text-green">{{ $completedCount }} completados</span>
                            @endif

                            @if($closedCount)
                                <span class="badge bg-secondary-lt text-secondary">{{ $closedCount }} cerrados</span>
                            @endif
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-vcenter card-table">
                            <thead>
                                <tr>
                                    <th>Trámite</th>
                                    <th>Folio</th>
                                    <th>Estado</th>
                                    <th>Fase actual</th>
                                    <th>Historial</th>
                                    <th>Último movimiento</th>
                                    <th class="text-end">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($items as $row)
                                    @php
                                        [$statusLabel, $statusClass] = $statusMap[$row->status] ?? [$row->status, 'bg-secondary-lt text-secondary'];
                                    @endphp

                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $row->procedure_type_name }}</div>
                                            @if(!empty($row->title) && $row->title !== $row->procedure_type_name)
                                                <div class="text-secondary small">{{ $row->title }}</div>
                                            @endif
                                        </td>

                                        <td>
                                            <span class="text-secondary">{{ $row->folio }}</span>
                                        </td>

                                        <td>
                                            <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                        </td>

                                        <td>
                                            <span class="text-secondary">{{ $row->current_stage_key ?: '—' }}</span>
                                        </td>

                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                <span class="badge bg-indigo-lt text-indigo">{{ $row->submit_count ?? 0 }} envíos</span>

                                                @if(($row->rejected_count ?? 0) > 0)
                                                    <span class="badge bg-orange-lt text-orange">{{ $row->rejected_count }} incidencias</span>
                                                @endif

                                                @if(($row->upload_count ?? 0) > 0)
                                                    <span class="badge bg-blue-lt text-blue">{{ $row->upload_count }} subidas</span>
                                                @endif

                                                @if(($row->reused_count ?? 0) > 0)
                                                    <span class="badge bg-cyan-lt text-cyan">{{ $row->reused_count }} reuse</span>
                                                @endif
                                            </div>
                                        </td>

                                        <td>
                                            <div>{{ \Illuminate\Support\Carbon::parse($row->updated_at)->format('d/m/Y') }}</div>
                                            <div class="text-secondary small">{{ \Illuminate\Support\Carbon::parse($row->updated_at)->format('H:i') }}</div>
                                        </td>

                                        <td class="text-end">
                                            <a
                                                href="{{ route('applicant.procedures.show', ['procedure' => $row->id]) }}"
                                                class="btn btn-sm btn-primary"
                                            >
                                                Abrir expediente
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="card-footer text-secondary small">
                        Los trámites se muestran agrupados por proyecto para conservar el contexto completo del expediente.
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="alert alert-warning">
        No se encontraron trámites con los filtros actuales.
    </div>
@endif
@endsection