@extends('layouts.guest')

@section('title', 'Carga pública de evidencias')

@section('content')
<div class="container py-5" style="max-width: 820px;">
    @if(session('ok'))
        <div class="alert alert-success">{{ session('ok') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body p-4">
            <div class="mb-4">
                <div class="text-secondary small">Carga pública</div>
                <h2 class="mb-1">Evidencias de obra</h2>

                @if($isClosed)
                    <div class="alert alert-secondary mt-3 mb-0">
                        Este enlace ya fue cerrado. La carga quedó finalizada y ya no se permiten nuevos archivos.
                    </div>
                @else
                    <div class="text-secondary">
                        Puedes subir evidencias poco a poco. Cuando completes todo lo requerido, presiona
                        <strong>Finalizar y salir</strong>. Después de eso, el enlace quedará cerrado.
                    </div>
                @endif
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="small text-secondary">Proyecto</div>
                    <div class="fw-semibold">{{ $link->project_name ?: '—' }}</div>
                </div>

                <div class="col-md-6">
                    <div class="small text-secondary">Folio</div>
                    <div class="fw-semibold">{{ $link->folio ?: '—' }}</div>
                </div>

                <div class="col-12">
                    <div class="small text-secondary">Trámite</div>
                    <div class="fw-semibold">{{ $link->title ?: 'Evidencias de obra' }}</div>
                </div>
            </div>

            @if(!$isClosed)
                <div class="mb-4">
                    @if($requiredPending > 0)
                        <div class="alert alert-warning mb-0">
                            Aún faltan {{ $requiredPending }} documento(s) requerido(s) por subir para poder finalizar.
                        </div>
                    @else
                        <div class="alert alert-success mb-0">
                            Ya están cargados todos los requeridos. Puedes reenviar alguno si deseas reemplazarlo, o finalizar y salir.
                        </div>
                    @endif
                </div>
            @endif

            @if($canUpload)
                <form method="POST"
                      action="{{ route('public.works-evidence.store', ['token' => $link->token]) }}"
                      enctype="multipart/form-data">
                    @csrf

                    <div class="row g-3">
                        @foreach($documents as $doc)
                            <div class="col-12">
                                <div class="border rounded-3 p-3">
                                    <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap mb-2">
                                        <div>
                                            <div class="fw-semibold">{{ $doc['name'] }}</div>

                                            @if(!empty($doc['description']))
                                                <div class="text-secondary small mb-1">{{ $doc['description'] }}</div>
                                            @endif

                                            <div class="small text-secondary">
                                                {{ !empty($doc['is_required']) ? 'Requerido para cerrar etapa' : 'Opcional' }}
                                                @if(!empty($doc['allowed_mime']))
                                                    · Permitidos: {{ $doc['allowed_mime'] }}
                                                @endif
                                            </div>
                                        </div>

                                        @if(!empty($doc['uploaded']))
                                            <span class="badge bg-green-lt text-green">Ya subido</span>
                                        @else
                                            <span class="badge bg-warning-lt text-warning">Pendiente</span>
                                        @endif
                                    </div>

                                    @if(!empty($doc['current_attachment']))
                                        <div class="alert alert-light border small py-2 px-3 mb-3">
                                            <div><strong>Archivo actual:</strong> {{ $doc['current_attachment']->file_name }}</div>
                                            <div class="text-secondary">
                                                {{ \Carbon\Carbon::parse($doc['current_attachment']->created_at)->format('d/m/Y H:i') }}
                                                @if(!empty($doc['uploaded_by_this_link']))
                                                    · enviado por este enlace
                                                @endif
                                            </div>
                                        </div>
                                    @endif

                                    <input type="file"
                                           name="files[{{ $doc['document_key'] }}]"
                                           class="form-control"
                                           accept="{{ $doc['accept'] ?? 'image/*,.pdf,application/pdf' }}">

                                    <div class="form-hint mt-2">
                                        En celular puedes abrir cámara o elegir la imagen desde la galería.
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <button type="submit" class="btn btn-primary w-100 mt-4">
                        Enviar evidencias
                    </button>
                </form>

                @if($allRequiredUploaded)
                    <form method="POST"
                          action="{{ route('public.works-evidence.finish', ['token' => $link->token]) }}"
                          class="mt-3">
                        @csrf
                        <button type="submit" class="btn btn-success w-100">
                            Finalizar y salir
                        </button>
                    </form>
                @endif
            @else
                <div class="row g-3">
                    @foreach($documents as $doc)
                        <div class="col-12">
                            <div class="border rounded-3 p-3 bg-light">
                                <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap mb-2">
                                    <div>
                                        <div class="fw-semibold">{{ $doc['name'] }}</div>
                                        <div class="small text-secondary">
                                            {{ !empty($doc['is_required']) ? 'Requerido para cerrar etapa' : 'Opcional' }}
                                        </div>
                                    </div>

                                    @if(!empty($doc['uploaded']))
                                        <span class="badge bg-green-lt text-green">Subido</span>
                                    @else
                                        <span class="badge bg-secondary-lt text-secondary">No enviado</span>
                                    @endif
                                </div>

                                @if(!empty($doc['current_attachment']))
                                    <div class="small text-secondary">
                                        Archivo actual: {{ $doc['current_attachment']->file_name }}
                                        · {{ \Carbon\Carbon::parse($doc['current_attachment']->created_at)->format('d/m/Y H:i') }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection