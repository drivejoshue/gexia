@extends('layouts.sysadmin')

@section('title', 'Tenant')
@section('page_title', $row->tenant_name)
@section('page_subtitle', 'Detalle administrativo del tenant, módulos, usuarios, IA y fuentes externas')

@section('content')
<div class="row g-4">
    <div class="col-12 col-xl-4">
        <div class="card sa-card">
            <div class="card-header">
                <h3 class="card-title">Resumen</h3>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-5">Código</dt>
                    <dd class="col-7">{{ $row->tenant_code }}</dd>

                    <dt class="col-5">Slug</dt>
                    <dd class="col-7">{{ $row->tenant_slug }}</dd>

                    <dt class="col-5">Estatus</dt>
                    <dd class="col-7">{{ $row->tenant_status }}</dd>

                    <dt class="col-5">Plan</dt>
                    <dd class="col-7">{{ $row->plan_name ?? 'Sin plan' }}</dd>

                    <dt class="col-5">Zona horaria</dt>
                    <dd class="col-7">{{ $row->timezone }}</dd>

                    <dt class="col-5">Moneda</dt>
                    <dd class="col-7">{{ $row->currency }}</dd>

                    <dt class="col-5">Usuarios</dt>
                    <dd class="col-7">{{ $row->active_users_count }}</dd>

                    <dt class="col-5">Proyectos</dt>
                    <dd class="col-7">{{ $row->projects_count }}</dd>

                    <dt class="col-5">Trámites</dt>
                    <dd class="col-7">{{ $row->procedures_count }}</dd>
                </dl>
            </div>
        </div>

        <div class="card sa-card mt-4">
            <div class="card-header">
                <h3 class="card-title">IA</h3>
            </div>
            <div class="card-body">
                @if($aiSettings)
                    <dl class="row mb-0">
                        <dt class="col-6">Habilitada</dt>
                        <dd class="col-6">{{ $aiSettings->enabled ? 'Sí' : 'No' }}</dd>

                        <dt class="col-6">Proveedor</dt>
                        <dd class="col-6">{{ $aiSettings->provider }}</dd>

                        <dt class="col-6">Modelo base</dt>
                        <dd class="col-6">{{ $aiSettings->model_default }}</dd>

                        <dt class="col-6">Modelo reasoning</dt>
                        <dd class="col-6">{{ $aiSettings->model_reasoning }}</dd>

                        <dt class="col-6">Límite diario</dt>
                        <dd class="col-6">{{ $aiSettings->daily_query_limit }}</dd>

                        <dt class="col-6">Límite mensual</dt>
                        <dd class="col-6">{{ $aiSettings->monthly_query_limit }}</dd>
                    </dl>
                @else
                    <div class="text-muted">Sin configuración de IA.</div>
                @endif
            </div>
        </div>
    </div>

   <div class="card sa-card mb-4">
    <div class="card-header">
        <h3 class="card-title">Módulos</h3>
    </div>
<div class="mb-3 text-end">
    <a href="{{ route('sysadmin.tenants.edit', $row->tenant_id) }}" class="btn btn-outline-primary">
        Editar tenant
    </a>
</div>
    <form method="POST" action="{{ route('sysadmin.tenants.modules.update', $row->tenant_id) }}">
        @csrf

        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                <tr>
                    <th>Módulo</th>
                    <th>Core</th>
                    <th>Enabled</th>
                    <th>Menú</th>
                    <th>Roles que desbloquea</th>
                </tr>
                </thead>
                <tbody>
                @forelse($modules as $m)
                    @php
                        $roleNames = collect($moduleRoles[$m->module_id] ?? [])
                            ->pluck('role_name')
                            ->unique()
                            ->values();
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $m->module_name }}</div>
                            <div class="small text-muted">{{ $m->module_key }}</div>
                            @if(!empty($m->description))
                                <div class="small text-muted">{{ $m->description }}</div>
                            @endif
                        </td>
                        <td>{{ $m->is_core ? 'Sí' : 'No' }}</td>
                        <td>
                            <label class="form-check m-0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="enabled_modules[]"
                                    value="{{ $m->module_id }}"
                                    {{ $m->enabled ? 'checked' : '' }}
                                >
                            </label>
                        </td>
                        <td>
                            <label class="form-check m-0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="visible_modules[]"
                                    value="{{ $m->module_id }}"
                                    {{ $m->visible_in_menu ? 'checked' : '' }}
                                >
                            </label>
                        </td>
                        <td>
                            @if($roleNames->count())
                                {{ $roleNames->implode(', ') }}
                            @else
                                <span class="text-muted">Sin roles asociados</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-3">Sin módulos.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer text-end">
            <button class="btn btn-primary">Guardar módulos</button>
        </div>
    </form>
</div>

<div class="card sa-card mb-4">
    <div class="card-header">
        <h3 class="card-title">Roles disponibles para creación de usuarios</h3>
    </div>

    <form method="POST" action="{{ route('sysadmin.tenants.roles.update', $row->tenant_id) }}">
        @csrf

        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                <tr>
                    <th>Enabled</th>
                    <th>Visible</th>
                    <th>Asignable</th>
                    <th>Rol</th>
                    <th>Role key</th>
                    <th>Módulos relacionados</th>
                    <th>Activo por módulos</th>
                </tr>
                </thead>
                <tbody>
                @forelse($rolesCatalog as $role)
                    <tr>
                        <td>
                            <label class="form-check m-0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="enabled_roles[]"
                                    value="{{ $role->role_id }}"
                                    {{ $role->enabled ? 'checked' : '' }}
                                >
                            </label>
                        </td>

                        <td>
                            <label class="form-check m-0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="visible_roles[]"
                                    value="{{ $role->role_id }}"
                                    {{ $role->visible_in_ui ? 'checked' : '' }}
                                >
                            </label>
                        </td>

                        <td>
                            <label class="form-check m-0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="assignable_roles[]"
                                    value="{{ $role->role_id }}"
                                    {{ $role->assignable_by_tenant ? 'checked' : '' }}
                                >
                            </label>
                        </td>

                        <td>{{ $role->role_name }}</td>
                        <td><span class="text-muted">{{ $role->role_key }}</span></td>
                        <td>
                            @if($role->linked_modules->count())
                                {{ $role->linked_modules->implode(', ') }}
                            @else
                                <span class="text-muted">Sin módulo ligado</span>
                            @endif
                        </td>
                        <td>
                            <label class="form-check m-0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    disabled
                                    {{ $role->checked_now ? 'checked' : '' }}
                                >
                            </label>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-3">Sin roles configurados.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer text-end">
            <button class="btn btn-primary">Guardar roles</button>
        </div>
    </form>
</div>
<div class="mb-3 text-end">
    <a href="{{ route('sysadmin.tenants.users.create', $row->tenant_id) }}" class="btn btn-primary">
        Nuevo usuario
    </a>
</div>
        <div class="card sa-card mb-4">
    <div class="card-header">
        <h3 class="card-title">Usuarios / memberships</h3>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
            <tr>
                <th>Usuario</th>
                <th>Email</th>
                <th>Rol</th>
                <th>Estatus</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse($users as $u)
                <tr>
                    <td>{{ $u->user_name }}</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->role_name }}</td>
                    <td>{{ $u->membership_status }}</td>
                    <td class="text-end">
                        <a href="{{ route('sysadmin.tenants.users.edit', [$row->tenant_id, $u->membership_id ?? $u->id]) }}" class="btn btn-sm btn-outline-primary">
                            Editar
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-3">Sin usuarios.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

        <div class="card sa-card mb-4">
            <div class="card-header">
                <h3 class="card-title">Fuentes externas IA</h3>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                    <tr>
                        <th>Fuente</th>
                        <th>Tipo</th>
                        <th>Primaria</th>
                        <th>Estatus</th>
                        <th>Docs indexados</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($sources as $s)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $s->source_name }}</div>
                                <div class="small text-muted">{{ $s->base_url }}</div>
                            </td>
                            <td>{{ $s->source_type }}</td>
                            <td>{{ $s->is_primary_for_ai ? 'Sí' : 'No' }}</td>
                            <td>{{ $s->status }}</td>
                            <td>{{ $s->indexed_documents_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">Sin fuentes configuradas.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
@include('sysadmin.tenants.partials.ai-settings')
        <div class="card sa-card">
            <div class="card-header">
                <h3 class="card-title">Suscripciones</h3>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                    <tr>
                        <th>Plan</th>
                        <th>Estatus</th>
                        <th>Inicio</th>
                        <th>Fin</th>
                        <th>Trial fin</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($subscriptions as $sub)
                        <tr>
                            <td>{{ $sub->plan_name ?? 'Sin plan' }}</td>
                            <td>{{ $sub->status }}</td>
                            <td>{{ $sub->starts_at }}</td>
                            <td>{{ $sub->ends_at }}</td>
                            <td>{{ $sub->trial_ends_at }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">Sin suscripciones.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection