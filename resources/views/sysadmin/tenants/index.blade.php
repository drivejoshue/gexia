@extends('layouts.sysadmin')

@section('title', 'Tenants')
@section('page_title', 'Tenants')
@section('page_subtitle', 'Administración general de clientes, módulos, planes y consumo')

@section('content')
<div class="card sa-card">
    <div class="mb-3 text-end">
    <a href="{{ route('sysadmin.tenants.create') }}" class="btn btn-primary">
        Nuevo tenant
    </a>
</div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
            <tr>
                <th>Tenant</th>
                <th>Slug</th>
                <th>Plan</th>
                <th>Estatus</th>
                <th>Usuarios</th>
                <th>Módulos</th>
                <th>Consultas IA</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse($rows as $item)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $item->tenant_name }}</div>
                        <div class="small text-muted">{{ $item->tenant_code }}</div>
                    </td>
                    <td>{{ $item->tenant_slug }}</td>
                    <td>{{ $item->plan_name ?? 'Sin plan' }}</td>
                    <td>
                        <span class="badge bg-{{ $item->tenant_status === 'active' ? 'success' : 'secondary' }}">
                            {{ $item->tenant_status }}
                        </span>
                    </td>
                    <td>{{ $item->active_users_count }}</td>
                    <td>{{ $item->enabled_modules_count }}</td>
                    <td>{{ $item->ai_queries_count }}</td>
                    <td class="text-end">
                        <a href="{{ route('sysadmin.tenants.show', $item->tenant_id) }}" class="btn btn-sm btn-outline-primary">
                            Ver detalle
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">No hay tenants.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection