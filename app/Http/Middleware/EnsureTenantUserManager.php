<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantUserManager
{
    protected function tenantId(): int
    {
        return (int) session('current_tenant_id');
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user, 403);

        $tenantId = $this->tenantId();
        abort_if($tenantId <= 0, 500, 'No se pudo resolver el tenant actual.');

        $allowed = DB::table('tenant_user_memberships as tum')
            ->join('role_permissions as rp', 'rp.role_id', '=', 'tum.role_id')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('tum.tenant_id', $tenantId)
            ->where('tum.user_id', $user->id)
            ->where('tum.status', 'active')
            ->where('p.permission_key', 'users.manage')
            ->exists();

        abort_unless($allowed, 403, 'No tienes permiso para administrar usuarios del tenant.');

        return $next($request);
    }
}