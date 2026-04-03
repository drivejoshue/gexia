@extends('layouts.sysadmin')

@section('title', 'Nuevo usuario')
@section('page_title', 'Nuevo usuario del tenant')
@section('page_subtitle', 'Alta de usuario y membership para ' . $tenantRow->tenant_name)

@section('content')
<div class="card sa-card">
    <div class="card-body">
        <form method="POST" action="{{ route('sysadmin.tenants.users.store', $tenantRow->tenant_id) }}">
            @csrf

            @include('sysadmin.tenants.users.partials.form', [
                'tenantRow' => $tenantRow,
                'membershipRow' => null,
                'organizations' => $organizations,
                'availableRoles' => $availableRoles,
                'actionLabel' => 'Crear usuario'
            ])
        </form>
    </div>
</div>
@endsection