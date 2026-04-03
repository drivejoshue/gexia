<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetPortalTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_if(!$user, 401);

        $membership = $user->tenantMemberships()
            ->with(['tenant', 'role'])
            ->where('status', 'active')
            ->orderByDesc('is_default')   // si existe este campo, ayuda a elegir el tenant principal
            ->orderBy('id')
            ->first();

        abort_if(!$membership, 403, 'El usuario no tiene acceso a un tenant activo.');
        abort_if(!$membership->tenant, 403, 'La membresía no tiene tenant asociado.');
        abort_if($membership->tenant->status !== 'active', 403, 'El tenant asociado no está activo.');

        $tenant = $membership->tenant;

        /** @var TenantContext $context */
      $context = app(TenantContext::class);
$context->set($membership->tenant, $membership);

$request->attributes->set('tenant', $membership->tenant);
$request->attributes->set('tenant_id', (int) $membership->tenant->id);

session([
    'current_tenant_id' => (int) $membership->tenant->id,
]);

        view()->share('currentTenant', $tenant);
        view()->share('currentTenantMembership', $membership);

        return $next($request);
    }
}