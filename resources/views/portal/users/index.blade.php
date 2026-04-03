@extends('layouts.portal')

@section('title', 'Usuarios del tenant')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="mb-1">Usuarios del tenant</h3>
            <div class="text-muted">Alta y edición de usuarios internos</div>
        </div>
        <a href="{{ route('portal.users.create') }}" class="btn btn-primary">
            Nuevo usuario
        </a>
    </div>

    @if(session('ok'))
        <div class="alert alert-success">{{ session('ok') }}</div>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                <tr>
                    <th>Usuario</th>
                    <th>Email</th>
                    <th>Rol</th>
                    <th>Organización</th>
                    <th>Estatus</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse($rows as $u)
                    <tr>
                        <td>{{ $u->user_name }}</td>
                        <td>{{ $u->email }}</td>
                        <td>{{ $u->role_name }}</td>
                        <td>{{ $u->organization_name ?: '—' }}</td>
                        <td>{{ $u->membership_status }}</td>
                        <td class="text-end">
                            <a href="{{ route('portal.users.edit', $u->membership_id) }}" class="btn btn-sm btn-outline-primary">
                                Editar
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Sin usuarios registrados.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection