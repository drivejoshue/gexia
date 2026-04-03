@extends('layouts.portal')

@section('title', 'Editar usuario')

@section('content')
<div class="container-fluid">
    <div class="mb-3">
        <h3 class="mb-1">Editar usuario</h3>
        <div class="text-muted">Actualización de datos y membership</div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('portal.users.update', $row->membership_id) }}">
                @csrf

                @include('portal.users.partials.form', [
                    'row' => $row,
                    'availableRoles' => $availableRoles,
                    'organizations' => $organizations,
                    'actionLabel' => 'Guardar cambios'
                ])
            </form>
        </div>
    </div>
</div>
@endsection