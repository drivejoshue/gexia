<?php

declare(strict_types=1);

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Services\Attachments\AttachmentAccessService;
use App\Services\Attachments\AttachmentResponseService;

class ApplicantAttachmentController extends Controller
{
    public function __construct(
        private readonly AttachmentAccessService $access,
        private readonly AttachmentResponseService $response,
    ) {
    }

    private function tenantId(): int
    {
        return (int) (session('tenant_id') ?: session('current_tenant_id') ?: (auth()->user()->tenant_id ?? 0));
    }

    public function view(int $attachment)
    {
        $record = $this->access->findForApplicant(
            tenantId: $this->tenantId(),
            userId: (int) auth()->id(),
            attachmentId: $attachment,
        );

        abort_if(!$record, 404);

        return $this->response->inlineResponse($record);
    }

    public function download(int $attachment)
    {
        $record = $this->access->findForApplicant(
            tenantId: $this->tenantId(),
            userId: (int) auth()->id(),
            attachmentId: $attachment,
        );

        abort_if(!$record, 404);

        return $this->response->downloadResponse($record);
    }
}