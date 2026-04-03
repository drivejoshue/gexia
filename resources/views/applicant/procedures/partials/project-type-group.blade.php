@php
    $items = collect($items ?? []);
    $compact = (bool) ($compact ?? false);
    $isOperation = (bool) ($isOperation ?? false);
    $cardColClass = $compact ? 'col-md-6 col-xl-4' : 'col-12';
@endphp

<div class="h-100">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <div>
            <div class="page-kicker mb-1">Catálogo de proyectos</div>
            <h2 class="section-title" style="font-size:1.15rem;">
                {{ $title }}
            </h2>
        </div>

        <span class="soft-badge soft-badge-gray">
            <i class="ti ti-list-details"></i>
            {{ $items->count() }} opciones
        </span>
    </div>

    <div class="row row-cards">
        @foreach($items as $item)
            @php
                $procedures = collect($item->procedures ?? []);
                $previewProcedures = $procedures->take(4);
                $restCount = max($procedures->count() - $previewProcedures->count(), 0);
            @endphp

            <div class="{{ $cardColClass }}">
                <div class="card card-soft h-100 border-0">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                    @if($isOperation)
                                        <span class="soft-badge soft-badge-amber">
                                            <i class="ti ti-link"></i>
                                            Ligado a proyecto
                                        </span>
                                    @else
                                        <span class="soft-badge {{ $item->has_predefined_procedures ? 'soft-badge-green' : 'soft-badge-amber' }}">
                                            <i class="ti {{ $item->has_predefined_procedures ? 'ti-bolt' : 'ti-adjustments' }}"></i>
                                            {{ $item->has_predefined_procedures ? 'Predefinido' : 'Selección manual' }}
                                        </span>
                                    @endif
                                </div>

                                <h3 class="mb-1" style="font-size:1.05rem;">
                                    {{ $item->name }}
                                </h3>

                                <div class="text-secondary small">
                                    {{ $item->code }}
                                </div>
                            </div>

                            <div class="metric-icon flex-shrink-0" style="width:2.8rem;height:2.8rem;">
                                <i class="ti {{ $isOperation ? 'ti-refresh' : 'ti-folder' }}"></i>
                            </div>
                        </div>

                        <div class="text-secondary mb-3" style="min-height:52px;">
                            {{ $item->description ?: 'Este tipo te ayuda a organizar el expediente desde el inicio y preparar sus trámites asociados.' }}
                        </div>

                        <div class="toolbar-card border p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="text-secondary small">
                                    {{ $isOperation ? 'Trámites que se ligarán al proyecto base' : 'Trámites incluidos' }}
                                </div>

                                <span class="soft-badge soft-badge-blue">
                                    <i class="ti ti-file-description"></i>
                                    {{ $procedures->count() }}
                                </span>
                            </div>

                            @if($procedures->count() > 0)
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach($previewProcedures as $p)
                                        <span class="badge bg-azure-lt text-azure">
                                            {{ $p->name }}
                                        </span>
                                    @endforeach

                                    @if($restCount > 0)
                                        <span class="badge bg-secondary-lt text-secondary">
                                            +{{ $restCount }} más
                                        </span>
                                    @endif
                                </div>
                            @else
                                <div class="text-secondary small">
                                    Este tipo aún no tiene trámites amarrados.
                                </div>
                            @endif
                        </div>

                        <div class="mt-auto d-grid gap-2">
                            @if($isOperation)
                                <a href="{{ route('applicant.projects.link-operation.create', ['project_type_id' => $item->id]) }}"
                                   class="btn btn-outline-primary">
                                    <i class="ti ti-link me-1"></i>
                                    Vincular a proyecto existente
                                </a>

                                <div class="text-secondary small">
                                    Úsalo cuando el trámite anual o de operación deba quedar dentro de un expediente ya existente.
                                </div>
                            @else
                                <a href="{{ route('applicant.projects.create', ['project_type_id' => $item->id]) }}"
                                   class="btn btn-primary">
                                    <i class="ti ti-arrow-right me-1"></i>
                                    Iniciar este proyecto
                                </a>

                                <div class="text-secondary small">
                                    Recomendado cuando vas a abrir un expediente nuevo.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>