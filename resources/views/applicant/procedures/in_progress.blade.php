@extends('layouts.applicant')

@section('title', 'Expedientes en trámite')
@section('page_kicker', 'Seguimiento operativo')
@section('page_title', 'Expedientes en trámite')

@php
    $statusMap = [
        'draft'     => ['Borrador', 'soft-badge-amber', 'ti-edit'],
        'returned'  => ['Devuelto', 'soft-badge-amber', 'ti-corner-down-left'],
        'submitted' => ['En verificación', 'soft-badge-blue', 'ti-send'],
        'in_review' => ['En proceso', 'soft-badge-blue', 'ti-loader-2'],
        'approved'  => ['Aprobado', 'soft-badge-green', 'ti-circle-check'],
        'rejected'  => ['Rechazado', 'soft-badge-red', 'ti-alert-circle'],
        'completed' => ['Completado', 'soft-badge-green', 'ti-rosette-discount-check'],
        'closed'    => ['Cerrado', 'soft-badge-gray', 'ti-lock'],
    ];

    $rows = collect($rows ?? $procedures ?? []);
    $focusId = (int) request('focus', 0);

    $total = $rows->count();
    $returnedCount = $rows->where('status', 'returned')->count();
    $activeCount = $rows->filter(fn($r) => in_array($r->status, ['submitted', 'in_review'], true))->count();
    $doneCount = $rows->filter(fn($r) => in_array($r->status, ['approved', 'completed', 'closed'], true))->count();

    $focusedRow = $rows->firstWhere('id', $focusId) ?: $rows->first();
@endphp

@php
    $stageLabelMap = [
        'request_submission' => 'Solicitud del proyecto',
        'requirements_upload' => 'Carga de requisitos',
        'manager_validation' => 'Validación del gestor',
        'biologist_review' => 'Dictamen / revisión técnica',
        'filing_and_payment' => 'Presentación, orden de pago y acuse',
        'publications' => 'Publicaciones y acuse de entrega',
        'resolution_upload' => 'Resolutivo',
        'registry_closure' => 'Cierre de registro',
    ];
@endphp

@push('styles')
<style>
    .tray-grid{
        display:grid;
        grid-template-columns: minmax(360px, .95fr) minmax(420px, 1.25fr);
        gap:1rem;
    }

    @media (max-width: 1199.98px){
        .tray-grid{
            grid-template-columns: 1fr;
        }
    }

    .tray-list-card{
        border-radius:20px;
        background:rgba(255,255,255,.9);
        border:1px solid rgba(31,78,121,.08);
    }

    .tray-item{
        border:1px solid rgba(31,78,121,.09);
        border-radius:16px;
        background:rgba(255,255,255,.92);
        padding:1rem;
        transition:.16s ease;
        text-decoration:none;
        color:inherit;
        display:block;
    }

    .tray-item:hover{
        transform:translateY(-1px);
        box-shadow:0 10px 24px rgba(19,44,76,.06);
        color:inherit;
    }

    .tray-item.is-active{
        border-color:rgba(31,78,121,.22);
        background:rgba(31,78,121,.05);
        box-shadow:0 10px 22px rgba(19,44,76,.06);
    }

    .tray-summary-card{
        border-radius:20px;
        background:rgba(255,255,255,.94);
        border:1px solid rgba(31,78,121,.08);
    }

    .tray-kbox{
        border:1px solid rgba(31,78,121,.08);
        border-radius:16px;
        background:rgba(255,255,255,.86);
        padding:1rem;
        height:100%;
    }

    .tray-kbox .k{
        font-size:.75rem;
        color:var(--inst-muted);
    }

    .tray-kbox .v{
        font-size:1.15rem;
        font-weight:700;
        color:var(--inst-primary-dark);
        margin-top:.2rem;
    }

    .tray-empty{
        border:1px dashed rgba(31,78,121,.18);
        border-radius:18px;
        background:rgba(255,255,255,.82);
        padding:2rem;
        text-align:center;
        color:var(--inst-muted);
    }
</style>
@endpush

@section('header_actions')
    <a href="{{ route('applicant.procedures.mine') }}" class="btn btn-outline-secondary">
        <i class="ti ti-file-text me-1"></i>
        Mis trámites
    </a>

    <a href="{{ route('applicant.projects.index') }}" class="btn btn-outline-primary">
        <i class="ti ti-folders me-1"></i>
        Mis proyectos
    </a>
@endsection

@section('content')
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card card-soft border-0 overflow-hidden">
            <div class="card-body p-4 p-xl-5">
                <div class="row g-4 align-items-center">
                    <div class="col-xl-8">
                        <span class="soft-badge soft-badge-blue mb-3">
                            <i class="ti ti-briefcase"></i>
                            Bandeja operativa
                        </span>

                        <h1 class="mb-2" style="font-size:1.55rem; color:var(--inst-primary-dark);">
                            Seguimiento de expedientes en trámite
                        </h1>

                        <div class="text-secondary" style="max-width:900px;">
                            Aquí ves los expedientes que ya tienen vida operativa. La columna izquierda funciona como bandeja de trabajo y la derecha muestra el resumen del expediente seleccionado.
                        </div>
                    </div>

                    <div class="col-xl-4">
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="metric-card p-3 h-100">
                                    <div class="text-secondary small">Total</div>
                                    <div class="fs-1 fw-bold">{{ $total }}</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="metric-card p-3 h-100">
                                    <div class="text-secondary small">Activos</div>
                                    <div class="fs-1 fw-bold">{{ $activeCount }}</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="metric-card p-3 h-100">
                                    <div class="text-secondary small">Devueltos</div>
                                    <div class="fs-1 fw-bold">{{ $returnedCount }}</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="metric-card p-3 h-100">
                                    <div class="text-secondary small">Concluidos</div>
                                    <div class="fs-1 fw-bold">{{ $doneCount }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if($rows->count())
    <div class="tray-grid">
        <div class="tray-list-card card border-0">
            <div class="card-body p-3 p-xl-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="section-title">Bandeja</h3>
                    <span class="soft-badge soft-badge-gray">
                        <i class="ti ti-list-details"></i>
                        {{ $rows->count() }} expedientes
                    </span>
                </div>

                <div class="d-flex flex-column gap-3">
                    @foreach($rows as $row)
                        @php
                            [$statusLabel, $statusClass, $statusIcon] =
                                $statusMap[$row->status] ?? [$row->status, 'soft-badge-gray', 'ti-history'];

                            $isActive = (int) $focusId === (int) $row->id || (!$focusId && $focusedRow && (int) $focusedRow->id === (int) $row->id);
                            $updatedText = !empty($row->updated_at)
                                ? \Illuminate\Support\Carbon::parse($row->updated_at)->format('d/m/Y H:i')
                                : '—';
                        @endphp

                        <a href="{{ route('applicant.procedures.in_progress', ['focus' => $row->id]) }}"
                           class="tray-item {{ $isActive ? 'is-active' : '' }}">
                            <div class="d-flex justify-content-between align-items-start gap-3">
                                <div class="min-w-0">
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        <span class="soft-badge {{ $statusClass }}">
                                            <i class="ti {{ $statusIcon }}"></i>
                                            {{ $statusLabel }}
                                        </span>
@if(!empty($row->current_stage_key))
    <span class="soft-badge soft-badge-gray">
        <i class="ti ti-git-branch"></i>
        {{ $stageLabelMap[$row->current_stage_key] ?? $row->current_stage_key }}
    </span>
@endif
                                    </div>

                                    <div class="fw-semibold">{{ $row->folio ?? 'Sin folio' }}</div>
                                    <div class="text-secondary small">
                                        {{ $row->procedure_type_name ?? 'Trámite' }}
                                    </div>
                                    <div class="text-secondary small mt-1">
                                        {{ $row->project_name ?? 'Proyecto' }}  }}
                                    </div>
                                </div>

                                <div class="text-end text-secondary small">
                                    {{ $updatedText }}
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="tray-summary-card card border-0">
            <div class="card-body p-4">
                @if($focusedRow)
                    @php
                        [$fStatusLabel, $fStatusClass, $fStatusIcon] =
                            $statusMap[$focusedRow->status] ?? [$focusedRow->status, 'soft-badge-gray', 'ti-history'];

                        $focusedUpdated = !empty($focusedRow->updated_at)
                            ? \Illuminate\Support\Carbon::parse($focusedRow->updated_at)->format('d/m/Y H:i')
                            : '—';
                    @endphp

                    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
                        <div>
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                <span class="soft-badge {{ $fStatusClass }}">
                                    <i class="ti {{ $fStatusIcon }}"></i>
                                    {{ $fStatusLabel }}
                                </span>

                              @if(!empty($focusedRow->current_stage_key))
    <span class="soft-badge soft-badge-blue">
        <i class="ti ti-git-branch"></i>
        {{ $stageLabelMap[$focusedRow->current_stage_key] ?? $focusedRow->current_stage_key }}
    </span>
@endif
                            </div>

                            <h2 class="mb-1" style="font-size:1.25rem; color:var(--inst-primary-dark);">
                                {{ $focusedRow->folio ?? 'Sin folio' }}
                            </h2>

                            <div class="text-secondary">
                                {{ $focusedRow->procedure_type_name ?? 'Trámite' }}
                            </div>
                        </div>

                        <a href="{{ route('applicant.procedures.show', ['procedure' => $focusedRow->id]) }}"
                           class="btn btn-primary">
                            <i class="ti ti-folder-open me-1"></i>
                            Abrir expediente
                        </a>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="tray-kbox">
                                <div class="k">Proyecto</div>
                                <div class="v">{{ $focusedRow->project_name ?? '—' }}</div>
                               
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="tray-kbox">
                                <div class="k">Última actualización</div>
                                <div class="v">{{ $focusedUpdated }}</div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="tray-kbox">
                                <div class="k">Fase actual</div>
<div class="v">{{ $stageLabelMap[$focusedRow->current_stage_key ?? ''] ?? ($focusedRow->current_stage_key ?? '—') }}</div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="tray-kbox">
                                <div class="k">Estado</div>
                                <div class="v">{{ $fStatusLabel }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="card toolbar-card border-0">
                        <div class="card-body p-3">
                            <div class="fw-semibold mb-2">Lectura rápida</div>

                            <div class="text-secondary small mb-3">
                                Este panel sirve como bandeja profesional de expedientes activos. Desde aquí puedes detectar rápido qué expediente abrir y cuál requiere atención.
                            </div>

                            <div class="d-grid gap-2">
                                <a href="{{ route('applicant.procedures.show', ['procedure' => $focusedRow->id]) }}"
                                   class="btn btn-primary">
                                    <i class="ti ti-folder-open me-1"></i>
                                    Abrir expediente
                                </a>

                                <a href="{{ route('applicant.procedures.mine', ['project_id' => $focusedRow->project_id ?? 0]) }}"
                                   class="btn btn-outline-secondary">
                                    <i class="ti ti-file-text me-1"></i>
                                    Ver todos los trámites del proyecto
                                </a>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="tray-empty">
                        No hay expediente seleccionado.
                    </div>
                @endif
            </div>
        </div>
    </div>
@else
    <div class="tray-empty">
        No hay expedientes en trámite por el momento.
    </div>
@endif
@endsection