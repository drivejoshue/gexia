@extends('layouts.applicant')

@section('title', 'Ligar trámite de operación')
@section('page_kicker', 'Operación / anual')
@section('page_title', 'Ligar trámite a proyecto existente')

@php
    $procedures = collect($procedures ?? []);
@endphp

@section('content')
<div class="row justify-content-center">
    <div class="col-xl-10">
        <div class="mb-3">
            <div class="page-pretitle">Operación / anual</div>
            <h2 class="page-title mb-1">Ligar trámite a un proyecto existente</h2>
            <div class="text-secondary">
                Este flujo no crea un proyecto nuevo. Agrega el trámite de operación dentro de un expediente existente
                para conservar contexto, documentos reusables y seguimiento.
            </div>
        </div>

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

        <form method="POST" action="{{ route('applicant.projects.link-operation.store') }}" class="card">
            @csrf
            <input type="hidden" name="project_type_id" value="{{ $projectType->id }}">

            <div class="card-body">
                <div class="row g-4">
                    <div class="col-lg-5">
                        <label class="form-label">Tipo de operación</label>
                        <div class="border rounded p-3 bg-light h-100">
                            <div class="fw-semibold">{{ $projectType->name }}</div>
                            <div class="text-secondary small">{{ $projectType->code }}</div>

                            @if(!empty($projectType->description))
                                <div class="text-secondary small mt-2">
                                    {{ $projectType->description }}
                                </div>
                            @endif

                            <div class="mt-3">
                                <div class="text-secondary small mb-2">Trámites que se crearán</div>
                                <div class="d-flex flex-wrap gap-2">
                                    @forelse($procedures as $p)
                                        <span class="badge bg-azure-lt text-azure">{{ $p->name }}</span>
                                    @empty
                                        <span class="text-secondary small">Este tipo aún no tiene trámites configurados.</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <label class="form-label">Proyecto base existente</label>

                        @if($projects->count() > 0)
                            <select name="project_id" class="form-select @error('project_id') is-invalid @enderror" required>
                                <option value="">Selecciona un proyecto...</option>
                                @foreach($projects as $project)
                                    <option value="{{ $project->id }}" {{ (int) old('project_id') === (int) $project->id ? 'selected' : '' }}>
                                        {{ $project->code }} · {{ $project->name }} · {{ $project->project_type_name }} · {{ $project->procedure_total }} trámites
                                    </option>
                                @endforeach
                            </select>
                            @error('project_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            <div class="form-hint mt-2">
                                El trámite nuevo quedará dentro del proyecto seleccionado.
                            </div>

                            <div class="alert alert-info mt-3 mb-0">
                                <div class="fw-semibold mb-1">Qué hará este flujo</div>
                                <ul class="mb-0 ps-3">
                                    <li>No crea un proyecto nuevo.</li>
                                    <li>Crea el trámite en borrador dentro del proyecto base.</li>
                                    <li>Genera sus requisitos iniciales para carga o reutilización.</li>
                                </ul>
                            </div>
                        @else
                            <div class="alert alert-warning mb-0">
                                No tienes proyectos base disponibles para ligar esta operación.
                                Primero crea un proyecto de construcción, remodelación o regularización.
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card-footer d-flex justify-content-between">
                <a href="{{ route('applicant.procedures.index') }}" class="btn btn-outline-secondary">
                    Volver
                </a>

                <button type="submit" class="btn btn-primary" {{ $projects->count() === 0 ? 'disabled' : '' }}>
                    Ligar trámite al proyecto
                </button>
            </div>
        </form>
    </div>
</div>
@endsection