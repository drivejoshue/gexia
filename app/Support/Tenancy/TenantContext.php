<?php

namespace App\Support\Tenancy;

use App\Models\Tenant;
use App\Models\TenantUserMembership;

class TenantContext
{
    public ?Tenant $tenant = null;
    public ?TenantUserMembership $membership = null;

    public function set(Tenant $tenant, TenantUserMembership $membership): void
    {
        $this->tenant = $tenant;
        $this->membership = $membership;
    }

    public function tenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function membership(): ?TenantUserMembership
    {
        return $this->membership;
    }

    public function tenantId(): ?int
    {
        return $this->tenant?->id;
    }

    public function organizationId(): ?int
    {
        return $this->membership?->organization_id;
    }

    public function roleId(): ?int
    {
        return $this->membership?->role_id;
    }

    public function roleKey(): ?string
    {
        return $this->membership?->role?->role_key;
    }

    public function check(): bool
    {
        return $this->tenant !== null && $this->membership !== null;
    }
}