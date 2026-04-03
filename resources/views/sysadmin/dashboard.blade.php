@extends('layouts.sysadmin')


@section('title', 'Dashboard')
@section('page_title', 'Dashboard SysAdmin')
@section('page_subtitle', 'Resumen general de tenants, uso de IA y fuentes externas')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card sa-stat p-3">
            <div class="text-muted small">Tenants</div>
            <div class="h2 mb-0">{{ $stats['tenants'] }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card sa-stat p-3">
            <div class="text-muted small">Tenants activos</div>
            <div class="h2 mb-0">{{ $stats['active_tenants'] }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card sa-stat p-3">
            <div class="text-muted small">Usuarios</div>
            <div class="h2 mb-0">{{ $stats['users'] }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card sa-stat p-3">
            <div class="text-muted small">Consultas IA</div>
            <div class="h2 mb-0">{{ $stats['ai_queries'] }}</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-xl-8">
        <div class="card sa-card">
            <div class="card-header">
                <h3 class="card-title">Tenants</h3>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                    <tr>
                        <th>Tenant</th>
                        <th>Plan</th>
                        <th>Estatus</th>
                        <th>Usuarios</th>
                        <th>Proyectos</th>
                        <th>Trámites</th>
                        <th>IA</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($tenants as $item)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $item->tenant_name }}</div>
                                <div class="small text-muted">{{ $item->tenant_code }}</div>
                            </td>
                            <td>{{ $item->plan_name ?? 'Sin plan' }}</td>
                            <td>
                                <span class="badge bg-{{ $item->tenant_status === 'active' ? 'success' : 'secondary' }}">
                                    {{ $item->tenant_status }}
                                </span>
                            </td>
                            <td>{{ $item->active_users_count }}</td>
                            <td>{{ $item->projects_count }}</td>
                            <td>{{ $item->procedures_count }}</td>
                            <td>{{ $item->ai_queries_count }}</td>
                            <td class="text-end">
                                <a href="{{ route('sysadmin.tenants.show', $item->tenant_id) }}" class="btn btn-sm btn-outline-primary">
                                    Ver
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Sin tenants registrados.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card sa-card">
            <div class="card-header">
                <h3 class="card-title">Fuentes externas recientes</h3>
            </div>
            <div class="list-group list-group-flush">
                @forelse($sources as $source)
                    <div class="list-group-item">
                        <div class="fw-semibold">{{ $source->source_name }}</div>
                        <div class="small text-muted">{{ $source->tenant_name }}</div>
                        <div class="small text-muted">{{ $source->base_url }}</div>
                    </div>
                @empty
                    <div class="list-group-item text-muted">Sin fuentes registradas.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection