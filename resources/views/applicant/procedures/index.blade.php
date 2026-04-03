@extends('layouts.applicant')

@section('title', 'Trámites disponibles')
@section('page_kicker', 'Portal del solicitante')
@section('page_title', 'Panel de inicio')

@php
    $constructionItems   = collect($groups['construction'] ?? []);
    $remodelationItems   = collect($groups['remodelation'] ?? []);
    $regularizationItems = collect($groups['regularization'] ?? []);
    $operationItems      = collect($groups['operation'] ?? []);

    $allItems = collect($groups)->flatten(1);

    $totalCategories   = collect($groups)->filter(fn ($items) => collect($items)->count() > 0)->count();
    $totalProjectTypes = $allItems->count();
    $predefinedCount   = $allItems->filter(fn ($item) => !empty($item->has_predefined_procedures))->count();
    $operationCount    = $operationItems->count();
@endphp

@section('content')
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card card-soft overflow-hidden border-0">
            <div class="card-body p-4 p-xl-5">
                <div class="row g-4 align-items-center">
                    <div class="col-xl-8">
                        <span class="soft-badge soft-badge-blue mb-3">
                            <i class="ti ti-layout-dashboard"></i>
                            Inicio del expediente
                        </span>

                        <h1 class="mb-2" style="font-size:1.65rem; color:var(--inst-primary-dark);">
                            Selecciona cómo quieres iniciar tu trámite
                        </h1>

                        <div class="text-secondary" style="max-width:920px;">
                            Los proyectos nuevos de construcción, remodelación o regularización se inician como expediente nuevo.
                            Los trámites de operación o actualización se ligan a un proyecto existente para conservar el expediente,
                            sus documentos reusables y el seguimiento dentro del mismo contexto.
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <a href="{{ route('applicant.projects.index') }}" class="btn btn-outline-primary">
                                <i class="ti ti-folders me-1"></i>
                                Mis proyectos
                            </a>

                            <a href="{{ route('applicant.procedures.mine') }}" class="btn btn-outline-secondary">
                                <i class="ti ti-file-text me-1"></i>
                                Mis trámites
                            </a>
                        </div>
                    </div>

                    <div class="col-xl-4">
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="metric-card p-3 h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-3">
                                        <span class="metric-icon"><i class="ti ti-category"></i></span>
                                        <span class="soft-badge soft-badge-gray">Activas</span>
                                    </div>
                                    <div class="text-secondary small">Categorías</div>
                                    <div class="fs-1 fw-bold">{{ $totalCategories }}</div>
                                </div>
                            </div>

                            <div class="col-6">
                                <div class="metric-card p-3 h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-3">
                                        <span class="metric-icon"><i class="ti ti-folders"></i></span>
                                        <span class="soft-badge soft-badge-blue">Tipos</span>
                                    </div>
                                    <div class="text-secondary small">Tipos de proyecto</div>
                                    <div class="fs-1 fw-bold">{{ $totalProjectTypes }}</div>
                                </div>
                            </div>

                            <div class="col-6">
                                <div class="metric-card p-3 h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-3">
                                        <span class="metric-icon"><i class="ti ti-sparkles"></i></span>
                                        <span class="soft-badge soft-badge-green">Predefinidos</span>
                                    </div>
                                    <div class="text-secondary small">Con trámites amarrados</div>
                                    <div class="fs-1 fw-bold">{{ $predefinedCount }}</div>
                                </div>
                            </div>

                            <div class="col-6">
                                <div class="metric-card p-3 h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-3">
                                        <span class="metric-icon"><i class="ti ti-link"></i></span>
                                        <span class="soft-badge soft-badge-amber">Ligados</span>
                                    </div>
                                    <div class="text-secondary small">Tipos de operación</div>
                                    <div class="fs-1 fw-bold">{{ $operationCount }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    @if($constructionItems->count())
        <div class="col-xl-6">
            @include('applicant.procedures.partials.project-type-group', [
                'title' => 'Construcción / ampliación',
                'items' => $constructionItems,
                'compact' => false,
                'isOperation' => false,
            ])
        </div>
    @endif

    @if($remodelationItems->count())
        <div class="col-xl-6">
            @include('applicant.procedures.partials.project-type-group', [
                'title' => 'Remodelación / adecuación',
                'items' => $remodelationItems,
                'compact' => false,
                'isOperation' => false,
            ])
        </div>
    @endif
</div>

@if($regularizationItems->count())
    <div class="mb-4">
        @include('applicant.procedures.partials.project-type-group', [
            'title' => 'Regularización',
            'items' => $regularizationItems,
            'compact' => true,
            'isOperation' => false,
        ])
    </div>
@endif

@if($operationItems->count())
    <div class="mb-4">
        <div class="alert alert-info border-0 mb-3">
            <div class="d-flex gap-2">
                <i class="ti ti-info-circle fs-4"></i>
                <div>
                    <div class="fw-semibold">Operación / actualización anual</div>
                    <div class="text-secondary">
                        Estos trámites no deben abrir un proyecto nuevo. Se ligan a un proyecto existente para mantener el expediente unido.
                    </div>
                </div>
            </div>
        </div>

        @include('applicant.procedures.partials.project-type-group', [
            'title' => 'Operación / actualización',
            'items' => $operationItems,
            'compact' => true,
            'isOperation' => true,
        ])
    </div>
@endif

@if($allItems->count() === 0)
    <div class="card card-soft border-0">
        <div class="card-body p-4 text-center">
            <div class="mb-2">
                <span class="metric-icon"><i class="ti ti-alert-circle"></i></span>
            </div>
            <h3 class="mb-1">No hay categorías activas</h3>
            <div class="text-secondary">
                En este momento no existen tipos de proyecto configurados para este tenant.
            </div>
        </div>
    </div>
@endif
@endsection