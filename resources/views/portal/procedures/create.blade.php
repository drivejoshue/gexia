@extends('layouts.portal')

@section('title', 'Nuevo trámite')

@section('page-header')
<div class="page-header d-print-none">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle page-pretitle-muted">Operación</div>
                <h2 class="page-title">Nuevo trámite</h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <a href="{{ route('portal.procedures.index') }}" class="btn btn-outline-secondary">
                    Volver
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@section('content')
<form method="POST" action="{{ route('portal.procedures.store') }}">
    @csrf

    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Datos del trámite</h3>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Sitio</label>
                            <select name="site_id" class="form-select" required>
                                <option value="">Selecciona</option>
                                @foreach($sites as $site)
                                    <option value="{{ $site->id }}" @selected(old('site_id') == $site->id)>
                                        {{ $site->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Tipo de trámite</label>
                            <select name="procedure_type_id" class="form-select" required>
                                <option value="">Selecciona</option>
                                @foreach($types as $type)
                                    <option value="{{ $type->id }}" @selected(old('procedure_type_id') == $type->id)>
                                        {{ $type->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label">Título</label>
                            <input
                                type="text"
                                name="title"
                                value="{{ old('title') }}"
                                class="form-control"
                                maxlength="220"
                                placeholder="Opcional, si lo dejas vacío se genera automáticamente">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Prioridad</label>
                            <select name="priority" class="form-select">
                                <option value="normal" @selected(old('priority') === 'normal')>Normal</option>
                                <option value="low" @selected(old('priority') === 'low')>Baja</option>
                                <option value="high" @selected(old('priority') === 'high')>Alta</option>
                                <option value="urgent" @selected(old('priority') === 'urgent')>Urgente</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <a href="{{ route('portal.procedures.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Crear trámite</button>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Notas</h3>
                </div>
                <div class="card-body">
                    <div class="text-secondary small">
                        El tenant no se selecciona manualmente. Este trámite quedará ligado automáticamente al tenant del usuario autenticado.
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection