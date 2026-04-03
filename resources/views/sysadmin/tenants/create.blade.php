@extends('layouts.sysadmin')

@section('title', 'Nuevo tenant')
@section('page_title', 'Nuevo tenant')
@section('page_subtitle', 'Alta de tenant y configuración base')

@section('content')
<div class="card sa-card">
    <div class="card-body">
        <form method="POST" action="{{ route('sysadmin.tenants.store') }}">
            @csrf

            @include('sysadmin.tenants.partials.form', [
                'row' => null,
                'actionLabel' => 'Crear tenant'
            ])
        </form>
    </div>
</div>
@endsection