<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PostLoginRedirectController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->isSysAdmin()) {
            return redirect()->route('sysadmin.dashboard');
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

              return match ($membership->role_slug) {
            'coordinador_expansion' => redirect()->route('applicant.procedures.index'),
            'validador_documental'  => redirect()->route('portal.validation.index'),
            'biologo'               => redirect()->route('portal.biologist.index'),
            'gestor_regional'       => redirect()->route('portal.dashboard'),
            default                 => redirect()->route('portal.dashboard'),
        };
    }
}