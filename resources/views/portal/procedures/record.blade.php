@extends('layouts.portal')

@section('title', 'Ficha completa del trámite')
@section('header_subtitle', 'Resumen integral del expediente concluido')

@push('styles')
    @include('shared.procedures._record_styles')
@endpush

@section('content')
    @include('shared.procedures._record_body', [
        'data' => $data,
        'context' => 'portal',
        'showActions' => true,
        'printMode' => false,
        'backUrl' => route('portal.registry-closure.index'),
        'printUrl' => \Illuminate\Support\Facades\Route::has('portal.procedures.record.print')
            ? route('portal.procedures.record.print', ['procedure' => $data['procedure']->id])
            : null,
        'zipUrl' => \Illuminate\Support\Facades\Route::has('portal.procedures.record.download')
            ? route('portal.procedures.record.download', ['procedure' => $data['procedure']->id])
            : null,
        'canViewAttachment' => \Illuminate\Support\Facades\Route::has('portal.attachments.view'),
        'canDownloadAttachment' => \Illuminate\Support\Facades\Route::has('portal.attachments.download'),
        'attachmentViewRoute' => 'portal.attachments.view',
        'attachmentDownloadRoute' => 'portal.attachments.download',
    ])
@endsection