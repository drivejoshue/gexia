@extends('layouts.portal')

@section('title', 'Configuración')

@php
    $categoryLabels = [
        'construction'   => 'Construcción / ampliación',
        'remodelation'   => 'Remodelación / adecuación',
        'regularization' => 'Regularización',
        'operation'      => 'Operación',
    ];

    $stageTypeLabels = [
        'request' => 'Solicitud',
        'validation' => 'Validación',
        'payment' => 'Pago',
        'review' => 'Revisión',
        'submission' => 'Presentación',
        'publication' => 'Publicación',
        'resolution' => 'Resolutivo',
        'guarantee' => 'Garantía / fianza',
        'public_upload' => 'Carga pública',
        'compliance' => 'Cumplimiento',
        'closure' => 'Cierre',
    ];

    $selectedProjectTypeMap = $flowProjectTypes->keyBy('id');
    $selectedRequirementMap = $flowRequirements->keyBy('requirement_definition_id');
@endphp

@section('page-header')
<div class="page-header d-print-none">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">Gestión del catálogo</div>
                <h2 class="page-title">Configuración operativa</h2>
                <div class="text-secondary">
                    Aquí defines categorías, trámites, requisitos y flujo interno de cada trámite.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('content')
<div class="row row-cards mb-3">
    <div class="col-sm-6 col-xl-3">
        <div class="card">
            <div class="card-body">
                <div class="subheader">Tipos de proyecto</div>
                <div class="h1 mb-0">{{ $summary['project_types'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card">
            <div class="card-body">
                <div class="subheader">Trámites</div>
                <div class="h1 mb-0">{{ $summary['procedure_types'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card">
            <div class="card-body">
                <div class="subheader">Requisitos</div>
                <div class="h1 mb-0">{{ $summary['requirements'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card">
            <div class="card-body">
                <div class="subheader">Flujos configurados</div>
                <div class="h1 mb-0">{{ $summary['configured_flows'] }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header border-0 pb-0">
        <ul class="nav nav-tabs card-header-tabs">
            <li class="nav-item">
                <a href="{{ route('portal.catalog.index', ['tab' => 'project-types']) }}"
                   class="nav-link {{ $tab === 'project-types' ? 'active' : '' }}">
                    Tipos de proyecto
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('portal.catalog.index', ['tab' => 'procedure-types']) }}"
                   class="nav-link {{ $tab === 'procedure-types' ? 'active' : '' }}">
                    Trámites
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('portal.catalog.index', ['tab' => 'requirements']) }}"
                   class="nav-link {{ $tab === 'requirements' ? 'active' : '' }}">
                    Requisitos
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('portal.catalog.index', ['tab' => 'flows', 'procedure_type_id' => $selectedProcedureTypeId]) }}"
                   class="nav-link {{ $tab === 'flows' ? 'active' : '' }}">
                    Flujo del trámite
                </a>
            </li>
        </ul>
    </div>

    <div class="card-body">
     @if($tab === 'project-types')
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Nuevo tipo de proyecto</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('portal.catalog.project-types.store') }}">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label">Código</label>
                            <input type="text" name="code" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nombre</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Categoría</label>
                            <select name="category" class="form-select" required>
                                @foreach($categoryLabels as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Descripción</label>
                            <textarea name="description" rows="3" class="form-control"></textarea>
                        </div>

                        <label class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                            <span class="form-check-label">Activo</span>
                        </label>

                        <button type="submit" class="btn btn-primary w-100">Guardar</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Tipos de proyecto registrados</h3>
                </div>
                <div class="table-responsive">
                    <table class="table table-vcenter">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Nombre</th>
                                <th>Categoría</th>
                                <th>Trámites</th>
                                <th class="text-end">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($projectTypes as $item)
                                <tr class="{{ (int)$selectedProjectTypeId === (int)$item->id ? 'table-active' : '' }}">
                                    <td>{{ $item->code }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $item->name }}</div>
                                        @if(!$item->is_active)
                                            <div class="text-secondary small">Inactivo</div>
                                        @endif
                                    </td>
                                    <td>{{ $categoryLabels[$item->category] ?? $item->category }}</td>
                                    <td>
                                        <span class="badge bg-azure-lt text-azure">{{ $item->procedure_count }}</span>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('portal.catalog.index', ['tab' => 'project-types', 'project_type_id' => $item->id]) }}"
                                           class="btn btn-outline-primary btn-sm">
                                            Abrir ficha
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-secondary">No hay tipos de proyecto registrados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($selectedProjectType)
                <div class="row g-4 mt-1">
                    <div class="col-lg-5">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Ficha del tipo de proyecto</h3>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="{{ route('portal.catalog.project-types.update', $selectedProjectType->id) }}">
                                    @csrf

                                    <div class="mb-3">
                                        <label class="form-label">Código</label>
                                        <input type="text" name="code" class="form-control" value="{{ $selectedProjectType->code }}" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Nombre</label>
                                        <input type="text" name="name" class="form-control" value="{{ $selectedProjectType->name }}" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Categoría</label>
                                        <select name="category" class="form-select" required>
                                            @foreach($categoryLabels as $key => $label)
                                                <option value="{{ $key }}" {{ $selectedProjectType->category === $key ? 'selected' : '' }}>
                                                    {{ $label }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Descripción</label>
                                        <textarea name="description" rows="3" class="form-control">{{ $selectedProjectType->description }}</textarea>
                                    </div>

                                    <label class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $selectedProjectType->is_active ? 'checked' : '' }}>
                                        <span class="form-check-label">Activo</span>
                                    </label>

                                    <button type="submit" class="btn btn-primary w-100">Actualizar tipo de proyecto</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Trámites ligados</h3>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="{{ route('portal.catalog.project-types.procedures.sync', $selectedProjectType->id) }}">
                                    @csrf

                                    <div class="table-responsive">
                                        <table class="table table-vcenter">
                                            <thead>
                                                <tr>
                                                    <th>Usar</th>
                                                    <th>Trámite</th>
                                                    <th>Tipo de activo</th>
                                                    <th class="text-end">Ficha</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($procedureTypes as $proc)
                                                    <tr>
                                                        <td style="width:70px;">
                                                            <input
                                                                type="checkbox"
                                                                name="procedure_type_ids[]"
                                                                value="{{ $proc->id }}"
                                                                {{ in_array((int)$proc->id, $linkedProcedureTypeIds, true) ? 'checked' : '' }}
                                                            >
                                                        </td>
                                                        <td>
                                                            <div class="fw-semibold">{{ $proc->name }}</div>
                                                            <div class="text-secondary small">{{ $proc->code }}</div>
                                                        </td>
                                                        <td>{{ ucfirst($proc->asset_type) }}</td>
                                                        <td class="text-end" style="width:160px;">
                                                            <a href="{{ route('portal.catalog.index', ['tab' => 'flows', 'procedure_type_id' => $proc->id]) }}"
                                                               class="btn btn-outline-secondary btn-sm">
                                                                Flujo
                                                            </a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="text-end mt-3">
                                        <button type="submit" class="btn btn-primary">Guardar trámites ligados</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endif
@if($tab === 'procedure-types')
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Nuevo trámite</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('portal.catalog.procedure-types.store') }}">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label">Código</label>
                            <input type="text" name="code" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nombre</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Tipo de activo</label>
                            <select name="asset_type" class="form-select" required>
                                <option value="store">Store</option>
                                <option value="cedis">CEDIS</option>
                                <option value="project">Project</option>
                                <option value="vehicle">Vehicle</option>
                                <option value="mixed">Mixed</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Descripción</label>
                            <textarea name="description" rows="3" class="form-control"></textarea>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-12">
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="has_annual_compliance" value="1">
                                    <span class="form-check-label">Cumplimiento anual</span>
                                </label>
                            </div>
                            <div class="col-12">
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="requires_authority_filing" value="1" checked>
                                    <span class="form-check-label">Requiere ingreso ante autoridad</span>
                                </label>
                            </div>
                            <div class="col-12">
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="requires_deliverable" value="1" checked>
                                    <span class="form-check-label">Requiere entregable</span>
                                </label>
                            </div>
                            <div class="col-12">
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                                    <span class="form-check-label">Activo</span>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Guardar</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Trámites registrados</h3>
                </div>
                <div class="table-responsive">
                    <table class="table table-vcenter">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Nombre</th>
                                <th>Activo</th>
                                <th>Req.</th>
                                <th>Fases</th>
                                <th class="text-end">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($procedureTypes as $item)
                                <tr class="{{ (int)$selectedProcedureTypeId === (int)$item->id && $tab === 'procedure-types' ? 'table-active' : '' }}">
                                    <td>{{ $item->code }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $item->name }}</div>
                                        <div class="text-secondary small">{{ ucfirst($item->asset_type) }}</div>
                                    </td>
                                    <td>
                                        @if($item->is_active)
                                            <span class="badge bg-green-lt text-green">Sí</span>
                                        @else
                                            <span class="badge bg-red-lt text-red">No</span>
                                        @endif
                                    </td>
                                    <td><span class="badge bg-blue-lt text-blue">{{ $item->requirement_count }}</span></td>
                                    <td><span class="badge bg-green-lt text-green">{{ $item->stage_count }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('portal.catalog.index', ['tab' => 'procedure-types', 'procedure_type_id' => $item->id]) }}"
                                           class="btn btn-outline-primary btn-sm">
                                            Abrir ficha
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-secondary">No hay trámites registrados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($selectedProcedureType)
                <div class="card mt-4">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h3 class="card-title mb-0">Ficha del trámite</h3>
                        <a href="{{ route('portal.catalog.index', ['tab' => 'flows', 'procedure_type_id' => $selectedProcedureType->id]) }}"
                           class="btn btn-outline-secondary btn-sm">
                            Configurar flujo
                        </a>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('portal.catalog.procedure-types.update', $selectedProcedureType->id) }}">
                            @csrf

                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Código</label>
                                    <input type="text" name="code" class="form-control" value="{{ $selectedProcedureType->code }}" required>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label">Nombre</label>
                                    <input type="text" name="name" class="form-control" value="{{ $selectedProcedureType->name }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Tipo de activo</label>
                                    <select name="asset_type" class="form-select" required>
                                        @foreach(['store','cedis','project','vehicle','mixed'] as $assetType)
                                            <option value="{{ $assetType }}" {{ $selectedProcedureType->asset_type === $assetType ? 'selected' : '' }}>
                                                {{ ucfirst($assetType) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Descripción</label>
                                    <textarea name="description" rows="3" class="form-control">{{ $selectedProcedureType->description }}</textarea>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="has_annual_compliance" value="1" {{ $selectedProcedureType->has_annual_compliance ? 'checked' : '' }}>
                                        <span class="form-check-label">Cumplimiento anual</span>
                                    </label>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="requires_authority_filing" value="1" {{ $selectedProcedureType->requires_authority_filing ? 'checked' : '' }}>
                                        <span class="form-check-label">Ingreso autoridad</span>
                                    </label>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="requires_deliverable" value="1" {{ $selectedProcedureType->requires_deliverable ? 'checked' : '' }}>
                                        <span class="form-check-label">Entregable</span>
                                    </label>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $selectedProcedureType->is_active ? 'checked' : '' }}>
                                        <span class="form-check-label">Activo</span>
                                    </label>
                                </div>
                            </div>

                            <div class="mt-3 text-end">
                                <button type="submit" class="btn btn-primary">Actualizar trámite</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endif

  @if($tab === 'requirements')
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Nuevo requisito</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('portal.catalog.requirements.store') }}">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label">Código</label>
                            <input type="text" name="code" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nombre</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Descripción</label>
                            <textarea name="description" rows="3" class="form-control"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nivel reusable</label>
                            <select name="reusable_level" class="form-select" required>
                                @foreach(['corporate','site','project','vehicle','none'] as $lvl)
                                    <option value="{{ $lvl }}">{{ $lvl }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-12">
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="file_required" value="1" checked>
                                    <span class="form-check-label">Requiere archivo</span>
                                </label>
                            </div>
                            <div class="col-12">
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="multiple_files" value="1">
                                    <span class="form-check-label">Permite múltiples archivos</span>
                                </label>
                            </div>
                            <div class="col-12">
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                                    <span class="form-check-label">Activo</span>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Guardar</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Requisitos registrados</h3>
                </div>
                <div class="table-responsive">
                    <table class="table table-vcenter">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Nombre</th>
                                <th>Reusable</th>
                                <th>Uso</th>
                                <th class="text-end">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($requirements as $item)
                                <tr class="{{ (int)$selectedRequirementId === (int)$item->id ? 'table-active' : '' }}">
                                    <td>{{ $item->code }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $item->name }}</div>
                                        @if(!$item->is_active)
                                            <div class="text-secondary small">Inactivo</div>
                                        @endif
                                    </td>
                                    <td>{{ $item->reusable_level }}</td>
                                    <td><span class="badge bg-azure-lt text-azure">{{ $item->usage_count }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('portal.catalog.index', ['tab' => 'requirements', 'requirement_id' => $item->id]) }}"
                                           class="btn btn-outline-primary btn-sm">
                                            Abrir ficha
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-secondary">No hay requisitos registrados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($selectedRequirement)
                <div class="card mt-4">
                    <div class="card-header">
                        <h3 class="card-title">Ficha del requisito</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('portal.catalog.requirements.update', $selectedRequirement->id) }}">
                            @csrf

                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Código</label>
                                    <input type="text" name="code" class="form-control" value="{{ $selectedRequirement->code }}" required>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label">Nombre</label>
                                    <input type="text" name="name" class="form-control" value="{{ $selectedRequirement->name }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Reusable</label>
                                    <select name="reusable_level" class="form-select" required>
                                        @foreach(['corporate','site','project','vehicle','none'] as $lvl)
                                            <option value="{{ $lvl }}" {{ $selectedRequirement->reusable_level === $lvl ? 'selected' : '' }}>
                                                {{ $lvl }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Descripción</label>
                                    <textarea name="description" rows="3" class="form-control">{{ $selectedRequirement->description }}</textarea>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="file_required" value="1" {{ $selectedRequirement->file_required ? 'checked' : '' }}>
                                        <span class="form-check-label">Requiere archivo</span>
                                    </label>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="multiple_files" value="1" {{ $selectedRequirement->multiple_files ? 'checked' : '' }}>
                                        <span class="form-check-label">Múltiples archivos</span>
                                    </label>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $selectedRequirement->is_active ? 'checked' : '' }}>
                                        <span class="form-check-label">Activo</span>
                                    </label>
                                </div>
                            </div>

                            <div class="mt-3 text-end">
                                <button type="submit" class="btn btn-primary">Actualizar requisito</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endif

        @if($tab === 'flows')
        
    <div class="row g-4">
        <div class="col-lg-4 col-xl-3">
            <div class="card bg-transparent shadow-none border sticky-top" style="top: 1rem;">
                <div class="card-header">
                    <h3 class="card-title mb-0">Trámites</h3>
                </div>

                <div class="card-body border-bottom">
                    <input
                        type="text"
                        id="flowProcedureSearch"
                        class="form-control"
                        placeholder="Buscar trámite..."
                    >
                </div>

                <div class="list-group list-group-flush" id="flowProcedureList">
                    @forelse($procedureTypes as $item)
                        <a
                            href="{{ route('portal.catalog.index', ['tab' => 'flows', 'procedure_type_id' => $item->id]) }}"
                            class="list-group-item list-group-item-action {{ (int)$selectedProcedureTypeId === (int)$item->id ? 'active' : '' }}"
                            data-name="{{ strtolower($item->name.' '.$item->code) }}"
                        >
                            <div class="fw-semibold">{{ $item->name }}</div>
                            <div class="small {{ (int)$selectedProcedureTypeId === (int)$item->id ? 'text-white-50' : 'text-secondary' }}">
                                {{ $item->code }}
                            </div>
                            <div class="mt-1 d-flex gap-1 flex-wrap">
                                <span class="badge {{ $item->requirement_count > 0 ? 'bg-green-lt text-green' : 'bg-red-lt text-red' }}">
                                    Req {{ $item->requirement_count }}
                                </span>
                                <span class="badge {{ $item->stage_count > 0 ? 'bg-green-lt text-green' : 'bg-red-lt text-red' }}">
                                    Fases {{ $item->stage_count }}
                                </span>
                            </div>
                        </a>
                    @empty
                        <div class="list-group-item text-secondary">No hay trámites.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-8 col-xl-9">
            @if($selectedProcedureType)
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                            <div>
                                <div class="page-pretitle">Flujo del trámite</div>
                                <h3 class="mb-1">{{ $selectedProcedureType->name }}</h3>
                                <div class="text-secondary">
                                    Código: <b>{{ $selectedProcedureType->code }}</b>
                                    · Tipo de activo: <b>{{ $selectedProcedureType->asset_type }}</b>
                                </div>
                                @if($selectedProcedureType->description)
                                    <div class="text-secondary mt-2">
                                        {{ $selectedProcedureType->description }}
                                    </div>
                                @endif
                            </div>

                            <div class="d-flex gap-2 flex-wrap">
                                <span class="badge bg-azure-lt text-azure">Categorías: {{ $flowProjectTypes->count() }}</span>
                                <span class="badge bg-blue-lt text-blue">Req.: {{ $flowRequirements->count() }}</span>
                                <span class="badge bg-green-lt text-green">Fases: {{ $flowStages->count() }}</span>
                                <span class="badge bg-purple-lt text-purple">Docs fase: {{ $flowStageDocumentsTotal }}</span>
                            </div>
                        </div>

                        <div class="row g-3 mt-2">
                            <div class="col-md-3">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="text-secondary small">Categorías ligadas</div>
                                    <div class="h2 mb-0">{{ $flowProjectTypes->count() }}</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="text-secondary small">Requisitos iniciales</div>
                                    <div class="h2 mb-0">{{ $flowRequirements->count() }}</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="text-secondary small">Fases</div>
                                    <div class="h2 mb-0">{{ $flowStages->count() }}</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="text-secondary small">Docs por fase</div>
                                    <div class="h2 mb-0">{{ $flowStageDocumentsTotal }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 1. Categorías ligadas --}}
                <div class="card mb-3">
                    <div class="card-header">
                        <h3 class="card-title">1. Categorías que usan este trámite</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('portal.catalog.flows.project-types.sync', $selectedProcedureType->id) }}">
                            @csrf

                            <div class="table-responsive">
                                <table class="table table-vcenter">
                                    <thead>
                                        <tr>
                                            <th>Usar</th>
                                            <th>Tipo de proyecto</th>
                                            <th>Categoría</th>
                                            <th>Orden</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($projectTypes as $item)
                                            @php
                                                $linked = $selectedProjectTypeMap->get($item->id);
                                            @endphp
                                            <tr>
                                                <td style="width:70px;">
                                                    <input
                                                        type="checkbox"
                                                        name="project_type_ids[]"
                                                        value="{{ $item->id }}"
                                                        {{ $linked ? 'checked' : '' }}
                                                    >
                                                </td>
                                                <td>
                                                    <div class="fw-semibold">{{ $item->name }}</div>
                                                    <div class="text-secondary small">{{ $item->code }}</div>
                                                </td>
                                                <td>{{ $categoryLabels[$item->category] ?? $item->category }}</td>
                                                <td style="width:120px;">
                                                    <input
                                                        type="number"
                                                        name="project_type_sort_orders[{{ $item->id }}]"
                                                        class="form-control"
                                                        value="{{ $linked->sort_order ?? 10 }}"
                                                    >
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="text-end">
                                <button type="submit" class="btn btn-primary">Guardar categorías</button>
                            </div>
                        </form>
                    </div>
                </div>
{{-- 2. Requisitos iniciales --}}
<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0">2. Requisitos iniciales del trámite</h3>
        <input
            type="text"
            id="flowRequirementSearch"
            class="form-control"
            placeholder="Buscar requisito..."
            style="max-width: 280px;"
        >
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('portal.catalog.flows.requirements.sync', $selectedProcedureType->id) }}">
            @csrf

            <div class="table-responsive">
                <table class="table table-vcenter" id="flowRequirementTable">
                    <thead>
                        <tr>
                            <th style="width:80px;">Usar</th>
                            <th>Requisito</th>
                            <th style="width:140px;">Reusable</th>
                            <th style="width:130px;">Obligatorio</th>
                            <th style="width:130px;">Orden</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($requirements as $item)
                            @php
                                $linked = $selectedRequirementMap->get($item->id);
                            @endphp

                            <tr data-name="{{ strtolower($item->name.' '.$item->code.' '.$item->reusable_level) }}">
                                <td>
                                    <label class="form-check m-0">
                                        <input
                                            class="form-check-input js-req-enabled"
                                            type="checkbox"
                                            name="requirement_ids[]"
                                            value="{{ $item->id }}"
                                            {{ $linked ? 'checked' : '' }}
                                        >
                                    </label>
                                </td>

                                <td>
                                    <div class="fw-semibold">{{ $item->name }}</div>
                                    <div class="text-secondary small">{{ $item->code }}</div>
                                </td>

                                <td>
                                    <span class="badge bg-azure-lt text-azure">
                                        {{ $item->reusable_level }}
                                    </span>
                                </td>

                                <td>
                                    <label class="form-check m-0">
                                        <input
                                            class="form-check-input js-req-required"
                                            type="checkbox"
                                            name="requirement_required_flags[{{ $item->id }}]"
                                            value="1"
                                            {{ $linked && (int) $linked->is_required === 1 ? 'checked' : '' }}
                                        >
                                    </label>
                                </td>

                                <td>
                                    <input
                                        type="number"
                                        min="1"
                                        step="1"
                                        name="requirement_sort_orders[{{ $item->id }}]"
                                        class="form-control js-req-sort"
                                        value="{{ $linked->sort_order ?? ($loop->iteration * 10) }}"
                                    >
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary">Guardar requisitos</button>
            </div>
        </form>
    </div>
</div>
                {{-- 3. Alta de fase --}}
                <div class="card mb-3">
                    <div class="card-header">
                        <h3 class="card-title">3. Agregar fase</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('portal.catalog.flows.stages.store', $selectedProcedureType->id) }}">
                            @csrf

                            <div class="row g-3">
                                <div class="col-md-2">
                                    <label class="form-label">Orden</label>
                                    <input type="number" name="sort_order" class="form-control" value="10" required>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label">Stage key</label>
                                    <input type="text" name="stage_key" class="form-control" required>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Nombre</label>
                                    <input type="text" name="name" class="form-control" required>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label">Tipo</label>
                                    <select name="stage_type" class="form-select" required>
                                        @foreach($stageTypeLabels as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Rol responsable</label>
                                    <select name="responsible_role_id" class="form-select">
                                        <option value="">—</option>
                                        @foreach($roleOptions as $role)
                                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-2">
                                    <label class="form-label">SLA días</label>
                                    <input type="number" name="sla_days" class="form-control">
                                </div>

                                <div class="col-md-2">
                                    <label class="form-label">Alerta</label>
                                    <input type="number" name="deadline_alert_days" class="form-control">
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Rechaza a stage key</label>
                                    <input type="text" name="reject_to_stage_key" class="form-control">
                                </div>

                                <div class="col-12">
                                    <div class="row g-2">
                                        <div class="col-md-2">
                                            <label class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_initial" value="1">
                                                <span class="form-check-label">Inicial</span>
                                            </label>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_final" value="1">
                                                <span class="form-check-label">Final</span>
                                            </label>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-check">
                                                <input class="form-check-input" type="checkbox" name="use_business_days" value="1">
                                                <span class="form-check-label">Días hábiles</span>
                                            </label>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-check">
                                                <input class="form-check-input" type="checkbox" name="requires_attachment" value="1">
                                                <span class="form-check-label">Requiere archivo</span>
                                            </label>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-check">
                                                <input class="form-check-input" type="checkbox" name="requires_user_reusable_docs" value="1">
                                                <span class="form-check-label">Docs reusable usuario</span>
                                            </label>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-check">
                                                <input class="form-check-input" type="checkbox" name="requires_pdf" value="1" checked>
                                                <span class="form-check-label">Solo PDF</span>
                                            </label>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-check">
                                                <input class="form-check-input" type="checkbox" name="allows_comments" value="1" checked>
                                                <span class="form-check-label">Comentarios</span>
                                            </label>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-check">
                                                <input class="form-check-input" type="checkbox" name="allows_rejection" value="1">
                                                <span class="form-check-label">Permite rechazo</span>
                                            </label>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-check">
                                                <input class="form-check-input" type="checkbox" name="auto_create_public_link" value="1">
                                                <span class="form-check-label">Genera link público</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-3 text-end">
                                <button type="submit" class="btn btn-primary">Agregar fase</button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- 4. Fases existentes --}}
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">4. Fases y documentos por fase</h3>
                    </div>

                    <div class="card-body">
                        @forelse($flowStages as $stage)
                            <details class="mb-3 border rounded-3 p-3" {{ $loop->first ? 'open' : '' }}>
                                <summary class="d-flex justify-content-between align-items-center flex-wrap gap-2" style="cursor:pointer; list-style:none;">
                                    <div>
                                        <div class="fw-semibold">{{ $stage->sort_order }} · {{ $stage->name }}</div>
                                        <div class="text-secondary small">
                                            {{ $stage->stage_key }} · {{ $stageTypeLabels[$stage->stage_type] ?? $stage->stage_type }}
                                        </div>
                                    </div>

                                    <div class="d-flex gap-2 flex-wrap">
                                        @if($stage->is_initial)
                                            <span class="badge bg-green-lt text-green">Inicial</span>
                                        @endif
                                        @if($stage->is_final)
                                            <span class="badge bg-red-lt text-red">Final</span>
                                        @endif
                                        @if($stage->allows_rejection)
                                            <span class="badge bg-orange-lt text-orange">Permite rechazo</span>
                                        @endif
                                        <span class="badge bg-blue-lt text-blue">Docs: {{ $stage->documents_count }}</span>
                                    </div>
                                </summary>

                                <div class="pt-3">
                                <form method="POST" action="{{ route('portal.catalog.flows.stages.update', ['stage' => $stage->id]) }}">
    @csrf

                                        <div class="row g-3">
                                            <div class="col-md-2">
                                                <label class="form-label">Orden</label>
                                                <input type="number" name="sort_order" class="form-control" value="{{ $stage->sort_order }}" required>
                                            </div>

                                            <div class="col-md-3">
                                                <label class="form-label">Stage key</label>
                                                <input type="text" name="stage_key" class="form-control" value="{{ $stage->stage_key }}" required>
                                            </div>

                                            <div class="col-md-4">
                                                <label class="form-label">Nombre</label>
                                                <input type="text" name="name" class="form-control" value="{{ $stage->name }}" required>
                                            </div>

                                            <div class="col-md-3">
                                                <label class="form-label">Tipo</label>
                                                <select name="stage_type" class="form-select" required>
                                                    @foreach($stageTypeLabels as $key => $label)
                                                        <option value="{{ $key }}" {{ $stage->stage_type === $key ? 'selected' : '' }}>
                                                            {{ $label }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="col-md-4">
                                                <label class="form-label">Rol responsable</label>
                                                <select name="responsible_role_id" class="form-select">
                                                    <option value="">—</option>
                                                    @foreach($roleOptions as $role)
                                                        <option value="{{ $role->id }}" {{ (int)$stage->responsible_role_id === (int)$role->id ? 'selected' : '' }}>
                                                            {{ $role->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="col-md-2">
                                                <label class="form-label">SLA días</label>
                                                <input type="number" name="sla_days" class="form-control" value="{{ $stage->sla_days }}">
                                            </div>

                                            <div class="col-md-2">
                                                <label class="form-label">Alerta</label>
                                                <input type="number" name="deadline_alert_days" class="form-control" value="{{ $stage->deadline_alert_days }}">
                                            </div>

                                            <div class="col-md-4">
                                                <label class="form-label">Rechaza a stage key</label>
                                                <input type="text" name="reject_to_stage_key" class="form-control" value="{{ $stage->reject_to_stage_key }}">
                                            </div>

                                            <div class="col-12">
                                                <div class="row g-2">
                                                    <div class="col-md-2">
                                                        <label class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="is_initial" value="1" {{ $stage->is_initial ? 'checked' : '' }}>
                                                            <span class="form-check-label">Inicial</span>
                                                        </label>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="is_final" value="1" {{ $stage->is_final ? 'checked' : '' }}>
                                                            <span class="form-check-label">Final</span>
                                                        </label>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="use_business_days" value="1" {{ $stage->use_business_days ? 'checked' : '' }}>
                                                            <span class="form-check-label">Días hábiles</span>
                                                        </label>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="requires_attachment" value="1" {{ $stage->requires_attachment ? 'checked' : '' }}>
                                                            <span class="form-check-label">Requiere archivo</span>
                                                        </label>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="requires_user_reusable_docs" value="1" {{ $stage->requires_user_reusable_docs ? 'checked' : '' }}>
                                                            <span class="form-check-label">Docs reusable usuario</span>
                                                        </label>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="requires_pdf" value="1" {{ $stage->requires_pdf ? 'checked' : '' }}>
                                                            <span class="form-check-label">Solo PDF</span>
                                                        </label>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="allows_comments" value="1" {{ $stage->allows_comments ? 'checked' : '' }}>
                                                            <span class="form-check-label">Comentarios</span>
                                                        </label>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="allows_rejection" value="1" {{ $stage->allows_rejection ? 'checked' : '' }}>
                                                            <span class="form-check-label">Permite rechazo</span>
                                                        </label>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <label class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="auto_create_public_link" value="1" {{ $stage->auto_create_public_link ? 'checked' : '' }}>
                                                            <span class="form-check-label">Genera link público</span>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mt-3 text-end">
                                            <button type="submit" class="btn btn-outline-primary">Actualizar fase</button>
                                        </div>
                                    </form>

                                    <div class="mt-2 text-start">
                                        <form
                                            method="POST"
                                            action="{{ route('portal.catalog.flows.stages.destroy', $stage->id) }}"
                                            onsubmit="return confirm('¿Eliminar esta fase?');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Eliminar fase</button>
                                        </form>
                                    </div>

                                    <hr class="my-4">

                                    <div class="row g-4">
                                        <div class="col-lg-5">
                                            <div class="fw-semibold mb-2">Agregar documento esperado en esta fase</div>

                                            <form method="POST" action="{{ route('portal.catalog.flows.stage-documents.store', $stage->id) }}">
                                                @csrf

                                                <div class="mb-2">
                                                    <label class="form-label">Clave</label>
                                                    <input type="text" name="document_key" class="form-control" required>
                                                </div>

                                                <div class="mb-2">
                                                    <label class="form-label">Nombre</label>
                                                    <input type="text" name="name" class="form-control" required>
                                                </div>

                                                <div class="row g-2">
                                                    <div class="col-md-6">
                                                        <label class="form-label">Visibilidad</label>
                                                        <select name="visibility" class="form-select" required>
                                                            <option value="internal">Interna</option>
                                                            <option value="public_link">Public link</option>
                                                        </select>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <label class="form-label">Orden</label>
                                                        <input type="number" name="sort_order" class="form-control" value="10" required>
                                                    </div>
                                                </div>

                                                <div class="mt-2">
                                                    <label class="form-label">Mime permitido</label>
                                                    <input type="text" name="allowed_mime" class="form-control" value="application/pdf">
                                                </div>

                                                <label class="form-check mt-2">
                                                    <input class="form-check-input" type="checkbox" name="is_required" value="1" checked>
                                                    <span class="form-check-label">Obligatorio</span>
                                                </label>

                                                <div class="mt-3 text-end">
                                                    <button type="submit" class="btn btn-primary btn-sm">Agregar documento</button>
                                                </div>
                                            </form>
                                        </div>

                                        <div class="col-lg-7">
                                            <div class="fw-semibold mb-2">Documentos configurados</div>

                                            @if($stage->documents_count)
                                                <div class="d-flex flex-column gap-2">
                                                    @foreach($stage->documents as $doc)
                                                        <div class="border rounded p-2 d-flex justify-content-between align-items-center gap-2">
                                                            <div>
                                                                <div class="fw-medium">{{ $doc->name }}</div>
                                                                <div class="text-secondary small">
                                                                    {{ $doc->document_key }} · {{ $doc->visibility }} · orden {{ $doc->sort_order }}
                                                                </div>
                                                            </div>

                                                            <form
                                                                method="POST"
                                                                action="{{ route('portal.catalog.flows.stage-documents.destroy', $doc->id) }}"
                                                                onsubmit="return confirm('¿Eliminar este documento?');"
                                                            >
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-outline-danger btn-sm">Eliminar</button>
                                                            </form>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <div class="text-secondary">Sin documentos configurados en esta fase.</div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </details>
                        @empty
                            <div class="text-secondary">Este trámite aún no tiene fases configuradas.</div>
                        @endforelse
                    </div>
                </div>
            @else
                <div class="alert alert-warning mb-0">
                    No hay un trámite seleccionado.
                </div>
            @endif
        </div>
    </div>
@endif
       
    </div>
</div>
@endsection



@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const procedureSearch = document.getElementById('flowProcedureSearch');
    const procedureItems = document.querySelectorAll('#flowProcedureList [data-name]');

    if (procedureSearch) {
        procedureSearch.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();

            procedureItems.forEach(function (item) {
                const text = item.getAttribute('data-name') || '';
                item.style.display = text.includes(q) ? '' : 'none';
            });
        });
    }

    const requirementSearch = document.getElementById('flowRequirementSearch');
    const requirementRows = document.querySelectorAll('#flowRequirementTable tbody tr[data-name]');

    if (requirementSearch) {
        requirementSearch.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();

            requirementRows.forEach(function (row) {
                const text = row.getAttribute('data-name') || '';
                row.style.display = text.includes(q) ? '' : 'none';
            });
        });
    }


    <script>
document.addEventListener('DOMContentLoaded', function () {
    const procedureSearch = document.getElementById('flowProcedureSearch');
    const procedureItems = document.querySelectorAll('#flowProcedureList [data-name]');

    if (procedureSearch) {
        procedureSearch.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();

            procedureItems.forEach(function (item) {
                const text = item.getAttribute('data-name') || '';
                item.style.display = text.includes(q) ? '' : 'none';
            });
        });
    }

    const requirementSearch = document.getElementById('flowRequirementSearch');
    const requirementRows = document.querySelectorAll('#flowRequirementTable tbody tr[data-name]');

    if (requirementSearch) {
        requirementSearch.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();

            requirementRows.forEach(function (row) {
                const text = row.getAttribute('data-name') || '';
                row.style.display = text.includes(q) ? '' : 'none';
            });
        });
    }

    document.querySelectorAll('#flowRequirementTable tbody tr').forEach(function (row) {
        const enabled = row.querySelector('.js-req-enabled');
        const required = row.querySelector('.js-req-required');
        const sort = row.querySelector('.js-req-sort');

        if (!enabled || !required || !sort) return;

        const syncRowState = function () {
            const on = enabled.checked;

            required.disabled = !on;
            sort.disabled = !on;

            if (!on) {
                required.checked = false;
            }
        };

        enabled.addEventListener('change', syncRowState);
        syncRowState();
    });



});
</script>
@endpush