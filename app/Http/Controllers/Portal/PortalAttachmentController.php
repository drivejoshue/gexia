<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Attachments\AttachmentAccessService;
use App\Services\Attachments\AttachmentResponseService;

class PortalAttachmentController extends Controller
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
        $record = $this->access->findForPortalUser(
            tenantId: $this->tenantId(),
            attachmentId: $attachment,
        );

        abort_if(!$record, 404);

        return $this->response->inlineResponse($record);
    }

    public function download(int $attachment)
    {
        $record = $this->access->findForPortalUser(
            tenantId: $this->tenantId(),
            attachmentId: $attachment,
        );

        abort_if(!$record, 404);

        return $this->response->downloadResponse($record);
    }
}