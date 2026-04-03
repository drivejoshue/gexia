<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantFromMembership
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            abort(401);
        }

        if ($user->isSysAdmin()) {
            return $next($request);
        }

        $membership = DB::table('tenant_user_memberships as tum')
            ->join('tenants as t', 't.id', '=', 'tum.tenant_id')
            ->join('roles as r', 'r.id', '=', 'tum.role_id')
            ->where('tum.user_id', $user->id)
            ->where('tum.status', 'active')
            ->select([
                'tum.id as membership_id',
                'tum.tenant_id',
                'tum.organization_id',
                'tum.role_id',
                't.name as tenant_name',
                't.slug as tenant_slug',
                'r.role_key as role_slug',
                'r.name as role_name',
            ])
            ->orderBy('tum.id')
            ->first();

        if (!$membership) {
            abort(403, 'Tu usuario no tiene un tenant activo asignado.');
        }

        session([
            'current_membership_id' => (int) $membership->membership_id,
            'current_tenant_id'     => (int) $membership->tenant_id,
            'current_tenant_name'   => $membership->tenant_name,
            'current_tenant_slug'   => $membership->tenant_slug,
            'current_role_id'       => (int) $membership->role_id,
            'current_role_slug'     => $membership->role_slug,
            'current_role_name'     => $membership->role_name,
            'current_org_id'        => $membership->organization_id ? (int) $membership->organization_id : null,
        ]);

        view()->share('currentMembershipId', (int) $membership->membership_id);
        view()->share('currentTenantId', (int) $membership->tenant_id);
        view()->share('currentTenantName', $membership->tenant_name);
        view()->share('currentTenantSlug', $membership->tenant_slug);
        view()->share('currentRoleId', (int) $membership->role_id);
        view()->share('currentRoleSlug', $membership->role_slug);
        view()->share('currentRoleName', $membership->role_name);
        view()->share('currentOrgId', $membership->organization_id ? (int) $membership->organization_id : null);

        return $next($request);
    }
}