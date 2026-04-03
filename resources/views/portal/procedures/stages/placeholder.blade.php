@extends('layouts.portal')

@section('title', $title)

@section('page-header')
<div class="page-header d-print-none">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle page-pretitle-muted">Portal del gestor</div>
                <h2 class="page-title">{{ $title }}</h2>
                <div class="text-secondary">
                    Esta bandeja de fase ya tiene ruta y acceso en menú. Falta terminar su implementación operativa.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('content')
<div class="container-xl">
    <div class="card">
        <div class="card-body">
            <div class="fw-semibold mb-2">Fase</div>
            <div class="text-secondary mb-3">{{ $stageKey }}</div>

            <div class="alert alert-warning mb-0">
                Esta vista quedó preparada como placeholder para continuar después sin romper navegación.
            </div>
        </div>
    </div>
</div>
@endsection