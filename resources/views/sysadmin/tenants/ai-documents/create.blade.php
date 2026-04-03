@extends('layouts.sysadmin')

@section('title', 'Cargar documento externo')
@section('page_title', 'Cargar documento externo')
@section('page_subtitle', 'Carga manual de documentos para indexación IA')

@section('content')
<div class="row g-4">
    <div class="col-12">
        <div class="card sa-card">
            <div class="card-header">
                <h3 class="card-title">Nuevo documento externo</h3>
            </div>

            <form method="POST"
                  action="{{ route('sysadmin.tenants.ai-documents.store', $row->tenant_id) }}"
                  enctype="multipart/form-data">
                @csrf

                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Fuente</label>
                            <select name="source_id" class="form-select" required>
                                @foreach($sources as $source)
                                    <option value="{{ $source->id }}">
                                        {{ $source->name }} · {{ $source->source_type }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label">Título</label>
                            <input type="text" name="title" class="form-control" required value="{{ old('title') }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Tipo</label>
                            <input type="text" name="document_type" class="form-control" value="{{ old('document_type', 'manual_upload') }}" required>
                        </div>

                       <div class="col-md-8">
    <label class="form-label">URL pública opcional</label>
    <input
        type="url"
        name="url"
        class="form-control"
        value="{{ old('url') }}"
        placeholder="Déjala vacía si el PDF fue cargado manualmente"
    >
    <div class="form-hint">
        Para PDFs/manual uploads, normalmente puedes dejar este campo vacío.
        Solo úsalo si el documento tiene una URL pública propia y distinta.
    </div>
</div>
                        <div class="col-md-2">
                            <label class="form-label">Publicado</label>
                            <input type="date" name="published_at" class="form-control" value="{{ old('published_at') }}">
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">Estatus</label>
                            <select name="status" class="form-select">
                                <option value="active" selected>active</option>
                                <option value="inactive">inactive</option>
                            </select>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label">Archivo</label>
                            <input type="file" name="file" class="form-control" accept=".pdf,.txt,.md,.html,.htm,.csv">
                          <div class="form-hint">
    Puedes subir PDF/TXT/MD/HTML/CSV.
    Si el archivo trae texto legible, el sistema podrá indexarlo.
    Si es PDF, puede quedar pendiente de digestión.
    Si no subes archivo, entonces sí debes pegar el texto manualmente.
</div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label">Resumen opcional</label>
                            <textarea name="summary" rows="3" class="form-control">{{ old('summary') }}</textarea>
                        </div>

                       <div class="col-md-12">
    <label class="form-label">Texto a indexar (opcional si subes archivo)</label>
    <textarea name="content_text" rows="14" class="form-control">{{ old('content_text') }}</textarea>
    <div class="form-hint">
        Si subes TXT/MD/HTML/CSV, el sistema puede tomar el texto automáticamente.
        Si subes PDF, puede quedar pendiente de digestión para procesarlo después con el mismo botón de digestión.
        Si no subes archivo, entonces sí debes pegar aquí el texto a indexar.
    </div>
</div>
                    </div>
                </div>

                <div class="card-footer d-flex justify-content-between">
                    <a href="{{ route('sysadmin.tenants.ai-documents.index', $row->tenant_id) }}" class="btn btn-outline-secondary">
                        Volver
                    </a>
                   <button class="btn btn-primary">Guardar e indexar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection