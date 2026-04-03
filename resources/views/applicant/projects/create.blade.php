@extends('layouts.applicant')

@section('title', 'Iniciar proyecto')
@section('page_kicker', 'Nuevo proyecto')
@section('page_title', 'Iniciar proyecto')

@php
    $selectedProjectType = $selectedProjectType
        ?? collect($projectTypes)->firstWhere('id', (int) ($selectedProjectTypeId ?? 0));

    $isLockedProjectType = $selectedProjectType && (int) ($selectedProjectTypeId ?? 0) > 0;

    $selectedProcedures = collect($selectedProjectType->procedures ?? []);

    $projectTypeMeta = [];

    foreach (collect($projectTypes) as $pt) {
        $proceduresMeta = [];

        foreach (collect($pt->procedures ?? []) as $p) {
            $proceduresMeta[] = [
                'id' => (int) $p->id,
                'name' => (string) $p->name,
            ];
        }

        $projectTypeMeta[(int) $pt->id] = [
            'id' => (int) $pt->id,
            'name' => (string) $pt->name,
            'category' => (string) ($pt->category ?? ''),
            'has_predefined_procedures' => (bool) ($pt->has_predefined_procedures ?? false),
            'procedures' => $proceduresMeta,
        ];
    }

    $oldManual = collect(old('manual_procedure_type_ids', []))
        ->map(function ($v) {
            return (int) $v;
        })
        ->all();
@endphp
@section('content')
<div class="row justify-content-center">
    <div class="col-xl-10">
        <div class="mb-3">
            <div class="page-pretitle">Nuevo proyecto</div>
            <h2 class="page-title mb-1">Iniciar proyecto y seleccionar trámites</h2>
            <div class="text-secondary">
                Si el tipo de proyecto ya tiene trámites predefinidos, se crearán automáticamente.
                Si no los tiene, podrás seleccionarlos manualmente.
            </div>
        </div>

        @if(session('warning'))
            <div class="alert alert-warning">
                {{ session('warning') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                <div class="fw-semibold mb-1">Corrige lo siguiente:</div>
                <ul class="mb-0">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($isLockedProjectType && strtolower((string) ($selectedProjectType->category ?? '')) === 'operation')
            <div class="alert alert-warning">
                Este tipo corresponde a operación y debe ligarse a un proyecto existente.
                <a href="{{ route('applicant.projects.link-operation.create', ['project_type_id' => $selectedProjectType->id]) }}"
                   class="alert-link">
                    Ir al flujo correcto
                </a>
            </div>
        @endif

        <form method="POST" action="{{ route('applicant.projects.store') }}" class="card" id="project-create-form">
            @csrf

            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Tipo de proyecto</label>

                        @if($isLockedProjectType)
                            <input type="hidden" name="project_type_id" value="{{ $selectedProjectType->id }}">

                            <div class="border rounded p-3 bg-light">
                                <div class="fw-semibold">{{ $selectedProjectType->name }}</div>
                                <div class="text-secondary small">{{ $selectedProjectType->code }}</div>

                                @if(!empty($selectedProjectType->description))
                                    <div class="text-secondary small mt-2">
                                        {{ $selectedProjectType->description }}
                                    </div>
                                @endif
                            </div>

                            <div class="form-hint">
                                Este tipo ya fue definido desde el catálogo.
                            </div>
                        @else
                            <select name="project_type_id" id="project_type_id"
                                    class="form-select @error('project_type_id') is-invalid @enderror" required>
                                <option value="">Selecciona...</option>
                                @foreach($projectTypes as $pt)
                                    <option value="{{ $pt->id }}"
                                        {{ (int) old('project_type_id', $selectedProjectTypeId) === (int) $pt->id ? 'selected' : '' }}>
                                        {{ $pt->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('project_type_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Clave interna / tienda</label>
                        <input
                            type="text"
                            name="internal_reference"
                            class="form-control @error('internal_reference') is-invalid @enderror"
                            value="{{ old('internal_reference') }}"
                            maxlength="60"
                            placeholder="Ej. TDA-145 / PROY-22"
                        >
                        <div class="form-hint">
                            Opcional. Se mostrará junto con el nombre del proyecto.
                        </div>
                        @error('internal_reference')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-5">
                        <label class="form-label">Nombre del proyecto</label>
                        <input
                            type="text"
                            name="name"
                            class="form-control @error('name') is-invalid @enderror"
                            value="{{ old('name') }}"
                            maxlength="180"
                            required
                            placeholder="Ej. Tienda Xalapa Centro"
                        >
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label">Descripción / notas iniciales</label>
                        <textarea
                            name="description"
                            class="form-control @error('description') is-invalid @enderror"
                            rows="3"
                            placeholder="Describe brevemente el proyecto"
                        >{{ old('description') }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <hr class="my-4">

                <div class="mb-4">
                    <div class="text-secondary small mb-2">Trámites que se crearán automáticamente</div>
                    <div id="auto-procedures-box" class="d-flex flex-wrap gap-2">
                        @forelse($selectedProcedures as $p)
                            <span class="badge bg-azure-lt text-azure">{{ $p->name }}</span>
                        @empty
                            <span class="text-secondary small" id="auto-procedures-empty">
                                Este tipo no tiene trámites predefinidos. Selecciónalos manualmente abajo.
                            </span>
                        @endforelse
                    </div>
                </div>

                <div id="manual-procedures-section">
                    <div class="alert alert-warning mb-3">
                        Este bloque solo aplica cuando el tipo de proyecto no tiene trámites amarrados todavía.
                    </div>

                    <div class="text-secondary small mb-2">Trámites manuales</div>
                    <div class="row g-2">
                        @foreach($manualProcedureTypes as $pt)
                            <div class="col-md-6 col-xl-4">
                                <label class="form-check border rounded p-3 h-100">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        name="manual_procedure_type_ids[]"
                                        value="{{ $pt->id }}"
                                        {{ in_array((int) $pt->id, $oldManual, true) ? 'checked' : '' }}
                                    >
                                    <span class="form-check-label">
                                        <span class="fw-semibold d-block">{{ $pt->name }}</span>
                                        <span class="text-secondary small">{{ $pt->code }}</span>
                                    </span>
                                </label>
                            </div>
                        @endforeach
                    </div>

                    @error('manual_procedure_type_ids')
                        <div class="text-danger small mt-2">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="card-footer d-flex justify-content-between">
                <a href="{{ route('applicant.procedures.index') }}" class="btn btn-outline-secondary">
                    Volver
                </a>

                <button type="submit" class="btn btn-primary">
                    Crear proyecto e iniciar trámites
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
   const PROJECT_TYPE_META = @json($projectTypeMeta);
const LOCKED_PROJECT_TYPE_ID = @json($isLockedProjectType && $selectedProjectType ? (int) $selectedProjectType->id : 0);
    function renderAutoProcedures(projectTypeId) {
        const box = document.getElementById('auto-procedures-box');
        const manualSection = document.getElementById('manual-procedures-section');
        const meta = PROJECT_TYPE_META[String(projectTypeId)] || PROJECT_TYPE_META[projectTypeId] || null;

        if (!box || !manualSection) return;

        if (!meta) {
            box.innerHTML = '<span class="text-secondary small">Selecciona un tipo de proyecto para ver sus trámites.</span>';
            manualSection.style.display = '';
            return;
        }

        const procedures = Array.isArray(meta.procedures) ? meta.procedures : [];
        const hasPredefined = !!meta.has_predefined_procedures;

        if (hasPredefined && procedures.length > 0) {
            box.innerHTML = procedures.map(p =>
                `<span class="badge bg-azure-lt text-azure">${p.name}</span>`
            ).join('');
            manualSection.style.display = 'none';
        } else {
            box.innerHTML = '<span class="text-secondary small">Este tipo no tiene trámites predefinidos. Selecciónalos manualmente abajo.</span>';
            manualSection.style.display = '';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const select = document.getElementById('project_type_id');

        if (LOCKED_PROJECT_TYPE_ID > 0) {
            renderAutoProcedures(LOCKED_PROJECT_TYPE_ID);
            return;
        }

        if (!select) return;

        renderAutoProcedures(select.value || 0);

        select.addEventListener('change', function () {
            renderAutoProcedures(this.value || 0);
        });
    });
</script>
@endpush