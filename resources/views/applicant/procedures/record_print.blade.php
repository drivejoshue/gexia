<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Ficha completa del trámite</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="{{ asset('css/tabler.min.css') }}" rel="stylesheet"/>
    @include('shared.procedures._record_styles')
    <style>
        body{
            background:#fff;
            padding:18px;
        }

        .print-toolbar{
            display:flex;
            justify-content:flex-end;
            margin-bottom:1rem;
        }

        @media print{
            .print-toolbar{
                display:none !important;
            }

            body{
                padding:0;
            }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <button type="button" class="btn btn-primary" onclick="window.print()">
            <i class="ti ti-printer me-1"></i>
            Imprimir ahora
        </button>
    </div>

    @include('shared.procedures._record_body', [
        'data' => $data,
        'context' => 'applicant',
        'showActions' => false,
        'printMode' => true,
        'backUrl' => null,
        'printUrl' => null,
        'zipUrl' => null,
        'canViewAttachment' => false,
        'canDownloadAttachment' => false,
        'attachmentViewRoute' => null,
        'attachmentDownloadRoute' => null,
    ])
</body>
</html>