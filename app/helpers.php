<?php

use App\Support\Tenancy\TenantContext;

if (! function_exists('tenant_context')) {
    function tenant_context(): TenantContext
    {
        return app(TenantContext::class);
    }
}

if (! function_exists('tenant')) {
    function tenant()
    {
        return tenant_context()->tenant();
    }
}

if (! function_exists('tenant_id')) {
    function tenant_id(): ?int
    {
        return tenant_context()->tenantId();
    }
}

if (! function_exists('current_membership')) {
    function current_membership()
    {
        return tenant_context()->membership();
    }
}