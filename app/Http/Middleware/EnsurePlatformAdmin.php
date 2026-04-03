<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user, 403);

        $isPlatformAdmin = DB::table('tenant_user_memberships as tum')
            ->join('roles as r', 'r.id', '=', 'tum.role_id')
            ->where('tum.user_id', $user->id)
            ->where('tum.status', 'active')
            ->where('r.role_key', 'platform_admin')
            ->exists();

        abort_unless($isPlatformAdmin, 403, 'Acceso restringido a SysAdmin.');

        return $next($request);
    }
}