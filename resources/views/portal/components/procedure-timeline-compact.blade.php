@php
    $items = $timeline['items'] ?? [];
    $scope = $timeline['scope'] ?? 'procedure';

    $colorMap = [
        'blue' => ['badge' => 'bg-blue-lt text-blue', 'dot' => 'bg-blue'],
        'green' => ['badge' => 'bg-green-lt text-green', 'dot' => 'bg-green'],
        'red' => ['badge' => 'bg-red-lt text-red', 'dot' => 'bg-red'],
        'amber' => ['badge' => 'bg-yellow-lt text-yellow', 'dot' => 'bg-yellow'],
        'cyan' => ['badge' => 'bg-cyan-lt text-cyan', 'dot' => 'bg-cyan'],
        'indigo' => ['badge' => 'bg-indigo-lt text-indigo', 'dot' => 'bg-indigo'],
        'gray' => ['badge' => 'bg-secondary-lt text-secondary', 'dot' => 'bg-secondary'],
    ];
@endphp

<div class="card">
    <div class="card-header">
        <h3 class="card-title mb-0">
            {{ $scope === 'project' ? 'Timeline del proyecto' : 'Timeline del trámite' }}
        </h3>
    </div>

    <div class="card-body p-0">
        @if(count($items))
            <div class="timeline-compact">
                @foreach($items as $item)
                    @php
                        $ui = $colorMap[$item['color'] ?? 'gray'] ?? $colorMap['gray'];
                    @endphp

                    <div class="timeline-compact__item px-3 py-3 border-bottom">
                        <div class="d-flex align-items-start gap-3">
                            <div class="timeline-compact__rail mt-1">
                                <span class="timeline-compact__dot {{ $ui['dot'] }}"></span>
                            </div>

                            <div class="flex-fill min-w-0">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="badge {{ $ui['badge'] }}">{{ $item['tag'] ?? 'MOV' }}</span>
                                    <span class="text-secondary small">{{ $item['date_short'] ?? '—' }}</span>

                                    @if(!empty($item['folio']) && ($scope === 'project'))
                                        <span class="badge bg-secondary-lt text-secondary">{{ $item['folio'] }}</span>
                                    @endif

                                    @if(!empty($item['is_current_marker']))
                                        <span class="badge bg-blue-lt text-blue">Actual</span>
                                    @endif
                                </div>

                                <div class="fw-semibold text-truncate">
                                    {{ $item['title'] ?? 'Movimiento' }}
                                </div>

                                @if(!empty($item['subtitle']))
                                    <div class="small text-secondary text-truncate">
                                        {{ $item['subtitle'] }}
                                    </div>
                                @endif

                                @if(!empty($item['stage_label']))
                                    <div class="small text-secondary mt-1">
                                        {{ $item['stage_label'] }}
                                    </div>
                                @endif

                                @if(!empty($item['actor_name']))
                                    <div class="small text-secondary mt-1">
                                        {{ $item['actor_name'] }}
                                        @if(!empty($item['actor_role']))
                                            · {{ $item['actor_role'] }}
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="p-3 text-secondary">
                Sin movimientos registrados.
            </div>
        @endif
    </div>
</div>

@push('styles')
<style>
.timeline-compact__item:last-child{border-bottom:0!important}
.timeline-compact__rail{
    width:18px;
    display:flex;
    justify-content:center;
    position:relative;
}
.timeline-compact__rail::before{
    content:"";
    position:absolute;
    top:0;
    bottom:-24px;
    width:2px;
    background:rgba(120,120,120,.20);
}
.timeline-compact__item:last-child .timeline-compact__rail::before{display:none}
.timeline-compact__dot{
    width:10px;
    height:10px;
    border-radius:999px;
    display:inline-block;
    box-shadow:0 0 0 3px rgba(255,255,255,.9);
    position:relative;
    z-index:1;
}
.min-w-0{min-width:0}
</style>
@endpush