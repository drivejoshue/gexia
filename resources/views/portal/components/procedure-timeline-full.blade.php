@php
    $items = $timeline['items'] ?? [];

    $colorMap = [
        'blue' => ['badge' => 'bg-blue-lt text-blue', 'border' => 'border-blue'],
        'green' => ['badge' => 'bg-green-lt text-green', 'border' => 'border-green'],
        'red' => ['badge' => 'bg-red-lt text-red', 'border' => 'border-red'],
        'amber' => ['badge' => 'bg-yellow-lt text-yellow', 'border' => 'border-yellow'],
        'cyan' => ['badge' => 'bg-cyan-lt text-cyan', 'border' => 'border-cyan'],
        'indigo' => ['badge' => 'bg-indigo-lt text-indigo', 'border' => 'border-indigo'],
        'gray' => ['badge' => 'bg-secondary-lt text-secondary', 'border' => 'border-secondary'],
    ];
@endphp

<div class="card">
    <div class="card-header">
        <h3 class="card-title mb-0">Historial completo</h3>
    </div>

    <div class="card-body">
        @if(count($items))
            <div class="d-flex flex-column gap-3">
                @foreach($items as $item)
                    @php
                        $ui = $colorMap[$item['color'] ?? 'gray'] ?? $colorMap['gray'];
                    @endphp

                    <div class="border-start border-3 {{ $ui['border'] }} ps-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <span class="badge {{ $ui['badge'] }}">{{ $item['tag'] ?? 'MOV' }}</span>
                                @if(!empty($item['folio']))
                                    <span class="badge bg-secondary-lt text-secondary">{{ $item['folio'] }}</span>
                                @endif
                            </div>
                            <div class="small text-secondary">{{ $item['date_full'] ?? '—' }}</div>
                        </div>

                        <div class="fw-semibold">{{ $item['title'] ?? 'Movimiento' }}</div>

                        @if(!empty($item['subtitle']))
                            <div class="text-secondary small mt-1">{{ $item['subtitle'] }}</div>
                        @endif

                        @if(!empty($item['description']))
                            <div class="text-secondary small mt-1">{{ $item['description'] }}</div>
                        @endif

                        <div class="small text-secondary mt-1">
                            @if(!empty($item['stage_label']))
                                {{ $item['stage_label'] }}
                            @endif

                            @if(!empty($item['actor_name']))
                                · {{ $item['actor_name'] }}
                            @endif

                            @if(!empty($item['actor_role']))
                                · {{ $item['actor_role'] }}
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-secondary">Sin historial registrado.</div>
        @endif
    </div>
</div>