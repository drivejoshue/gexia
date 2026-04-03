@extends('layouts.sysadmin')

@section('title', 'Editar tenant')
@section('page_title', 'Editar tenant')
@section('page_subtitle', 'Ajuste de datos generales del tenant')

@section('content')
<div class="card sa-card">
    <div class="card-body">
        <form method="POST" action="{{ route('sysadmin.tenants.update', $row->id) }}">
            @csrf

            @include('sysadmin.tenants.partials.form', [
                'row' => $row,
                'actionLabel' => 'Guardar cambios'
            ])
        </form>
    </div>
</div>
@endsection