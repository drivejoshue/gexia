<?php

namespace App\Http\Controllers\SysAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TenantController extends Controller
{
    public function index()
    {
        $rows = DB::table('sysadmin_tenants_overview_view')
            ->orderBy('tenant_name')
            ->get();

        return view('sysadmin.tenants.index', compact('rows'));
    }

    public function create()
    {
        return view('sysadmin.tenants.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', 'unique:tenants,code'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:150', 'unique:tenants,slug'],
            'status' => ['required', Rule::in(['active', 'inactive'])],

            'brand_name' => ['nullable', 'string', 'max:150'],
            'timezone' => ['required', 'string', 'max:80'],
            'locale' => ['required', 'string', 'max:20'],
            'currency' => ['required', 'string', 'size:3'],
            'support_email' => ['nullable', 'email', 'max:150'],
            'support_phone' => ['nullable', 'string', 'max:40'],
            'primary_color' => ['nullable', 'string', 'max:20'],
        ]);

        $slug = trim((string) ($data['slug'] ?? '')) !== ''
            ? Str::slug($data['slug'])
            : Str::slug($data['name']);

        $tenantId = DB::transaction(function () use ($data, $slug) {
            $tenantId = DB::table('tenants')->insertGetId([
                'code' => strtoupper(trim($data['code'])),
                'name' => trim($data['name']),
                'slug' => $slug,
                'status' => $data['status'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('tenant_settings')->insert([
                'tenant_id' => $tenantId,
                'brand_name' => $data['brand_name'] ?? $data['name'],
                'timezone' => $data['timezone'],
                'locale' => $data['locale'],
                'currency' => strtoupper($data['currency']),
                'support_email' => $data['support_email'] ?? null,
                'support_phone' => $data['support_phone'] ?? null,
                'primary_color' => $data['primary_color'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $modules = DB::table('modules')->get();
            foreach ($modules as $module) {
                DB::table('tenant_modules')->insert([
                    'tenant_id' => $tenantId,
                    'module_id' => $module->id,
                    'enabled' => (int) $module->is_core,
                    'visible_in_menu' => (int) $module->is_core,
                    'starts_at' => null,
                    'ends_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $roles = DB::table('roles')->get();
            foreach ($roles as $role) {
                DB::table('tenant_roles')->insert([
                    'tenant_id' => $tenantId,
                    'role_id' => $role->id,
                    'enabled' => (int) $role->is_active,
                    'visible_in_ui' => (int) $role->visible_in_tenant_ui,
                    'assignable_by_tenant' => (int) $role->assignable_by_tenant,
                    'sort_order' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('tenant_ai_settings')->insert([
                'tenant_id' => $tenantId,
                'enabled' => 0,
                'provider' => 'deepseek',
                'model_default' => 'deepseek-chat',
                'model_reasoning' => 'deepseek-reasoner',
                'allow_internal_db' => 1,
                'allow_sedema_web' => 0,
                'primary_external_source_id' => null,
                'allow_attachment_text' => 0,
                'redact_personal_data' => 1,
                'daily_query_limit' => 30,
                'monthly_query_limit' => 500,
                'max_context_items' => 12,
                'system_prompt_notes' => null,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $tenantId;
        });

        return redirect()
            ->route('sysadmin.tenants.show', $tenantId)
            ->with('ok', 'Tenant creado correctamente.');
    }

    public function show(int $tenant)
    {
        $this->tenantExistsOrFail($tenant);
        $this->ensureTenantAiDefaults($tenant);

        $row = DB::table('sysadmin_tenants_overview_view')
            ->where('tenant_id', $tenant)
            ->first();

        abort_if(! $row, 404, 'Tenant no encontrado.');

        $aiSettings = DB::table('tenant_ai_settings')
            ->where('tenant_id', $tenant)
            ->first();

        $modules = DB::table('tenant_modules as tm')
            ->join('modules as m', 'm.id', '=', 'tm.module_id')
            ->where('tm.tenant_id', $tenant)
            ->orderBy('m.name')
            ->select([
                'tm.module_id',
                'tm.enabled',
                'tm.visible_in_menu',
                'm.module_key',
                'm.name as module_name',
                'm.description',
                'm.is_core',
            ])
            ->get();

        $moduleRoles = collect();
        if ($modules->isNotEmpty()) {
            $moduleRoles = DB::table('module_role_links as mrl')
                ->join('roles as r', 'r.id', '=', 'mrl.role_id')
                ->whereIn('mrl.module_id', $modules->pluck('module_id')->all())
                ->orderBy('r.name')
                ->select([
                    'mrl.module_id',
                    'r.id as role_id',
                    'r.name as role_name',
                    'r.role_key',
                ])
                ->get()
                ->groupBy('module_id');
        }

        $rolesCatalog = DB::table('tenant_roles as tr')
            ->join('roles as r', 'r.id', '=', 'tr.role_id')
            ->leftJoin('module_role_links as mrl', 'mrl.role_id', '=', 'r.id')
            ->leftJoin('modules as m', 'm.id', '=', 'mrl.module_id')
            ->leftJoin('tenant_modules as tm', function ($join) use ($tenant) {
                $join->on('tm.module_id', '=', 'm.id')
                    ->where('tm.tenant_id', '=', $tenant);
            })
            ->where('tr.tenant_id', $tenant)
            ->where('r.role_level', 'tenant')
            ->groupBy(
                'tr.role_id',
                'tr.enabled',
                'tr.visible_in_ui',
                'tr.assignable_by_tenant',
                'r.name',
                'r.role_key'
            )
            ->orderBy('r.name')
            ->select([
                'tr.role_id',
                'tr.enabled',
                'tr.visible_in_ui',
                'tr.assignable_by_tenant',
                'r.name as role_name',
                'r.role_key as role_key',
                DB::raw("MAX(CASE WHEN tm.enabled = 1 THEN 1 ELSE 0 END) as checked_now"),
                DB::raw("GROUP_CONCAT(DISTINCT m.name ORDER BY m.name SEPARATOR '||') as linked_modules_raw"),
            ])
            ->get()
            ->map(function ($role) {
                $role->linked_modules = collect(
                    $role->linked_modules_raw ? explode('||', $role->linked_modules_raw) : []
                )->filter()->values();

                unset($role->linked_modules_raw);

                return $role;
            });

        $users = DB::table('tenant_user_memberships as tum')
            ->join('users as u', 'u.id', '=', 'tum.user_id')
            ->leftJoin('roles as r', 'r.id', '=', 'tum.role_id')
            ->where('tum.tenant_id', $tenant)
            ->orderBy('u.name')
            ->select([
                'tum.id as membership_id',
                'tum.status as membership_status',
                'u.id as user_id',
                'u.name as user_name',
                'u.email as email',
                'r.name as role_name',
            ])
            ->get();

        $sources = DB::table('sysadmin_external_sources_view')
            ->where('tenant_id', $tenant)
            ->orderByDesc('is_primary_for_ai')
            ->orderBy('source_name')
            ->get();

        $subscriptions = DB::table('tenant_subscriptions as ts')
            ->leftJoin('plans as p', 'p.id', '=', 'ts.plan_id')
            ->where('ts.tenant_id', $tenant)
            ->orderByDesc('ts.id')
            ->select([
                'ts.id',
                'p.name as plan_name',
                'ts.status',
                'ts.starts_at',
                'ts.ends_at',
                'ts.trial_ends_at',
            ])
            ->get();

        return view('sysadmin.tenants.show', compact(
            'row',
            'aiSettings',
            'modules',
            'moduleRoles',
            'rolesCatalog',
            'users',
            'sources',
            'subscriptions'
        ));
    }

    public function edit(int $tenant)
    {
        $row = DB::table('tenants as t')
            ->leftJoin('tenant_settings as ts', 'ts.tenant_id', '=', 't.id')
            ->where('t.id', $tenant)
            ->select([
                't.id',
                't.code',
                't.name',
                't.slug',
                't.status',
                'ts.brand_name',
                'ts.timezone',
                'ts.locale',
                'ts.currency',
                'ts.support_email',
                'ts.support_phone',
                'ts.primary_color',
            ])
            ->first();

        abort_unless($row, 404);

        return view('sysadmin.tenants.edit', compact('row'));
    }

    public function update(Request $request, int $tenant)
    {
        $this->tenantExistsOrFail($tenant);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', Rule::unique('tenants', 'code')->ignore($tenant)],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:150', Rule::unique('tenants', 'slug')->ignore($tenant)],
            'status' => ['required', Rule::in(['active', 'inactive'])],

            'brand_name' => ['nullable', 'string', 'max:150'],
            'timezone' => ['required', 'string', 'max:80'],
            'locale' => ['required', 'string', 'max:20'],
            'currency' => ['required', 'string', 'size:3'],
            'support_email' => ['nullable', 'email', 'max:150'],
            'support_phone' => ['nullable', 'string', 'max:40'],
            'primary_color' => ['nullable', 'string', 'max:20'],
        ]);

        DB::transaction(function () use ($tenant, $data) {
            DB::table('tenants')
                ->where('id', $tenant)
                ->update([
                    'code' => strtoupper(trim($data['code'])),
                    'name' => trim($data['name']),
                    'slug' => Str::slug($data['slug']),
                    'status' => $data['status'],
                    'updated_at' => now(),
                ]);

            DB::table('tenant_settings')
                ->where('tenant_id', $tenant)
                ->update([
                    'brand_name' => $data['brand_name'] ?? $data['name'],
                    'timezone' => $data['timezone'],
                    'locale' => $data['locale'],
                    'currency' => strtoupper($data['currency']),
                    'support_email' => $data['support_email'] ?? null,
                    'support_phone' => $data['support_phone'] ?? null,
                    'primary_color' => $data['primary_color'] ?? null,
                    'updated_at' => now(),
                ]);
        });

        return redirect()
            ->route('sysadmin.tenants.show', $tenant)
            ->with('ok', 'Tenant actualizado correctamente.');
    }

    public function updateModules(Request $request, int $tenant)
    {
        $this->tenantExistsOrFail($tenant);

        $enabledIds = collect($request->input('enabled_modules', []))
            ->map(fn ($v) => (int) $v)
            ->filter()
            ->values()
            ->all();

        $visibleIds = collect($request->input('visible_modules', []))
            ->map(fn ($v) => (int) $v)
            ->filter()
            ->values()
            ->all();

        $tenantModuleIds = DB::table('tenant_modules')
            ->where('tenant_id', $tenant)
            ->pluck('module_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        DB::transaction(function () use ($tenant, $tenantModuleIds, $enabledIds, $visibleIds) {
            foreach ($tenantModuleIds as $moduleId) {
                DB::table('tenant_modules')
                    ->where('tenant_id', $tenant)
                    ->where('module_id', $moduleId)
                    ->update([
                        'enabled' => in_array($moduleId, $enabledIds, true) ? 1 : 0,
                        'visible_in_menu' => in_array($moduleId, $visibleIds, true) ? 1 : 0,
                        'updated_at' => now(),
                    ]);
            }
        });

        return redirect()
            ->route('sysadmin.tenants.show', $tenant)
            ->with('ok', 'Módulos del tenant actualizados.');
    }

    public function updateRoles(Request $request, int $tenant)
    {
        $this->tenantExistsOrFail($tenant);

        $enabledIds = collect($request->input('enabled_roles', []))
            ->map(fn ($v) => (int) $v)
            ->filter()
            ->values()
            ->all();

        $visibleIds = collect($request->input('visible_roles', []))
            ->map(fn ($v) => (int) $v)
            ->filter()
            ->values()
            ->all();

        $assignableIds = collect($request->input('assignable_roles', []))
            ->map(fn ($v) => (int) $v)
            ->filter()
            ->values()
            ->all();

        $tenantRoleIds = DB::table('tenant_roles as tr')
            ->join('roles as r', 'r.id', '=', 'tr.role_id')
            ->where('tr.tenant_id', $tenant)
            ->where('r.role_level', 'tenant')
            ->pluck('tr.role_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        DB::transaction(function () use ($tenant, $tenantRoleIds, $enabledIds, $visibleIds, $assignableIds) {
            foreach ($tenantRoleIds as $roleId) {
                DB::table('tenant_roles')
                    ->where('tenant_id', $tenant)
                    ->where('role_id', $roleId)
                    ->update([
                        'enabled' => in_array($roleId, $enabledIds, true) ? 1 : 0,
                        'visible_in_ui' => in_array($roleId, $visibleIds, true) ? 1 : 0,
                        'assignable_by_tenant' => in_array($roleId, $assignableIds, true) ? 1 : 0,
                        'updated_at' => now(),
                    ]);
            }
        });

        return redirect()
            ->route('sysadmin.tenants.show', $tenant)
            ->with('ok', 'Roles del tenant actualizados.');
    }

    public function updateAiSettings(Request $request, int $tenant)
    {
        $this->tenantExistsOrFail($tenant);
        $this->ensureTenantAiDefaults($tenant);

        $validated = $request->validate([
            'provider' => ['required', Rule::in(['deepseek'])],
            'model_default' => ['required', 'string', 'max:80'],
            'model_reasoning' => ['required', 'string', 'max:80'],
            'primary_external_source_id' => ['nullable', 'integer'],
           'daily_query_limit'   => ['required', 'integer', 'min:0', 'max:100000'],
            'monthly_query_limit' => ['required', 'integer', 'min:0', 'max:1000000'],
            'max_context_items' => ['required', 'integer', 'min:1', 'max:100'],
            'system_prompt_notes' => ['nullable', 'string'],
        ]);

        $sourceId = !empty($validated['primary_external_source_id'])
            ? (int) $validated['primary_external_source_id']
            : null;

        if ($sourceId) {
            $source = DB::table('tenant_external_sources')
                ->where('tenant_id', $tenant)
                ->where('id', $sourceId)
                ->first();

            if (! $source) {
                throw ValidationException::withMessages([
                    'primary_external_source_id' => 'La fuente seleccionada no pertenece al tenant.',
                ]);
            }
        }

        DB::transaction(function () use ($request, $tenant, $validated, $sourceId) {
            DB::table('tenant_ai_settings')
                ->where('tenant_id', $tenant)
                ->update([
                    'enabled' => $request->boolean('enabled') ? 1 : 0,
                    'provider' => $validated['provider'],
                    'model_default' => trim($validated['model_default']),
                    'model_reasoning' => trim($validated['model_reasoning']),
                    'allow_internal_db' => $request->boolean('allow_internal_db') ? 1 : 0,
                    'allow_sedema_web' => $request->boolean('allow_sedema_web') ? 1 : 0,
                    'primary_external_source_id' => $sourceId,
                    'allow_attachment_text' => $request->boolean('allow_attachment_text') ? 1 : 0,
                    'redact_personal_data' => $request->boolean('redact_personal_data') ? 1 : 0,
                    'daily_query_limit' => (int) $validated['daily_query_limit'],
                    'monthly_query_limit' => (int) $validated['monthly_query_limit'],
                    'max_context_items' => (int) $validated['max_context_items'],
                    'system_prompt_notes' => filled($validated['system_prompt_notes'] ?? null)
                        ? trim($validated['system_prompt_notes'])
                        : null,
                    'updated_by' => auth()->id(),
                    'updated_at' => now(),
                ]);

            DB::table('tenant_external_sources')
                ->where('tenant_id', $tenant)
                ->update([
                    'is_primary_for_ai' => 0,
                    'updated_by' => auth()->id(),
                    'updated_at' => now(),
                ]);

            if ($sourceId) {
                DB::table('tenant_external_sources')
                    ->where('tenant_id', $tenant)
                    ->where('id', $sourceId)
                    ->update([
                        'is_primary_for_ai' => 1,
                        'updated_by' => auth()->id(),
                        'updated_at' => now(),
                    ]);
            }
        });

        return redirect()
            ->route('sysadmin.tenants.show', $tenant)
            ->with('ok', 'Configuración de IA actualizada correctamente.');
    }

    protected function tenantExistsOrFail(int $tenant): void
    {
        abort_unless(DB::table('tenants')->where('id', $tenant)->exists(), 404, 'Tenant no encontrado.');
    }

    protected function ensureTenantAiDefaults(int $tenant): void
    {
        $exists = DB::table('tenant_ai_settings')
            ->where('tenant_id', $tenant)
            ->exists();

        if ($exists) {
            return;
        }

        DB::table('tenant_ai_settings')->insert([
            'tenant_id' => $tenant,
            'enabled' => 0,
            'provider' => 'deepseek',
            'model_default' => 'deepseek-chat',
            'model_reasoning' => 'deepseek-reasoner',
            'allow_internal_db' => 1,
            'allow_sedema_web' => 0,
            'primary_external_source_id' => null,
            'allow_attachment_text' => 0,
            'redact_personal_data' => 1,
            'daily_query_limit' => 30,
            'monthly_query_limit' => 500,
            'max_context_items' => 12,
            'system_prompt_notes' => null,
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }



    public function syncAiNow(int $tenant)
{
    $this->tenantExistsOrFail($tenant);
    $this->ensureTenantAiDefaults($tenant);

    $settings = DB::table('tenant_ai_settings')
        ->where('tenant_id', $tenant)
        ->first();

    abort_if(! $settings || ! (int) $settings->allow_sedema_web, 422, 'La fuente externa está desactivada para este tenant.');

    $sourceId = (int) ($settings->primary_external_source_id ?? 0);

    abort_if($sourceId <= 0, 422, 'No hay fuente externa primaria configurada.');

    $source = DB::table('tenant_external_sources')
        ->where('tenant_id', $tenant)
        ->where('id', $sourceId)
        ->where('status', 'active')
        ->first();

    abort_if(! $source, 422, 'La fuente externa primaria no existe o está inactiva.');

    $result = app(\App\Services\Ai\ExternalSourceDigestService::class)
        ->runNow($tenant, $sourceId);

    return redirect()
        ->route('sysadmin.tenants.show', $tenant)
        ->with('ok', 'Digestión manual completada. Vistas: '.$result['seen'].', creados: '.$result['created'].', actualizados: '.$result['updated'].', fallidos: '.$result['failed'].'.');
}




}