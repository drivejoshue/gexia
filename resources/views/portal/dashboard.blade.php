@extends('layouts.portal')

@section('title', 'Inicio')

@section('page-header')
<div class="page-header d-print-none">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle page-pretitle-muted">Portal del tenant</div>
                <h2 class="page-title">Inicio</h2>
                <div class="text-secondary">
                    Panel rápido para operación y configuración del catálogo.
                </div>
            </div>
            <div class="col-auto ms-auto">
                <a href="{{ route('portal.catalog.index') }}" class="btn btn-primary">
                    Configurar catálogo
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@section('content')
<div class="row row-deck row-cards">
    <div class="col-sm-6 col-lg-3">
        <div class="card">
            <div class="card-body">
                <div class="subheader">Total trámites</div>
                <div class="h1 mb-0">{{ $stats['total'] }}</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="card">
            <div class="card-body">
                <div class="subheader">Borrador</div>
                <div class="h1 mb-0">{{ $stats['draft'] }}</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="card">
            <div class="card-body">
                <div class="subheader">Enviados</div>
                <div class="h1 mb-0">{{ $stats['submitted'] }}</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="card">
            <div class="card-body">
                <div class="subheader">Concluidos</div>
                <div class="h1 mb-0">{{ $stats['completed'] }}</div>
            </div>
        </div>
    </div>
</div>

<div class="row row-cards mt-1">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Configuración del catálogo</h3>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6 col-xl-3">
                        <div class="border rounded-3 p-3 h-100">
                            <div class="text-secondary small">Tipos de proyecto</div>
                            <div class="h2 mb-0">{{ $catalog['project_types'] }}</div>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <div class="border rounded-3 p-3 h-100">
                            <div class="text-secondary small">Trámites</div>
                            <div class="h2 mb-0">{{ $catalog['procedure_types'] }}</div>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <div class="border rounded-3 p-3 h-100">
                            <div class="text-secondary small">Requisitos</div>
                            <div class="h2 mb-0">{{ $catalog['requirements'] }}</div>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <div class="border rounded-3 p-3 h-100">
                            <div class="text-secondary small">Flujos configurados</div>
                            <div class="h2 mb-0">{{ $catalog['configured_flows'] }}</div>
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="alert alert-warning mb-0">
                            <div class="fw-semibold">Trámites sin requisitos</div>
                            <div>{{ $catalog['without_requirements'] }}</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="alert alert-warning mb-0">
                            <div class="fw-semibold">Trámites sin fases</div>
                            <div>{{ $catalog['without_stages'] }}</div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2 flex-wrap">
                    <a href="{{ route('portal.catalog.index', ['tab' => 'project-types']) }}" class="btn btn-outline-primary">
                        Tipos de proyecto
                    </a>
                    <a href="{{ route('portal.catalog.index', ['tab' => 'procedure-types']) }}" class="btn btn-outline-primary">
                        Trámites
                    </a>
                    <a href="{{ route('portal.catalog.index', ['tab' => 'requirements']) }}" class="btn btn-outline-primary">
                        Requisitos
                    </a>
                    <a href="{{ route('portal.catalog.index', ['tab' => 'flows']) }}" class="btn btn-outline-primary">
                        Configurar flujos
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Resumen del acceso</h3>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="text-secondary small">Tenant</div>
                    <div class="fw-semibold">{{ $currentTenantName ?? session('current_tenant_name') ?? '—' }}</div>
                </div>
                <div class="mb-3">
                    <div class="text-secondary small">Usuario</div>
                    <div class="fw-semibold">{{ auth()->user()->name }}</div>
                </div>
                <div>
                    <div class="text-secondary small">Rol actual</div>
                    <div class="fw-semibold">{{ $currentRoleName ?? session('current_role_name') ?? '—' }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row row-cards mt-1">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Últimos trámites</h3>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Trámite</th>
                            <th>Sitio</th>
                            <th>Solicitante</th>
                            <th>Estatus</th>
                            <th class="text-end">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentProcedures as $item)
                            <tr>
                                <td>{{ $item->folio }}</td>
                                <td>{{ $item->type->name ?? $item->title }}</td>
                                <td>{{ $item->site->name ?? '—' }}</td>
                                <td>{{ $item->requestedBy->name ?? '—' }}</td>
                                <td>
                                    <span class="badge bg-blue-lt text-blue">{{ $item->status }}</span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('portal.procedures.show', $item) }}" class="btn btn-sm btn-outline-secondary">
                                        Ver
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-secondary">Aún no hay trámites registrados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection