@extends('layouts.portal')

@section('title', 'Mis documentos reutilizables')

@section('page-header')
<div class="page-header d-print-none">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle page-pretitle-muted">Portal del gestor</div>
                <h2 class="page-title">Mis documentos reutilizables</h2>
                <div class="text-secondary">
                    Estos documentos se conservan para adjuntarlos al validar trámites.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('content')
<div class="container-xl">

    @if(session('ok'))
        <div class="alert alert-success">{{ session('ok') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <div class="fw-bold mb-1">Corrige lo siguiente:</div>
            <ul class="mb-0">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="alert alert-info">
        <div class="fw-bold mb-1">Uso de estos documentos</div>
        <div>
            Aquí cargas los documentos del gestor que después se podrán adjuntar al validar un trámite.
            Por ahora se manejan dos: identificación oficial del representante legal y poder notarial.
        </div>
    </div>

    <div class="row g-3">
        @foreach($definitions as $doc)
            <div class="col-12 col-lg-6">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                            <div>
                                <div class="fw-bold">{{ $doc->name }}</div>
                                <div class="text-secondary small">{{ $doc->code }}</div>
                            </div>

                            @if($doc->current)
                                <span class="badge bg-green-lt text-green">Cargado</span>
                            @else
                                <span class="badge bg-warning-lt text-warning">Pendiente</span>
                            @endif
                        </div>

                        @if($doc->description)
                            <div class="text-secondary small mb-3">
                                {{ $doc->description }}
                            </div>
                        @endif

                        @if($doc->current)
                            <div class="border rounded p-3 mb-3">
                                <div class="text-secondary small mb-1">Archivo actual</div>
                                <div class="fw-medium">{{ $doc->current->file_name }}</div>
                                <div class="text-secondary small mt-1">
                                    Cargado: {{ \Carbon\Carbon::parse($doc->current->created_at)->format('d/m/Y H:i') }}
                                </div>

                              <div class="mt-2 d-flex gap-2 flex-wrap">
      <a href="{{ route('portal.attachments.view', ['attachment' => $doc->current->attachment_id]) }}"
       target="_blank"
       rel="noopener noreferrer"
       class="btn btn-sm btn-outline-primary">
        Ver archivo
    </a>

    <a href="{{ route('portal.attachments.download', ['attachment' => $doc->current->attachment_id]) }}"
       class="btn btn-sm btn-primary">
        Descargar
    </a>
</div>
                            </div>
                        @endif

                        <form method="POST"
                              action="{{ route('portal.manager-reusable.store', $doc->code) }}"
                              enctype="multipart/form-data">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label">
                                    {{ $doc->current ? 'Reemplazar archivo' : 'Subir archivo' }}
                                </label>
                                <input type="file"
                                       name="file"
                                       class="form-control"
                                       accept=".pdf,.jpg,.jpeg,.png"
                                       required>
                                <div class="form-hint">
                                    Formatos permitidos: PDF, JPG, JPEG, PNG. Máximo 10 MB.
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                {{ $doc->current ? 'Reemplazar documento' : 'Guardar documento' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection