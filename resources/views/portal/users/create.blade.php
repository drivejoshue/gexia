@extends('layouts.portal')

@section('title', 'Nuevo usuario')

@section('content')
<div class="container-fluid">
    <div class="mb-3">
        <h3 class="mb-1">Nuevo usuario</h3>
        <div class="text-muted">Alta de usuario interno del tenant</div>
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
            <form method="POST" action="{{ route('portal.users.store') }}">
                @csrf

                @include('portal.users.partials.form', [
                    'row' => null,
                    'availableRoles' => $availableRoles,
                    'organizations' => $organizations,
                    'actionLabel' => 'Crear usuario'
                ])
            </form>
        </div>
    </div>
</div>
@endsection