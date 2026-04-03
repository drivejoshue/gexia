@extends('layouts.sysadmin')

@section('title', 'Documentos externos')
@section('page_title', 'Documentos externos')
@section('page_subtitle', 'Repositorio manual para IA del tenant')

@section('content')
<div class="row g-4">
    <div class="col-12">
        <div class="card sa-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">Documentos indexados</h3>
                <a href="{{ route('sysadmin.tenants.ai-documents.create', $row->tenant_id) }}" class="btn btn-primary">
                    Cargar documento
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th>Título</th>
                            <th>Fuente</th>
                            <th>Tipo</th>
                            <th>Estatus</th>
                            <th>Fecha</th>
                            <th>URL</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($documents as $doc)
                            <tr>
                                <td>{{ $doc->title }}</td>
                                <td>{{ $doc->source_name }}</td>
                                <td>{{ $doc->document_type }}</td>
                                <td>{{ $doc->status }}</td>
                                <td>{{ $doc->fetched_at }}</td>
                                <td>
                                    @if($doc->url)
                                        <a href="{{ $doc->url }}" target="_blank">Abrir</a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-muted">Aún no hay documentos externos indexados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection