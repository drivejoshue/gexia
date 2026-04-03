@php
    $timeline = collect($timeline ?? [])->values();

    $historyEventMap = [
        'created'                 => ['Trámite creado', 'soft-badge-gray', 'ti-sparkles'],
        'submitted'               => ['Enviado', 'soft-badge-blue', 'ti-send'],
        'requirement_uploaded'    => ['Documento subido', 'soft-badge-blue', 'ti-upload'],
        'requirement_resubmitted' => ['Documento resubido', 'soft-badge-blue', 'ti-upload'],
        'requirement_reused'      => ['Documento reusable aplicado', 'soft-badge-blue', 'ti-copy-check'],
        'requirement_observed'    => ['Requisito observado', 'soft-badge-amber', 'ti-eye-exclamation'],
        'requirement_rejected'    => ['Requisito rechazado', 'soft-badge-red', 'ti-alert-circle'],
        'returned_to_applicant'   => ['Devuelto al solicitante', 'soft-badge-amber', 'ti-corner-down-left'],
        'validation_approved'     => ['Validación aprobada', 'soft-badge-green', 'ti-circle-check'],
        'stage_changed'           => ['Cambio de fase', 'soft-badge-blue', 'ti-git-branch'],
        'stage_document_uploaded' => ['Documento de etapa cargado', 'soft-badge-blue', 'ti-file-text'],
    ];
@endphp

<style>
    .timeline-list-compact{
        display:flex;
        flex-direction:column;
        gap:.9rem;
    }

    .timeline-compact-item{
        position:relative;
        padding-left:2.4rem;
    }

    .timeline-compact-item::before{
        content:"";
        position:absolute;
        left:.95rem;
        top:2rem;
        bottom:-1rem;
        width:2px;
        background:linear-gradient(180deg, rgba(31,78,121,.16), rgba(31,78,121,.04));
    }

    .timeline-compact-item:last-child::before{
        display:none;
    }

    .timeline-compact-dot{
        position:absolute;
        left:0;
        top:.2rem;
        width:1.9rem;
        height:1.9rem;
        border-radius:999px;
        display:flex;
        align-items:center;
        justify-content:center;
        border:1px solid rgba(31,78,121,.12);
        background:#fff;
        color:var(--inst-primary);
        box-shadow:0 8px 18px rgba(19,44,76,.08);
    }

    .timeline-compact-panel{
        border:1px solid rgba(31,78,121,.09);
        border-radius:15px;
        background:rgba(255,255,255,.92);
        padding:.9rem;
    }

    .timeline-compact-meta{
        font-size:.76rem;
        color:var(--inst-muted);
    }

    .timeline-compact-files{
        display:flex;
        flex-wrap:wrap;
        gap:.45rem;
        margin-top:.7rem;
    }

    .timeline-doc-chip{
        display:inline-flex;
        align-items:center;
        gap:.4rem;
        border:1px solid rgba(31,78,121,.10);
        background:rgba(31,78,121,.04);
        color:var(--inst-primary-dark);
        border-radius:12px;
        padding:.45rem .7rem;
        text-decoration:none;
        font-size:.82rem;
    }

    .timeline-doc-chip:hover{
        background:rgba(31,78,121,.08);
        color:var(--inst-primary-dark);
    }
</style>

@if($timeline->count())
    <div class="timeline-list-compact">
        @foreach($timeline as $item)
            @php
                $rawMeta = $item->meta ?? null;

                if (is_array($rawMeta)) {
                    $meta = $rawMeta;
                } else {
                    try {
                        $meta = !empty($rawMeta) ? json_decode($rawMeta, true, 512, JSON_THROW_ON_ERROR) : [];
                    } catch (\Throwable $e) {
                        $meta = [];
                    }
                }

                $eventKey = $item->event ?? null;

                [$fallbackLabel, $fallbackClass, $fallbackIcon] =
                    $historyEventMap[$eventKey] ?? [
                        $eventKey ? \Illuminate\Support\Str::headline(str_replace('_', ' ', $eventKey)) : 'Movimiento',
                        'soft-badge-gray',
                        'ti-history'
                    ];

                $itemTitle = $item->title ?? $fallbackLabel;
                $itemSubtitle = $item->subtitle ?? null;
                $itemDescription = $item->description ?? $item->notes ?? null;

                $itemDate = $item->date_full
                    ?? (!empty($item->occurred_at)
                        ? \Illuminate\Support\Carbon::parse($item->occurred_at)->format('d/m/Y H:i')
                        : '—');

                $itemActor = $item->actor_name ?? 'Sistema';
                $itemActorRole = $item->actor_role ?? null;

                $itemBadgeClass = match($item->color ?? null) {
                    'green'  => 'soft-badge-green',
                    'red'    => 'soft-badge-red',
                    'orange' => 'soft-badge-amber',
                    'amber'  => 'soft-badge-amber',
                    'blue'   => 'soft-badge-blue',
                    'indigo' => 'soft-badge-blue',
                    'cyan'   => 'soft-badge-blue',
                    'gray'   => 'soft-badge-gray',
                    default  => $fallbackClass,
                };

                $itemIcon = !empty($item->icon)
                    ? 'ti-' . ltrim($item->icon, 'ti-')
                    : $fallbackIcon;

                $itemGroup = $item->tag ?? $fallbackLabel;
                $itemStageLabel = $item->stage_label
                    ?? ($item->to_stage_key ?? null)
                    ?? ($meta['stage_label'] ?? null);

                $itemAttachmentId = $item->attachment_id ?? ($meta['attachment_id'] ?? null);

                $itemFileName = $item->file_name
                    ?? ($item->document_label ?? null)
                    ?? ($meta['file_name'] ?? null)
                    ?? ($meta['document_label'] ?? null)
                    ?? ($meta['requirement_name'] ?? null);

                $itemCanView = !empty($itemAttachmentId) && \Illuminate\Support\Facades\Route::has('applicant.attachments.view');
                $itemCanDownload = !empty($itemAttachmentId);
            @endphp

            <div class="timeline-compact-item">
                <div class="timeline-compact-dot">
                    <i class="ti {{ $itemIcon }}"></i>
                </div>

                <div class="timeline-compact-panel">
                    <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap mb-2">
                        <div class="d-flex flex-wrap gap-2">
                            <span class="soft-badge {{ $itemBadgeClass }}">
                                <i class="ti {{ $itemIcon }}"></i>
                                {{ $itemGroup }}
                            </span>

                            @if($itemStageLabel)
                                <span class="soft-badge soft-badge-gray">
                                    <i class="ti ti-git-branch"></i>
                                    {{ $itemStageLabel }}
                                </span>
                            @endif
                        </div>

                        <div class="timeline-compact-meta">{{ $itemDate }}</div>
                    </div>

                    <div class="fw-semibold mb-1">{{ $itemTitle }}</div>

                    @if($itemSubtitle)
                        <div class="text-secondary small mb-1">{{ $itemSubtitle }}</div>
                    @endif

                    @if($itemDescription)
                        <div class="text-secondary small mb-2">{{ $itemDescription }}</div>
                    @endif

                    <div class="timeline-compact-meta">
                        {{ $itemActor }}@if($itemActorRole) · {{ $itemActorRole }}@endif
                    </div>

                    @if($itemFileName || $itemCanView || $itemCanDownload)
                        <div class="timeline-compact-files">
                            @if($itemFileName)
                                <span class="timeline-doc-chip">
                                    <i class="ti ti-paperclip"></i>
                                    {{ $itemFileName }}
                                </span>
                            @endif

                            @if($itemCanView)
                                <a href="{{ route('applicant.attachments.view', ['attachment' => $itemAttachmentId]) }}"
                                   class="timeline-doc-chip"
                                   data-viewer-url="{{ route('applicant.attachments.view', ['attachment' => $itemAttachmentId]) }}"
                                   data-viewer-title="{{ $itemFileName ?: 'Documento' }}">
                                    <i class="ti ti-eye"></i>
                                    Ver
                                </a>
                            @endif

                            @if($itemCanDownload)
                                <a href="{{ route('applicant.attachments.download', ['attachment' => $itemAttachmentId]) }}"
                                   class="timeline-doc-chip">
                                    <i class="ti ti-download"></i>
                                    Descargar
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="portal-viewer-empty">
        Aún no hay movimientos registrados para este expediente.
    </div>
@endif