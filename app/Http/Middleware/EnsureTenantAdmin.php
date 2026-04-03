<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantAdmin
{
    protected function tenantId(): int
    {
        $tenantId = (int) (session('tenant_id') ?: session('current_tenant_id') ?: (auth()->user()->tenant_id ?? 0));
        abort_if($tenantId <= 0, 500, 'No se pudo resolver el tenant actual.');
        return $tenantId;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user, 403);

        $tenantId = $this->tenantId();

        $ok = DB::table('tenant_user_memberships as tum')
            ->join('roles as r', 'r.id', '=', 'tum.role_id')
            ->where('tum.tenant_id', $tenantId)
            ->where('tum.user_id', $user->id)
            ->where('tum.status', 'active')
            ->where('r.role_key', 'tenant_admin')
            ->exists();

        abort_unless($ok, 403, 'Acceso restringido al administrador del tenant.');

        return $next($request);
    }
}