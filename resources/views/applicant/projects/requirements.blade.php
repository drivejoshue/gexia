@extends('layouts.applicant')

@section('title', 'Subida de requisitos')
@section('page_kicker', 'Proyecto iniciado')
@section('page_title', 'Carga de requisitos')

@php
    $sessionOpenProcedureId = (int) session()->pull('ui.open_procedure_id', 0);
    $sessionFocusRequirementId = (int) session()->pull('ui.focus_requirement_id', 0);

    $openProcedureId = (int) request('open_procedure', $sessionOpenProcedureId);
    $focusRequirementId = (int) request('focus_requirement', $sessionFocusRequirementId);

    $projectCreatedAt = !empty($project->created_at)
        ? \Illuminate\Support\Carbon::parse($project->created_at)->format('d/m/Y H:i')
        : '—';

    $procedureStatusMap = [
        'draft'     => ['Borrador', 'soft-badge-amber', 'ti-edit'],
        'returned'  => ['Devuelto', 'soft-badge-amber', 'ti-corner-down-left'],
        'submitted' => ['Enviado', 'soft-badge-blue', 'ti-send'],
        'in_review' => ['En revisión', 'soft-badge-blue', 'ti-search'],
        'approved'  => ['Aprobado', 'soft-badge-green', 'ti-circle-check'],
        'rejected'  => ['Rechazado', 'soft-badge-red', 'ti-alert-circle'],
        'closed'    => ['Cerrado', 'soft-badge-gray', 'ti-lock'],
    ];

    $procedureCollection = collect($procedures ?? []);

    $totalProcedures = $procedureCollection->count();
    $totalRequirements = $procedureCollection->sum(fn ($p) => collect($p->requirements ?? [])->count());
    $totalMissing = $procedureCollection->sum(fn ($p) => (int) ($p->missing_total ?? 0));
    $totalReady = $procedureCollection->filter(fn ($p) => !empty($p->can_submit))->count();
@endphp

@section('header_actions')
    <a href="{{ route('applicant.projects.index') }}" class="btn btn-outline-primary d-none d-md-inline-flex">
        <i class="ti ti-folders me-1"></i>
        Mis proyectos
    </a>

    <a href="{{ route('applicant.procedures.mine', ['project_id' => $project->id]) }}" class="btn btn-outline-secondary">
        <i class="ti ti-file-text me-1"></i>
        Ver trámites
    </a>
@endsection

@push('styles')
<style>
    .req-procedure-card .card-header{
        background: linear-gradient(180deg, rgba(255,255,255,.96), rgba(247,250,253,.94));
        border-bottom: 1px solid rgba(31,78,121,.08);
    }

    .req-procedure-card .progress{
        height: .5rem;
        background: rgba(31,78,121,.08);
    }

    .req-item{
        border: 1px solid rgba(31,78,121,.10);
        border-radius: 16px;
        background: rgba(255,255,255,.92);
    }

    .req-item[open]{
        box-shadow: 0 10px 22px rgba(19,44,76,.05);
    }

    .req-item > summary{
        list-style: none;
        cursor: pointer;
        padding: 1rem 1rem .9rem 1rem;
    }

    .req-item > summary::-webkit-details-marker{
        display: none;
    }

    .req-summary-arrow{
        width: 2rem;
        height: 2rem;
        border-radius: 999px;
        border: 1px solid rgba(31,78,121,.12);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: var(--inst-primary);
        background: #fff;
        transition: transform .18s ease;
    }

    .req-item[open] .req-summary-arrow{
        transform: rotate(180deg);
    }

    .req-body{
        padding: 0 1rem 1rem 1rem;
    }

    .req-file-panel{
        border: 1px dashed rgba(31,78,121,.18);
        border-radius: 14px;
        padding: .9rem;
        background: rgba(31,78,121,.03);
    }

    .req-reuse-item{
        border: 1px solid rgba(31,78,121,.10);
        border-radius: 14px;
        padding: .8rem;
        background: rgba(255,255,255,.95);
    }

    .req-muted-box{
        border: 1px solid rgba(31,78,121,.08);
        border-radius: 14px;
        background: rgba(255,255,255,.82);
        padding: .9rem;
    }

    .req-filter-card{
        border-radius: 18px;
        background: rgba(255,255,255,.82);
    }

    .req-procedure-card > summary {
    list-style: none;
    cursor: pointer;
}

.req-procedure-card > summary::-webkit-details-marker {
    display: none;
}

.req-procedure-card .procedure-toggle-label {
    pointer-events: none;
}

.req-procedure-card[open] .procedure-toggle-label {
    background: rgba(31,78,121,.08);
}
</style>
@endpush

@section('content')
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card card-soft border-0 overflow-hidden">
            <div class="card-body p-4 p-xl-5">
                <div class="row g-4 align-items-center">
                    <div class="col-xl-8">
                        <span class="soft-badge soft-badge-blue mb-3">
                            <i class="ti ti-upload"></i>
                            Expediente en captura
                        </span>

                        <h1 class="mb-2" style="font-size:1.55rem; color:var(--inst-primary-dark);">
                            {{ $project->name }}
                        </h1>

                        <div class="text-secondary">
    Tipo: <b>{{ $project->project_type_name ?? '—' }}</b>
    · Código: <b>{{ $project->code }}</b>
    · Creado: <b>{{ $projectCreatedAt }}</b>
</div>

@if(!empty($project->description))
    <div class="text-secondary mt-2">
        {{ $project->description }}
    </div>
@endif

                        <div class="req-muted-box mt-4">
                            <div class="d-flex gap-2 align-items-start">
                                <i class="ti ti-info-circle text-primary mt-1"></i>
                                <div class="small text-secondary">
                                    Sube cada requisito en PDF. Si un documento aplica para varios trámites del mismo proyecto,
                                    al cargarlo una vez podrá reutilizarse cuando corresponda. Los trámites enviados ya no se editan,
                                    salvo que hayan sido devueltos o tengan un requisito observado/rechazado.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-4">
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="metric-card p-3 h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="metric-icon"><i class="ti ti-files"></i></span>
                                        <span class="soft-badge soft-badge-gray">Total</span>
                                    </div>
                                    <div class="text-secondary small">Trámites</div>
                                    <div class="fs-1 fw-bold">{{ $totalProcedures }}</div>
                                </div>
                            </div>

                            <div class="col-6">
                                <div class="metric-card p-3 h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="metric-icon"><i class="ti ti-list-check"></i></span>
                                        <span class="soft-badge soft-badge-blue">Carga</span>
                                    </div>
                                    <div class="text-secondary small">Requisitos</div>
                                    <div class="fs-1 fw-bold">{{ $totalRequirements }}</div>
                                </div>
                            </div>

                            <div class="col-6">
                                <div class="metric-card p-3 h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="metric-icon"><i class="ti ti-alert-triangle"></i></span>
                                        <span class="soft-badge soft-badge-amber">Pendiente</span>
                                    </div>
                                    <div class="text-secondary small">Faltantes</div>
                                    <div class="fs-1 fw-bold">{{ $totalMissing }}</div>
                                </div>
                            </div>

                            <div class="col-6">
                                <div class="metric-card p-3 h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="metric-icon"><i class="ti ti-send"></i></span>
                                        <span class="soft-badge soft-badge-green">Listos</span>
                                    </div>
                                    <div class="text-secondary small">Para enviar</div>
                                    <div class="fs-1 fw-bold">{{ $totalReady }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card req-filter-card border-0 mt-3">
            <div class="card-body p-3 p-xl-4">
                <div class="row g-3 align-items-center">
                    <div class="col-xl-7">
                        <div class="input-icon">
                            <span class="input-icon-addon">
                                <i class="ti ti-search"></i>
                            </span>
                            <input
                                type="text"
                                id="procedureSearch"
                                class="form-control"
                                placeholder="Buscar trámite por nombre, folio o etapa actual..."
                            >
                        </div>
                    </div>

                    <div class="col-xl-5">
                        <div class="text-secondary small">
                            Se expanden primero los trámites con pendientes o incidencias. Los requisitos completos quedan contraídos para que la pantalla sea más limpia.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row row-cards">
    @forelse($procedures as $procedure)
        @php
            [$procedureStatusLabel, $procedureStatusClass, $procedureStatusIcon] =
                $procedureStatusMap[$procedure->status] ?? [$procedure->status, 'soft-badge-gray', 'ti-history'];

            $requirements = collect($procedure->requirements ?? []);

            $hasRequirementIssues = $requirements->contains(function ($r) {
                return in_array($r->status, ['observed', 'rejected'], true);
            });

            $isEditable = in_array($procedure->status, ['draft', 'returned'], true) || $hasRequirementIssues;
            $isProcedureComplete = ((int) ($procedure->missing_total ?? 0) === 0);

            $completedTotal = (int) ($procedure->completed_total ?? 0);
            $requiredTotal = max((int) ($procedure->required_total ?? 0), 0);
            $missingTotal = (int) ($procedure->missing_total ?? 0);
            $progressPercent = $requiredTotal > 0 ? (int) round(($completedTotal / $requiredTotal) * 100) : 0;

            $shouldOpenProcedure =
                $openProcedureId === (int) $procedure->id
                || (!$isProcedureComplete)
                || $hasRequirementIssues;

            $openedIncompleteRequirement = false;
        @endphp

        <div
            class="col-12 procedure-card"
            id="procedure-{{ $procedure->id }}"
            data-name="{{ strtolower(trim(($procedure->procedure_type_name ?? '').' '.($procedure->folio ?? '').' '.($procedure->current_stage_key ?? '').' '.($procedureStatusLabel ?? ''))) }}"
        >
            <details class="card card-soft border-0 req-procedure-card" {{ $shouldOpenProcedure ? 'open' : '' }}>
                <summary class="card-header d-flex justify-content-between align-items-start gap-3 flex-wrap p-4" style="list-style:none; cursor:pointer;">
                    <div class="min-w-0">
                        <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                            <span class="soft-badge {{ $procedureStatusClass }}">
                                <i class="ti {{ $procedureStatusIcon }}"></i>
                                {{ $procedureStatusLabel }}
                            </span>

                            <span class="soft-badge soft-badge-blue">
                                <i class="ti ti-list-check"></i>
                                {{ $completedTotal }}/{{ $requiredTotal }} completos
                            </span>

                            @if($missingTotal > 0)
                                <span class="soft-badge soft-badge-amber">
                                    <i class="ti ti-alert-triangle"></i>
                                    Faltan {{ $missingTotal }}
                                </span>
                            @else
                                <span class="soft-badge soft-badge-green">
                                    <i class="ti ti-circle-check"></i>
                                    Listo para envío
                                </span>
                            @endif
                        </div>

                        <h3 class="mb-1" style="font-size:1.08rem;">
                            {{ $procedure->procedure_type_name }}
                        </h3>

                        <div class="text-secondary small">
                            {{ $procedure->folio }} · Etapa actual: {{ $procedure->current_stage_key ?: '—' }}
                        </div>

                        <div class="mt-3" style="max-width:420px;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-secondary small">Avance documental</span>
                                <span class="fw-semibold small">{{ $progressPercent }}%</span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar" style="width: {{ $progressPercent }}%;" role="progressbar" aria-valuenow="{{ $progressPercent }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 align-items-center justify-content-end">
                        @if($isEditable)
                            <span class="soft-badge soft-badge-blue">
                                <i class="ti ti-edit"></i>
                                Editable
                            </span>
                        @else
                            <span class="soft-badge soft-badge-gray">
                                <i class="ti ti-lock"></i>
                                Bloqueado
                            </span>
                        @endif

                        <span class="btn btn-outline-secondary btn-sm procedure-toggle-label">
                            Expandir / contraer
                        </span>
                    </div>
                </summary>

                <div class="card-body p-4">
                    <div class="d-flex flex-wrap gap-3 align-items-start justify-content-between mb-4">
                        <div class="text-secondary small" style="max-width:760px;">
                            Este trámite se envía de forma independiente. Se habilita cuando todos sus requisitos obligatorios están completos
                            y no existen incidencias pendientes por atender.
                        </div>

                        <div class="d-flex gap-2">
                            @if(!empty($procedure->can_submit) && $procedure->can_submit)
                                <form
                                    method="POST"
                                    action="{{ route('applicant.procedures.submit', ['procedure' => $procedure->id]) }}"
                                    class="js-confirm-submit"
                                    data-confirm-title="¿Enviar trámite?"
                                    data-confirm-text="Una vez enviado ya no podrás modificarlo, salvo que sea devuelto para corrección."
                                    data-confirm-button="Sí, enviar trámite"
                                    data-cancel-button="Cancelar"
                                    data-confirm-icon="warning"
                                >
                                    @csrf
                                    <button type="submit" class="btn btn-success">
                                        <i class="ti ti-send me-1"></i>
                                        Enviar trámite
                                    </button>
                                </form>
                            @else
                                <button type="button" class="btn btn-success" disabled>
                                    <i class="ti ti-send me-1"></i>
                                    Enviar trámite
                                </button>
                            @endif
                        </div>
                    </div>

                    @if(!$isEditable)
                        <div class="alert alert-secondary mb-4">
                            <div class="fw-semibold">Carga bloqueada</div>
                            <div class="small">
                                Este trámite ya fue enviado o ya se encuentra en proceso. Los documentos se conservan visibles,
                                pero no pueden modificarse desde aquí.
                            </div>
                        </div>
                    @elseif($hasRequirementIssues)
                        <div class="alert alert-warning mb-4">
                            <div class="fw-semibold">Hay incidencias por corregir</div>
                            <div class="small">
                                Uno o más requisitos fueron observados o rechazados. Revisa las observaciones, resube el PDF correcto y vuelve a completar el expediente.
                            </div>
                        </div>
                    @endif

                    @if($requirements->count())
                        <div class="row g-3">
                            @foreach($requirements as $req)
                                @php
                                    $reqStatusMap = [
                                        'pending'   => ['Pendiente', 'soft-badge-amber', 'ti-clock'],
                                        'uploaded'  => ['Subido', 'soft-badge-blue', 'ti-upload'],
                                        'observed'  => ['Observado', 'soft-badge-amber', 'ti-eye-exclamation'],
                                        'approved'  => ['Aprobado', 'soft-badge-green', 'ti-circle-check'],
                                        'rejected'  => ['Rechazado', 'soft-badge-red', 'ti-alert-circle'],
                                    ];

                                    [$label, $cls, $icon] = $reqStatusMap[$req->status] ?? [$req->status, 'soft-badge-gray', 'ti-history'];

                                    $reusableDocs = collect($req->reusableDocs ?? []);
                                    $hasLinkedAttachment = !empty($req->linkedAttachment);
                                    $hasReusable = $reusableDocs->count() > 0;

                                    $isComplete = !empty($req->is_complete);
                                    $hasIssue = in_array($req->status, ['observed', 'rejected'], true);

                                    $shouldOpenRequirement = false;

                                    if ($focusRequirementId === (int) $req->id) {
                                        $shouldOpenRequirement = true;
                                    } elseif ($hasIssue) {
                                        $shouldOpenRequirement = true;
                                    } elseif (
                                        !$isComplete
                                        && !$openedIncompleteRequirement
                                        && $openProcedureId === (int) $procedure->id
                                        && $focusRequirementId <= 0
                                    ) {
                                        $shouldOpenRequirement = true;
                                        $openedIncompleteRequirement = true;
                                    }

                                    $canShowLinked = $hasLinkedAttachment && \Illuminate\Support\Facades\Route::has('applicant.attachments.view');
                                    $canDownloadLinked = $hasLinkedAttachment;
                                @endphp

                                <div class="col-12" id="requirement-{{ $req->id }}">
                                    <details class="req-item" {{ $shouldOpenRequirement ? 'open' : '' }}>
                                        <summary class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                            <div class="min-w-0">
                                                <div class="fw-semibold">{{ $req->name }}</div>
                                                <div class="text-secondary small">{{ $req->code }}</div>

                                                @if($req->description)
                                                    <div class="text-secondary small mt-1">
                                                        {{ \Illuminate\Support\Str::limit($req->description, 160) }}
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="d-flex flex-wrap align-items-center gap-2">
                                                <span class="soft-badge {{ $cls }}">
                                                    <i class="ti {{ $icon }}"></i>
                                                    {{ $label }}
                                                </span>

                                                <span class="soft-badge soft-badge-blue">
                                                    <i class="ti ti-layers-linked"></i>
                                                    Reusable: {{ $req->reusable_level }}
                                                </span>

                                                @if($isComplete)
                                                    <span class="soft-badge soft-badge-green">
                                                        <i class="ti ti-circle-check"></i>
                                                        Completo
                                                    </span>
                                                @else
                                                    <span class="soft-badge soft-badge-amber">
                                                        <i class="ti ti-file-alert"></i>
                                                        Falta archivo
                                                    </span>
                                                @endif

                                                <span class="req-summary-arrow">
                                                    <i class="ti ti-chevron-down"></i>
                                                </span>
                                            </div>
                                        </summary>

                                        <div class="req-body">
                                            @if($req->observation)
                                                <div class="alert alert-danger mb-3">
                                                    <div class="fw-semibold mb-1">Observación</div>
                                                    <div class="small">{{ $req->observation }}</div>
                                                </div>
                                            @endif

                                            <div class="row g-3">
                                                <div class="col-xl-4">
                                                    <div class="req-file-panel h-100">
                                                        <div class="text-secondary small mb-2">Documento ligado al requisito</div>

                                                        @if($hasLinkedAttachment)
                                                            <div class="fw-semibold mb-1">
                                                                {{ $req->linkedAttachment->file_name }}
                                                            </div>

                                                            <div class="d-flex flex-wrap gap-2 mt-3">
                                                                @if($canShowLinked)
                                                                    <a href="{{ route('applicant.attachments.view', ['attachment' => $req->linkedAttachment->id]) }}"
                                                                       target="_blank"
                                                                       class="btn btn-outline-primary btn-sm">
                                                                        <i class="ti ti-eye me-1"></i>
                                                                        Ver PDF
                                                                    </a>
                                                                @else
                                                                    <button type="button" class="btn btn-outline-secondary btn-sm" disabled>
                                                                        <i class="ti ti-eye me-1"></i>
                                                                        Ver PDF
                                                                    </button>
                                                                @endif

                                                                @if($canDownloadLinked)
                                                                    <a href="{{ route('applicant.attachments.download', ['attachment' => $req->linkedAttachment->id]) }}"
                                                                       class="btn btn-outline-secondary btn-sm">
                                                                        <i class="ti ti-download me-1"></i>
                                                                        Descargar
                                                                    </a>
                                                                @else
                                                                    <button type="button" class="btn btn-outline-secondary btn-sm" disabled>
                                                                        <i class="ti ti-download me-1"></i>
                                                                        Descargar
                                                                    </button>
                                                                @endif
                                                            </div>
                                                        @else
                                                            <div class="text-secondary small mb-3">
                                                                Todavía no hay un archivo ligado a este requisito.
                                                            </div>

                                                            <button type="button" class="btn btn-outline-secondary btn-sm" disabled>
                                                                <i class="ti ti-eye me-1"></i>
                                                                Ver PDF
                                                            </button>
                                                        @endif
                                                    </div>
                                                </div>

                                                <div class="col-xl-4">
                                                    <div class="req-muted-box h-100">
                                                        <div class="text-secondary small mb-2">
                                                            {{ $hasIssue ? 'Resubir PDF corregido' : 'Subir PDF' }}
                                                        </div>

                                                        <form
                                                            method="POST"
                                                            action="{{ route('applicant.requirements.upload', ['requirement' => $req->id]) }}"
                                                            enctype="multipart/form-data"
                                                            class="d-flex flex-column gap-2"
                                                        >
                                                            @csrf
                                                            <input type="hidden" name="open_procedure" value="{{ $procedure->id }}">
                                                            <input type="hidden" name="focus_requirement" value="{{ $req->id }}">

                                                            <input
                                                                type="file"
                                                                name="pdf"
                                                                accept="application/pdf,.pdf"
                                                                class="form-control"
                                                                required
                                                                {{ !$isEditable ? 'disabled' : '' }}
                                                            >

                                                            <button
                                                                type="submit"
                                                                class="btn btn-primary"
                                                                {{ !$isEditable ? 'disabled' : '' }}
                                                            >
                                                                <i class="ti ti-upload me-1"></i>
                                                                {{ $hasIssue ? 'Resubir PDF' : 'Subir PDF' }}
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>

                                                <div class="col-xl-4">
                                                    <div class="req-muted-box h-100">
                                                        <div class="text-secondary small mb-2">Usar documento reusable del proyecto</div>

                                                        @if($reusableDocs->count())
                                                            <div class="d-flex flex-column gap-2">
                                                                @foreach($reusableDocs as $doc)
                                                                    <form
                                                                        method="POST"
                                                                        action="{{ route('applicant.requirements.reuse', ['requirement' => $req->id]) }}"
                                                                        class="req-reuse-item d-flex justify-content-between align-items-start gap-2 flex-wrap"
                                                                    >
                                                                        @csrf
                                                                        <input type="hidden" name="project_reusable_document_id" value="{{ $doc->id }}">
                                                                        <input type="hidden" name="open_procedure" value="{{ $procedure->id }}">
                                                                        <input type="hidden" name="focus_requirement" value="{{ $req->id }}">

                                                                        <div class="min-w-0">
                                                                            <div class="fw-medium">{{ $doc->file_name }}</div>
                                                                            <div class="text-secondary small">
                                                                                {{ \Illuminate\Support\Carbon::parse($doc->created_at)->format('d/m/Y H:i') }}
                                                                            </div>
                                                                        </div>

                                                                        <button
                                                                            type="submit"
                                                                            class="btn btn-outline-primary btn-sm"
                                                                            {{ !$isEditable ? 'disabled' : '' }}
                                                                        >
                                                                            Usar este
                                                                        </button>
                                                                    </form>
                                                                @endforeach
                                                            </div>
                                                        @else
                                                            <div class="text-secondary small">
                                                                Aún no existe un documento reusable disponible para este requisito.
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </details>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-secondary">
                            Este trámite no tiene requisitos configurados.
                        </div>
                    @endif
                </div>
            </details>
        </div>
    @empty
        <div class="col-12">
            <div class="card card-soft border-0">
                <div class="card-body p-5 text-center">
                    <div class="mb-2">
                        <span class="metric-icon"><i class="ti ti-alert-circle"></i></span>
                    </div>
                    <h3 class="mb-1">No se encontraron trámites para este proyecto</h3>
                    <div class="text-secondary">
                        El proyecto está creado, pero todavía no tiene trámites asociados o configurados.
                    </div>
                </div>
            </div>
        </div>
    @endforelse
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const search = document.getElementById('procedureSearch');
    const cards = Array.from(document.querySelectorAll('.procedure-card'));

    if (search) {
        search.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            cards.forEach(card => {
                const text = card.dataset.name || '';
                card.style.display = text.includes(q) ? '' : 'none';
            });
        });
    }

    const focusRequirementId = @json($focusRequirementId ?? 0);
    const openProcedureId = @json($openProcedureId ?? 0);

    if (openProcedureId) {
        const procedureEl = document.getElementById('procedure-' + openProcedureId);
        if (procedureEl) {
            setTimeout(() => {
                procedureEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 120);
        }
    }

    if (focusRequirementId) {
        const reqEl = document.getElementById('requirement-' + focusRequirementId);
        if (reqEl) {
            setTimeout(() => {
                reqEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 180);
        }
    }
});
</script>
@endpush