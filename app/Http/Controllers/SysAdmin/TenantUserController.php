<?php

namespace App\Http\Controllers\SysAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class TenantUserController extends Controller
{
    protected function tenantRow(int $tenant): object
    {
        $row = DB::table('sysadmin_tenants_overview_view')
            ->where('tenant_id', $tenant)
            ->first();

        abort_unless($row, 404);

        return $row;
    }

    protected function organizations(int $tenant)
    {
        return DB::table('organizations')
            ->where('tenant_id', $tenant)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();
    }

    protected function availableRoles(int $tenant)
    {
        return DB::table('tenant_roles as tr')
            ->join('roles as r', 'r.id', '=', 'tr.role_id')
            ->join('module_role_links as mrl', 'mrl.role_id', '=', 'tr.role_id')
            ->join('tenant_modules as tm', function ($join) use ($tenant) {
                $join->on('tm.module_id', '=', 'mrl.module_id')
                    ->where('tm.tenant_id', '=', $tenant)
                    ->where('tm.enabled', '=', 1);
            })
            ->where('tr.tenant_id', $tenant)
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

    protected function membershipRow(int $tenant, int $membership): object
    {
        $row = DB::table('tenant_user_memberships as tum')
            ->join('users as u', 'u.id', '=', 'tum.user_id')
            ->join('roles as r', 'r.id', '=', 'tum.role_id')
            ->leftJoin('organizations as o', 'o.id', '=', 'tum.organization_id')
            ->where('tum.tenant_id', $tenant)
            ->where('tum.id', $membership)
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

    public function create(int $tenant)
    {
        $tenantRow = $this->tenantRow($tenant);
        $organizations = $this->organizations($tenant);
        $availableRoles = $this->availableRoles($tenant);

        return view('sysadmin.tenants.users.create', compact(
            'tenantRow',
            'organizations',
            'availableRoles'
        ));
    }

    public function store(Request $request, int $tenant)
    {
        $tenantRow = $this->tenantRow($tenant);
        $availableRoleIds = $this->availableRoles($tenant)->pluck('id')->map(fn ($v) => (int) $v)->all();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'user_status' => ['required', Rule::in(['active', 'inactive', 'blocked'])],
            'membership_status' => ['required', Rule::in(['active', 'inactive'])],
            'organization_id' => [
                'nullable',
                Rule::exists('organizations', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant))
            ],
            'role_id' => ['required', Rule::in($availableRoleIds)],
        ]);

        DB::transaction(function () use ($tenant, $data) {
            $userId = DB::table('users')->insertGetId([
                'name' => trim($data['name']),
                'email' => mb_strtolower(trim($data['email'])),
                'password' => Hash::make($data['password']),
                'status' => $data['user_status'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $membershipId = DB::table('tenant_user_memberships')->insertGetId([
                'tenant_id' => $tenant,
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
                'scope_ref_id' => $tenant,
                'scope_value' => 'all',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()
            ->route('sysadmin.tenants.show', $tenantRow->tenant_id)
            ->with('ok', 'Usuario del tenant creado correctamente.');
    }

    public function edit(int $tenant, int $membership)
    {
        $tenantRow = $this->tenantRow($tenant);
        $membershipRow = $this->membershipRow($tenant, $membership);
        $organizations = $this->organizations($tenant);
        $availableRoles = $this->availableRoles($tenant);

        return view('sysadmin.tenants.users.edit', compact(
            'tenantRow',
            'membershipRow',
            'organizations',
            'availableRoles'
        ));
    }

    public function update(Request $request, int $tenant, int $membership)
    {
        $tenantRow = $this->tenantRow($tenant);
        $membershipRow = $this->membershipRow($tenant, $membership);
        $availableRoleIds = $this->availableRoles($tenant)->pluck('id')->map(fn ($v) => (int) $v)->all();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($membershipRow->user_id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
            'user_status' => ['required', Rule::in(['active', 'inactive', 'blocked'])],
            'membership_status' => ['required', Rule::in(['active', 'inactive'])],
            'organization_id' => [
                'nullable',
                Rule::exists('organizations', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant))
            ],
            'role_id' => ['required', Rule::in($availableRoleIds)],
        ]);

        DB::transaction(function () use ($membershipRow, $data) {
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
                ->where('id', $membershipRow->user_id)
                ->update($userUpdate);

            DB::table('tenant_user_memberships')
                ->where('id', $membershipRow->membership_id)
                ->update([
                    'organization_id' => $data['organization_id'] ?: null,
                    'role_id' => (int) $data['role_id'],
                    'status' => $data['membership_status'],
                    'updated_at' => now(),
                ]);
        });

        return redirect()
            ->route('sysadmin.tenants.show', $tenantRow->tenant_id)
            ->with('ok', 'Usuario del tenant actualizado correctamente.');
    }
}