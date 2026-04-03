@php
    $procedure = $data['procedure'];
    $stageStates = $data['stageStates'] ?? collect();
    $stageComments = $data['stageComments'] ?? collect();
    $stageAttachments = $data['stageAttachments'] ?? collect();
    $requirementAttachments = $data['requirementAttachments'] ?? collect();
    $timeline = $data['timeline'] ?? collect();
    $closure = $data['closure'] ?? [];

    $closureResult = $closure['result'] ?? null;

    $closureBadgeClass = match ($closureResult) {
        'positive' => 'is-green',
        'negative' => 'is-red',
        default => 'is-amber',
    };

    $closureBadgeText = match ($closureResult) {
        'positive' => 'Cierre positivo',
        'negative' => 'Cierre negativo',
        default => 'Cierre pendiente',
    };

    $stageLabelMap = [
        'request_submission' => 'Solicitud del proyecto',
        'requirements_upload' => 'Carga de requisitos',
        'manager_validation' => 'Validación del gestor',
        'biologist_review' => 'Dictamen / certificación técnica',
        'filing_and_payment' => 'Presentación, orden de pago y acuse',
        'publications' => 'Publicaciones y acuse de entrega',
        'resolution_upload' => 'Resolutivo',
        'guarantee_policy' => 'Póliza de fianza',
        'works_evidence' => 'Evidencias de obra',
        'conditional_compliance' => 'Cumplimiento de condicionantes',
        'registry_closure' => 'Cierre de registro',
    ];

    $completedStages = $stageStates->filter(fn ($stage) => ($stage->status ?? null) === 'completed')->count();
    $stageFileCount = $stageAttachments->flatten(1)->count();
    $requirementFileCount = $requirementAttachments->count();
    $timelineCount = $timeline->count();

    $fmt = function ($value) {
        if (empty($value)) {
            return '—';
        }

        try {
            return \Carbon\Carbon::parse($value)->format('d/m/Y H:i');
        } catch (\Throwable $e) {
            return (string) $value;
        }
    };

    $context = $context ?? 'portal';
    $showActions = $showActions ?? true;
    $printMode = $printMode ?? false;

    $backUrl = $backUrl ?? null;
    $printUrl = $printUrl ?? null;
    $zipUrl = $zipUrl ?? null;

    $canViewAttachment = $canViewAttachment ?? false;
    $canDownloadAttachment = $canDownloadAttachment ?? false;

    $attachmentViewRoute = $attachmentViewRoute ?? null;
    $attachmentDownloadRoute = $attachmentDownloadRoute ?? null;
@endphp

<div class="record-shell">
    @if(session('ok') && !$printMode)
        <div class="alert alert-success mb-0">{{ session('ok') }}</div>
    @endif

    <div class="card record-hero">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                <div>
                    <div class="record-eyebrow">Expediente integral</div>
                    <h2 class="record-title">Ficha completa del trámite</h2>
                    <div class="record-subtitle">
                        Consulta en una sola vista la información general del expediente, sus etapas, comentarios, archivos vinculados y la línea de tiempo completa del proceso.
                    </div>

                    <div class="record-badges">
                        <span class="record-badge is-blue">
                            <i class="ti ti-hash"></i>
                            {{ $procedure->folio ?? '—' }}
                        </span>

                        <span class="record-badge">
                            <i class="ti ti-flag-3"></i>
                            {{ $stageLabelMap[$procedure->current_stage_key ?? ''] ?? ($procedure->current_stage_key ?? 'Etapa no definida') }}
                        </span>

                        <span class="record-badge {{ $closureBadgeClass }}">
                            <i class="ti ti-rosette-discount-check"></i>
                            {{ $closureBadgeText }}
                        </span>

                        @if(!empty($closure['annual_ready']))
                            <span class="record-badge is-green">
                                <i class="ti ti-calendar-check"></i>
                                Listo para anualidad
                            </span>
                        @endif
                    </div>
                </div>

                @if($showActions && !$printMode)
                    <div class="record-actions">
                        @if($backUrl)
                            <a href="{{ $backUrl }}" class="btn btn-outline-secondary">
                                <i class="ti ti-arrow-left me-1"></i>
                                Volver
                            </a>
                        @endif

                        @if($printUrl)
                            <a href="{{ $printUrl }}"
                               target="_blank"
                               class="btn btn-outline-primary">
                                <i class="ti ti-printer me-1"></i>
                                Imprimir ficha
                            </a>
                        @endif

                       @if($zipUrl)
    <a href="{{ $zipUrl }}"
       class="btn btn-primary">
        <i class="ti ti-file-zip me-1"></i>
        Descargar expediente ZIP
    </a>
@endif
                    </div>
                @endif
            </div>

            <div class="record-kpi-grid">
                <div class="record-kpi">
                    <div class="record-kpi-top">
                        <div class="record-kpi-label">Estado general</div>
                        <span class="record-kpi-icon"><i class="ti ti-clipboard-check"></i></span>
                    </div>
                    <div class="record-kpi-value">{{ $procedure->status ?? '—' }}</div>
                    <div class="record-kpi-sub">Situación actual del trámite</div>
                </div>

                <div class="record-kpi">
                    <div class="record-kpi-top">
                        <div class="record-kpi-label">Etapas registradas</div>
                        <span class="record-kpi-icon"><i class="ti ti-route-2"></i></span>
                    </div>
                    <div class="record-kpi-value">{{ $completedStages }}/{{ $stageStates->count() }}</div>
                    <div class="record-kpi-sub">Etapas completadas del flujo</div>
                </div>

                <div class="record-kpi">
                    <div class="record-kpi-top">
                        <div class="record-kpi-label">Archivos de etapa</div>
                        <span class="record-kpi-icon"><i class="ti ti-files"></i></span>
                    </div>
                    <div class="record-kpi-value">{{ $stageFileCount }}</div>
                    <div class="record-kpi-sub">Documentos y evidencias cargadas</div>
                </div>

                <div class="record-kpi">
                    <div class="record-kpi-top">
                        <div class="record-kpi-label">Adjuntos de requisitos</div>
                        <span class="record-kpi-icon"><i class="ti ti-paperclip"></i></span>
                    </div>
                    <div class="record-kpi-value">{{ $requirementFileCount }}</div>
                    <div class="record-kpi-sub">Archivos ligados a requisitos</div>
                </div>

                <div class="record-kpi">
                    <div class="record-kpi-top">
                        <div class="record-kpi-label">Eventos timeline</div>
                        <span class="record-kpi-icon"><i class="ti ti-history"></i></span>
                    </div>
                    <div class="record-kpi-value">{{ $timelineCount }}</div>
                    <div class="record-kpi-sub">Registro histórico del expediente</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card record-card">
        <div class="card-header">
            <h3 class="record-section-title">
                <i class="ti ti-id-badge-2"></i>
                Resumen ejecutivo del trámite
            </h3>
            <div class="record-section-sub">
                Datos base del expediente, proyecto asociado y resultado de cierre.
            </div>
        </div>

        <div class="card-body">
            <div class="record-info-grid">
                <div class="record-info">
                    <div class="record-info-label">Proyecto</div>
                    <div class="record-info-value">{{ $procedure->project_name ?? '—' }}</div>
                </div>

                <div class="record-info">
                    <div class="record-info-label">Clave del proyecto</div>
                    <div class="record-info-value">{{ $procedure->project_code ?? '—' }}</div>
                </div>

                <div class="record-info">
                    <div class="record-info-label">Tipo de trámite</div>
                    <div class="record-info-value">{{ $procedure->procedure_type_name ?? '—' }}</div>
                </div>

                <div class="record-info">
                    <div class="record-info-label">Solicitante</div>
                    <div class="record-info-value">{{ $procedure->applicant_name ?? '—' }}</div>
                </div>

                <div class="record-info">
                    <div class="record-info-label">Título del expediente</div>
                    <div class="record-info-value">{{ $procedure->title ?? '—' }}</div>
                </div>

                <div class="record-info">
                    <div class="record-info-label">Etapa actual</div>
                    <div class="record-info-value">
                        {{ $stageLabelMap[$procedure->current_stage_key ?? ''] ?? ($procedure->current_stage_key ?? '—') }}
                    </div>
                </div>

                <div class="record-info">
                    <div class="record-info-label">Cerrado por</div>
                    <div class="record-info-value">{{ $closure['closed_by_name'] ?? '—' }}</div>
                </div>

                <div class="record-info">
                    <div class="record-info-label">Fecha de cierre</div>
                    <div class="record-info-value">{{ $fmt($closure['closed_at'] ?? null) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card record-card">
        <div class="card-header">
            <h3 class="record-section-title">
                <i class="ti ti-route-2"></i>
                Etapas del procedimiento
            </h3>
            <div class="record-section-sub">
                Vista completa por etapa con fechas, comentarios y archivos asociados.
            </div>
        </div>

        <div class="card-body">
            <div class="record-stage-list">
                @forelse($stageStates as $stage)
                    @php
                        $commentsForStage = $stageComments->get($stage->id) ?? collect();
                        $attachmentsForStage = $stageAttachments->get($stage->id) ?? collect();

                        $stageStatus = (string) ($stage->status ?? '—');
                        $stageBadgeClass = match ($stageStatus) {
                            'completed' => 'is-green',
                            'rejected' => 'is-red',
                            'active' => 'is-blue',
                            default => 'is-amber',
                        };
                    @endphp

                    <div class="record-stage">
                        <div class="record-stage-head">
                            <div>
                                <h4 class="record-stage-title">
                                    {{ $stage->stage_name ?? ($stageLabelMap[$stage->stage_key ?? ''] ?? $stage->stage_key) }}
                                </h4>
                                <div class="record-stage-sub">
                                    {{ $stage->stage_key ?? '—' }} · ciclo {{ $stage->current_cycle ?? 1 }}
                                </div>
                            </div>

                            <div class="record-stage-badges">
                                <span class="record-badge {{ $stageBadgeClass }}">
                                    <i class="ti ti-circle-check"></i>
                                    {{ ucfirst($stageStatus) }}
                                </span>

                                <span class="record-badge">
                                    <i class="ti ti-file-description"></i>
                                    {{ $attachmentsForStage->count() }} archivo(s)
                                </span>

                                <span class="record-badge">
                                    <i class="ti ti-message-2"></i>
                                    {{ $commentsForStage->count() }} comentario(s)
                                </span>
                            </div>
                        </div>

                        <div class="record-stage-body">
                            <div class="record-mini-grid">
                                <div class="record-mini">
                                    <div class="record-mini-label">Inicio</div>
                                    <div class="record-mini-value">{{ $fmt($stage->started_at ?? null) }}</div>
                                </div>

                                <div class="record-mini">
                                    <div class="record-mini-label">Vencimiento</div>
                                    <div class="record-mini-value">{{ $fmt($stage->due_at ?? null) }}</div>
                                </div>

                                <div class="record-mini">
                                    <div class="record-mini-label">Completado</div>
                                    <div class="record-mini-value">{{ $fmt($stage->completed_at ?? null) }}</div>
                                </div>

                                <div class="record-mini">
                                    <div class="record-mini-label">Rechazado</div>
                                    <div class="record-mini-value">{{ $fmt($stage->rejected_at ?? null) }}</div>
                                </div>
                            </div>

                            @if(!empty($stage->rejected_reason))
                                <div class="record-subblock">
                                    <div class="record-subblock-title">Motivo de rechazo</div>
                                    <div class="record-empty" style="background:#fff;border-style:solid;">
                                        {{ $stage->rejected_reason }}
                                    </div>
                                </div>
                            @endif

                            <div class="record-subblock">
                                <div class="record-subblock-title">Comentarios de etapa</div>

                                @if($commentsForStage->count())
                                    <div class="record-list">
                                        @foreach($commentsForStage as $comment)
                                            <div class="record-row">
                                                <div class="record-row-main">
                                                    <div class="record-row-title">{{ $comment->comment_type ?? 'nota' }}</div>
                                                    <div class="record-row-meta">{{ $comment->body ?? '—' }}</div>
                                                </div>
                                                <div class="record-row-meta">{{ $fmt($comment->created_at ?? null) }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="record-empty">No hay comentarios registrados para esta etapa.</div>
                                @endif
                            </div>

                            <div class="record-subblock">
                                <div class="record-subblock-title">Archivos de etapa</div>

                                @if($attachmentsForStage->count())
                                    <div class="record-list">
                                        @foreach($attachmentsForStage as $file)
                                            <div class="record-row">
                                                <div class="record-row-main">
                                                    <div class="record-row-title">{{ $file->file_name ?? 'Archivo' }}</div>
                                                    <div class="record-row-meta">
                                                        {{ $file->document_key ?? '—' }}
                                                        @if(!empty($file->mime_type))
                                                            · {{ $file->mime_type }}
                                                        @endif
                                                        @if(!empty($file->created_at))
                                                            · {{ $fmt($file->created_at) }}
                                                        @endif
                                                    </div>
                                                </div>

                                                @if($canViewAttachment || $canDownloadAttachment)
                                                    <div class="record-row-actions">
                                                        @if($canViewAttachment && $attachmentViewRoute)
                                                            <a href="{{ route($attachmentViewRoute, ['attachment' => $file->id]) }}"
                                                               target="_blank"
                                                               class="btn btn-sm btn-outline-primary">
                                                                <i class="ti ti-eye me-1"></i>
                                                                Ver
                                                            </a>
                                                        @endif

                                                        @if($canDownloadAttachment && $attachmentDownloadRoute)
                                                            <a href="{{ route($attachmentDownloadRoute, ['attachment' => $file->id]) }}"
                                                               class="btn btn-sm btn-primary">
                                                                <i class="ti ti-download me-1"></i>
                                                                Descargar
                                                            </a>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="record-empty">No hay archivos registrados en esta etapa.</div>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="record-empty">No hay etapas registradas para este trámite.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="card record-card">
        <div class="card-header">
            <h3 class="record-section-title">
                <i class="ti ti-paperclip"></i>
                Adjuntos de requisitos
            </h3>
            <div class="record-section-sub">
                Archivos vinculados a requisitos del procedimiento desde el inicio del expediente.
            </div>
        </div>

        <div class="card-body">
            @if($requirementAttachments->count())
                <div class="record-list">
                    @foreach($requirementAttachments as $file)
                        <div class="record-row">
                            <div class="record-row-main">
                                <div class="record-row-title">{{ $file->file_name ?? 'Archivo' }}</div>
                                <div class="record-row-meta">
                                    {{ $file->document_key ?? '—' }}
                                    @if(!empty($file->mime_type))
                                        · {{ $file->mime_type }}
                                    @endif
                                    @if(!empty($file->created_at))
                                        · {{ $fmt($file->created_at) }}
                                    @endif
                                </div>
                            </div>

                            @if($canViewAttachment || $canDownloadAttachment)
                                <div class="record-row-actions">
                                    @if($canViewAttachment && $attachmentViewRoute)
                                        <a href="{{ route($attachmentViewRoute, ['attachment' => $file->id]) }}"
                                           target="_blank"
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="ti ti-eye me-1"></i>
                                            Ver
                                        </a>
                                    @endif

                                    @if($canDownloadAttachment && $attachmentDownloadRoute)
                                        <a href="{{ route($attachmentDownloadRoute, ['attachment' => $file->id]) }}"
                                           class="btn btn-sm btn-primary">
                                            <i class="ti ti-download me-1"></i>
                                            Descargar
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="record-empty">No hay adjuntos de requisitos registrados.</div>
            @endif
        </div>
    </div>

    <div class="card record-card">
        <div class="card-header">
            <h3 class="record-section-title">
                <i class="ti ti-history"></i>
                Timeline completo del expediente
            </h3>
            <div class="record-section-sub">
                Historial cronológico de eventos, movimientos y notas registradas durante la operación del trámite.
            </div>
        </div>

        <div class="card-body">
            @if($timeline->count())
                <div class="record-timeline">
                    @foreach($timeline as $item)
                        <div class="record-timeline-item">
                            <div class="record-timeline-head">
                                <div>
                                    <div class="record-timeline-title">{{ $item->title ?? $item->event ?? 'Evento' }}</div>
                                    <div class="record-timeline-meta">
                                        {{ $item->event ?? 'evento' }}
                                        · {{ $fmt($item->occurred_at ?? null) }}
                                        · {{ $item->actor_name ?? 'Sistema' }}
                                    </div>
                                </div>
                            </div>

                            @if(!empty($item->notes))
                                <div class="record-timeline-notes">{{ $item->notes }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="record-empty">No hay eventos registrados en la línea de tiempo.</div>
            @endif
        </div>
    </div>
</div>