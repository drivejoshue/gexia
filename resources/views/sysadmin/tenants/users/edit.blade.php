@extends('layouts.sysadmin')

@section('title', 'Editar usuario')
@section('page_title', 'Editar usuario del tenant')
@section('page_subtitle', 'Edición de usuario y membership para ' . $tenantRow->tenant_name)

@section('content')
<div class="card sa-card">
    <div class="card-body">
        <form method="POST" action="{{ route('sysadmin.tenants.users.update', [$tenantRow->tenant_id, $membershipRow->membership_id]) }}">
            @csrf

            @include('sysadmin.tenants.users.partials.form', [
                'tenantRow' => $tenantRow,
                'membershipRow' => $membershipRow,
                'organizations' => $organizations,
                'availableRoles' => $availableRoles,
                'actionLabel' => 'Guardar cambios'
            ])
        </form>
    </div>
</div>
@endsection