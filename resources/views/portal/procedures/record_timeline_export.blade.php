<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Timeline del trámite</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        :root{
            --text:#0f172a;
            --muted:#64748b;
            --line:#e2e8f0;
            --soft:#f8fafc;
            --brand:#1d4ed8;
            --ok:#166534;
            --warn:#92400e;
            --danger:#991b1b;
        }

        *{
            box-sizing:border-box;
        }

        body{
            margin:0;
            padding:24px;
            font-family:Arial, Helvetica, sans-serif;
            color:var(--text);
            background:#ffffff;
        }

        .sheet{
            max-width:1100px;
            margin:0 auto;
        }

        .hero{
            border:1px solid var(--line);
            border-radius:18px;
            padding:20px 22px;
            background:linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
            margin-bottom:18px;
        }

        .eyebrow{
            font-size:12px;
            text-transform:uppercase;
            letter-spacing:.08em;
            color:var(--muted);
            margin-bottom:8px;
        }

        .title{
            margin:0;
            font-size:28px;
            line-height:1.15;
        }

        .sub{
            margin-top:8px;
            color:var(--muted);
            font-size:14px;
        }

        .meta-grid{
            display:grid;
            grid-template-columns:repeat(4, minmax(0,1fr));
            gap:12px;
            margin-top:18px;
        }

        .meta-card{
            border:1px solid var(--line);
            border-radius:14px;
            background:var(--soft);
            padding:12px 14px;
        }

        .meta-label{
            font-size:11px;
            text-transform:uppercase;
            letter-spacing:.05em;
            color:var(--muted);
            margin-bottom:4px;
        }

        .meta-value{
            font-size:14px;
            font-weight:700;
            line-height:1.25;
        }

        .block{
            border:1px solid var(--line);
            border-radius:18px;
            overflow:hidden;
        }

        .block-head{
            padding:16px 18px 14px;
            border-bottom:1px solid var(--line);
            background:#fcfdff;
        }

        .block-title{
            margin:0;
            font-size:18px;
        }

        .block-sub{
            margin-top:6px;
            color:var(--muted);
            font-size:13px;
        }

        .timeline{
            padding:10px 18px 18px;
        }

        .timeline-item{
            border-bottom:1px dashed var(--line);
            padding:16px 0;
        }

        .timeline-item:last-child{
            border-bottom:0;
        }

        .timeline-top{
            display:flex;
            justify-content:space-between;
            gap:16px;
            align-items:flex-start;
            flex-wrap:wrap;
        }

        .timeline-title{
            font-size:16px;
            font-weight:700;
            line-height:1.25;
        }

        .timeline-meta{
            margin-top:4px;
            font-size:13px;
            color:var(--muted);
        }

        .timeline-notes{
            margin-top:10px;
            font-size:14px;
            line-height:1.55;
            white-space:pre-line;
        }

        .badge{
            display:inline-block;
            padding:5px 10px;
            border-radius:999px;
            font-size:12px;
            font-weight:700;
            border:1px solid var(--line);
            background:#fff;
            color:var(--text);
        }

        .badge.ok{
            color:var(--ok);
            border-color:#bbf7d0;
            background:#f0fdf4;
        }

        .badge.warn{
            color:var(--warn);
            border-color:#fde68a;
            background:#fffbeb;
        }

        .badge.danger{
            color:var(--danger);
            border-color:#fecaca;
            background:#fef2f2;
        }

        .empty{
            padding:18px;
            color:var(--muted);
            font-size:14px;
        }

        @media (max-width: 900px){
            .meta-grid{
                grid-template-columns:repeat(2, minmax(0,1fr));
            }
        }

        @media (max-width: 560px){
            body{
                padding:14px;
            }

            .meta-grid{
                grid-template-columns:1fr;
            }
        }
    </style>
</head>
<body>
@php
    $procedure = $data['procedure'];
    $timeline = $data['timeline'] ?? collect();
    $closure = $data['closure'] ?? [];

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

    $closureResult = $closure['result'] ?? null;
    $closureBadgeClass = match ($closureResult) {
        'positive' => 'ok',
        'negative' => 'danger',
        default => 'warn',
    };

    $closureBadgeText = match ($closureResult) {
        'positive' => 'Cierre positivo',
        'negative' => 'Cierre negativo',
        default => 'Cierre pendiente',
    };
@endphp

<div class="sheet">
    <div class="hero">
        <div class="eyebrow">Expediente exportado</div>
        <h1 class="title">Timeline completo del trámite</h1>
        <div class="sub">
            {{ $procedure->folio ?? '—' }} · {{ $procedure->title ?? '—' }}
        </div>

        <div class="meta-grid">
            <div class="meta-card">
                <div class="meta-label">Proyecto</div>
                <div class="meta-value">{{ $procedure->project_name ?? '—' }}</div>
            </div>

            <div class="meta-card">
                <div class="meta-label">Trámite</div>
                <div class="meta-value">{{ $procedure->procedure_type_name ?? '—' }}</div>
            </div>

            <div class="meta-card">
                <div class="meta-label">Estado</div>
                <div class="meta-value">{{ $procedure->status ?? '—' }}</div>
            </div>

            <div class="meta-card">
                <div class="meta-label">Resultado</div>
                <div class="meta-value">
                    <span class="badge {{ $closureBadgeClass }}">{{ $closureBadgeText }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="block">
        <div class="block-head">
            <h2 class="block-title">Línea de tiempo del expediente</h2>
            <div class="block-sub">
                Registro cronológico de eventos, cambios, comentarios y acciones del procedimiento.
            </div>
        </div>

        <div class="timeline">
            @forelse($timeline as $item)
                <div class="timeline-item">
                    <div class="timeline-top">
                        <div>
                            <div class="timeline-title">{{ $item->title ?? $item->event ?? 'Evento' }}</div>
                            <div class="timeline-meta">
                                {{ $item->event ?? 'evento' }}
                                · {{ $fmt($item->occurred_at ?? null) }}
                                · {{ $item->actor_name ?? 'Sistema' }}
                            </div>
                        </div>
                    </div>

                    @if(!empty($item->notes))
                        <div class="timeline-notes">{{ $item->notes }}</div>
                    @endif
                </div>
            @empty
                <div class="empty">No hay eventos registrados en la línea de tiempo.</div>
            @endforelse
        </div>
    </div>
</div>
</body>
</html>