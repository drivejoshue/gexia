<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class TenantUserController extends Controller
{
    private function tenantId(): int
    {
        return (int) session('current_tenant_id');
    }

    private function availableRoles(int $tenantId)
    {
        return DB::table('tenant_roles as tr')
            ->join('roles as r', 'r.id', '=', 'tr.role_id')
            ->join('module_role_links as mrl', 'mrl.role_id', '=', 'tr.role_id')
            ->join('tenant_modules as tm', function ($join) use ($tenantId) {
                $join->on('tm.module_id', '=', 'mrl.module_id')
                    ->where('tm.tenant_id', '=', $tenantId)
                    ->where('tm.enabled', '=', 1);
            })
            ->where('tr.tenant_id', $tenantId)
            ->where('tr.enabled', 1)
            ->where('tr.visible_in_ui', 1)
            ->where('tr.assignable_by_tenant', 1)
            ->where('r.role_level', 'tenant')
            ->select([
                'r.id',
                'r.role_key',
                'r.name',
                'tr.sort_order',
            ])
            ->distinct()
            ->orderBy('tr.sort_order')
            ->orderBy('r.name')
            ->get();
    }

    private function organizations(int $tenantId)
    {
        return DB::table('organizations')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();
    }

    private function membershipOrFail(int $tenantId, int $membershipId): object
    {
        $row = DB::table('tenant_user_memberships as tum')
            ->join('users as u', 'u.id', '=', 'tum.user_id')
            ->join('roles as r', 'r.id', '=', 'tum.role_id')
            ->leftJoin('organizations as o', 'o.id', '=', 'tum.organization_id')
            ->where('tum.tenant_id', $tenantId)
            ->where('tum.id', $membershipId)
            ->select([
                'tum.id as membership_id',
                'tum.tenant_id',
                'tum.organization_id',
                'tum.role_id',
                'tum.status as membership_status',
                'u.id as user_id',
                'u.name as user_name',
                'u.email',
                'u.status as user_status',
                'r.role_key',
                'r.name as role_name',
                'o.name as organization_name',
            ])
            ->first();

        abort_unless($row, 404);

        return $row;
    }

    public function index()
    {
        $tenantId = $this->tenantId();

        $rows = DB::table('tenant_user_memberships as tum')
            ->join('users as u', 'u.id', '=', 'tum.user_id')
            ->join('roles as r', 'r.id', '=', 'tum.role_id')
            ->leftJoin('organizations as o', 'o.id', '=', 'tum.organization_id')
            ->where('tum.tenant_id', $tenantId)
            ->select([
                'tum.id as membership_id',
                'tum.status as membership_status',
                'u.name as user_name',
                'u.email',
                'u.status as user_status',
                'r.role_key',
                'r.name as role_name',
                'o.name as organization_name',
            ])
            ->orderBy('u.name')
            ->get();

        return view('portal.users.index', compact('rows'));
    }

    public function create()
    {
        $tenantId = $this->tenantId();

        $availableRoles = $this->availableRoles($tenantId);
        $organizations = $this->organizations($tenantId);

        return view('portal.users.create', compact('availableRoles', 'organizations'));
    }

    public function store(Request $request)
    {
        $tenantId = $this->tenantId();
        $availableRoleIds = $this->availableRoles($tenantId)
            ->pluck('id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'user_status' => ['required', Rule::in(['active', 'inactive', 'blocked'])],
            'membership_status' => ['required', Rule::in(['active', 'inactive'])],
            'organization_id' => [
                'nullable',
                Rule::exists('organizations', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))
            ],
            'role_id' => ['required', Rule::in($availableRoleIds)],
        ]);

        DB::transaction(function () use ($tenantId, $data) {
            $userId = DB::table('users')->insertGetId([
                'name' => trim($data['name']),
                'email' => mb_strtolower(trim($data['email'])),
                'password' => Hash::make($data['password']),
                'status' => $data['user_status'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $membershipId = DB::table('tenant_user_memberships')->insertGetId([
                'tenant_id' => $tenantId,
                'organization_id' => $data['organization_id'] ?: null,
                'user_id' => $userId,
                'role_id' => (int) $data['role_id'],
                'status' => $data['membership_status'],
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('user_scopes')->insert([
                'membership_id' => $membershipId,
                'scope_type' => 'tenant',
                'scope_ref_id' => $tenantId,
                'scope_value' => 'all',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()
            ->route('portal.users.index')
            ->with('ok', 'Usuario creado correctamente.');
    }

    public function edit(int $membership)
    {
        $tenantId = $this->tenantId();

        $row = $this->membershipOrFail($tenantId, $membership);
        $availableRoles = $this->availableRoles($tenantId);
        $organizations = $this->organizations($tenantId);

        return view('portal.users.edit', compact('row', 'availableRoles', 'organizations'));
    }

    public function update(Request $request, int $membership)
    {
        $tenantId = $this->tenantId();
        $row = $this->membershipOrFail($tenantId, $membership);

        $availableRoleIds = $this->availableRoles($tenantId)
            ->pluck('id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($row->user_id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
            'user_status' => ['required', Rule::in(['active', 'inactive', 'blocked'])],
            'membership_status' => ['required', Rule::in(['active', 'inactive'])],
            'organization_id' => [
                'nullable',
                Rule::exists('organizations', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))
            ],
            'role_id' => ['required', Rule::in($availableRoleIds)],
        ]);

        DB::transaction(function () use ($row, $data) {
            $userUpdate = [
                'name' => trim($data['name']),
                'email' => mb_strtolower(trim($data['email'])),
                'status' => $data['user_status'],
                'updated_at' => now(),
            ];

            if (!empty($data['password'])) {
                $userUpdate['password'] = Hash::make($data['password']);
            }

            DB::table('users')
                ->where('id', $row->user_id)
                ->update($userUpdate);

            DB::table('tenant_user_memberships')
                ->where('id', $row->membership_id)
                ->update([
                    'organization_id' => $data['organization_id'] ?: null,
                    'role_id' => (int) $data['role_id'],
                    'status' => $data['membership_status'],
                    'updated_at' => now(),
                ]);
        });

        return redirect()
            ->route('portal.users.index')
            ->with('ok', 'Usuario actualizado correctamente.');
    }
}