@extends('layouts.applicant')

@section('title', 'Ficha completa del trámite')
@section('header_subtitle', 'Resumen integral del expediente')

@push('styles')
    @include('shared.procedures._record_styles')
@endpush

@section('content')
    @include('shared.procedures._record_body', [
        'data' => $data,
        'context' => 'applicant',
        'showActions' => true,
        'printMode' => false,
        'backUrl' => route('applicant.procedures.in_progress', ['focus' => $data['procedure']->id]),
        'printUrl' => \Illuminate\Support\Facades\Route::has('applicant.procedures.record.print')
            ? route('applicant.procedures.record.print', ['procedure' => $data['procedure']->id])
            : null,
        'zipUrl' => \Illuminate\Support\Facades\Route::has('applicant.procedures.record.download')
            ? route('applicant.procedures.record.download', ['procedure' => $data['procedure']->id])
            : null,
        'canViewAttachment' => \Illuminate\Support\Facades\Route::has('applicant.attachments.view'),
        'canDownloadAttachment' => \Illuminate\Support\Facades\Route::has('applicant.attachments.download'),
        'attachmentViewRoute' => 'applicant.attachments.view',
        'attachmentDownloadRoute' => 'applicant.attachments.download',
    ])
@endsection