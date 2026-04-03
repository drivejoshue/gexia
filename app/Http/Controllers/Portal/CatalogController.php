<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{   

    private function tenantId(): int
{
    return (int) session('current_tenant_id');
}


  public function index(Request $request)
{
    $tenantId = $this->tenantId();

    $allowedTabs = ['project-types', 'procedure-types', 'requirements', 'flows'];
    $tab = in_array($request->string('tab')->toString(), $allowedTabs, true)
        ? $request->string('tab')->toString()
        : 'project-types';

    $projectTypes = DB::table('project_types as pt')
        ->where('pt.tenant_id', $tenantId)
        ->orderBy('pt.category')
        ->orderBy('pt.name')
        ->get()
        ->map(function ($row) {
            $row->procedure_count = DB::table('project_type_procedure_types')
                ->where('project_type_id', $row->id)
                ->count();

            return $row;
        });

    $procedureTypes = DB::table('procedure_types as pt')
        ->where('pt.tenant_id', $tenantId)
        ->orderBy('pt.name')
        ->get()
        ->map(function ($row) {
            $row->project_type_count = DB::table('project_type_procedure_types')
                ->where('procedure_type_id', $row->id)
                ->count();

            $row->requirement_count = DB::table('procedure_type_requirements')
                ->where('procedure_type_id', $row->id)
                ->count();

            $row->stage_count = DB::table('procedure_type_stages')
                ->where('procedure_type_id', $row->id)
                ->count();

            return $row;
        });

    $requirements = DB::table('requirement_definitions as rd')
        ->where('rd.tenant_id', $tenantId)
        ->orderBy('rd.name')
        ->get()
        ->map(function ($row) {
            $row->usage_count = DB::table('procedure_type_requirements')
                ->where('requirement_definition_id', $row->id)
                ->count();

            return $row;
        });

    $roleOptions = DB::table('tenant_roles as tr')
        ->join('roles as r', 'r.id', '=', 'tr.role_id')
        ->where('tr.tenant_id', $tenantId)
        ->where('tr.enabled', 1)
        ->orderBy('tr.sort_order')
        ->select([
            'r.id',
            'r.name',
            'r.role_key',
        ])
        ->get();

    // Ficha seleccionada: tipo de proyecto
    $selectedProjectTypeId = (int) $request->integer('project_type_id');
    if (!$selectedProjectTypeId) {
        $selectedProjectTypeId = (int) ($projectTypes->first()->id ?? 0);
    }

    $selectedProjectType = DB::table('project_types')
        ->where('tenant_id', $tenantId)
        ->where('id', $selectedProjectTypeId)
        ->first();

    $linkedProcedureTypeIds = [];
    if ($selectedProjectType) {
        $linkedProcedureTypeIds = DB::table('project_type_procedure_types')
            ->where('project_type_id', $selectedProjectType->id)
            ->orderBy('sort_order')
            ->pluck('procedure_type_id')
            ->map(fn ($v) => (int) $v)
            ->toArray();
    }

    // Ficha seleccionada: requisito
    $selectedRequirementId = (int) $request->integer('requirement_id');
    if (!$selectedRequirementId) {
        $selectedRequirementId = (int) ($requirements->first()->id ?? 0);
    }

    $selectedRequirement = DB::table('requirement_definitions')
        ->where('tenant_id', $tenantId)
        ->where('id', $selectedRequirementId)
        ->first();

    // Ficha seleccionada: trámite / flujo
    $selectedProcedureTypeId = (int) $request->integer('procedure_type_id');
    if (!$selectedProcedureTypeId) {
        $selectedProcedureTypeId = (int) ($procedureTypes->first()->id ?? 0);
    }

    $selectedProcedureType = DB::table('procedure_types')
        ->where('tenant_id', $tenantId)
        ->where('id', $selectedProcedureTypeId)
        ->first();

    $flowProjectTypes = collect();
    $flowRequirements = collect();
    $flowStages = collect();
    $flowStageDocumentsTotal = 0;

    if ($selectedProcedureType) {
        $flowProjectTypes = DB::table('project_type_procedure_types as map')
            ->join('project_types as pt', 'pt.id', '=', 'map.project_type_id')
            ->where('map.procedure_type_id', $selectedProcedureType->id)
            ->orderBy('map.sort_order')
            ->select([
                'pt.id',
                'pt.code',
                'pt.name',
                'pt.category',
                'map.sort_order',
            ])
            ->get();

        $flowRequirements = DB::table('procedure_type_requirements as ptr')
            ->join('requirement_definitions as rd', 'rd.id', '=', 'ptr.requirement_definition_id')
            ->where('ptr.procedure_type_id', $selectedProcedureType->id)
            ->orderBy('ptr.sort_order')
            ->select([
                'ptr.id',
                'ptr.requirement_definition_id',
                'ptr.sort_order',
                'ptr.is_required',
                'rd.code',
                'rd.name',
                'rd.reusable_level',
                'rd.file_required',
                'rd.multiple_files',
                'rd.is_active',
            ])
            ->get();

        $flowStages = DB::table('procedure_type_stages as s')
            ->leftJoin('roles as r', 'r.id', '=', 's.responsible_role_id')
            ->where('s.procedure_type_id', $selectedProcedureType->id)
            ->orderBy('s.sort_order')
            ->select([
                's.id',
                's.stage_key',
                's.name',
                's.stage_type',
                's.sort_order',
                's.is_initial',
                's.is_final',
                's.sla_days',
                's.use_business_days',
                's.deadline_alert_days',
                's.requires_attachment',
                's.requires_user_reusable_docs',
                's.requires_pdf',
                's.allows_comments',
                's.allows_rejection',
                's.reject_to_stage_key',
                's.auto_create_public_link',
                'r.name as responsible_role_name',
                's.responsible_role_id',
            ])
            ->get()
            ->map(function ($stage) use (&$flowStageDocumentsTotal) {
                $stage->documents = DB::table('procedure_type_stage_documents')
                    ->where('procedure_type_stage_id', $stage->id)
                    ->orderBy('sort_order')
                    ->get();

                $stage->documents_count = $stage->documents->count();
                $flowStageDocumentsTotal += $stage->documents_count;

                return $stage;
            });
    }

    $summary = [
        'project_types' => $projectTypes->count(),
        'procedure_types' => $procedureTypes->count(),
        'requirements' => $requirements->count(),
        'configured_flows' => $procedureTypes->filter(fn ($x) => (int) $x->stage_count > 0)->count(),
    ];

    return view('portal.catalog.index', compact(
        'tab',
        'summary',
        'projectTypes',
        'procedureTypes',
        'requirements',
        'roleOptions',
        'selectedProjectType',
        'selectedProjectTypeId',
        'linkedProcedureTypeIds',
        'selectedRequirement',
        'selectedRequirementId',
        'selectedProcedureType',
        'selectedProcedureTypeId',
        'flowProjectTypes',
        'flowRequirements',
        'flowStages',
        'flowStageDocumentsTotal'
    ));
}
    public function storeProjectType(Request $request)
    {
        $tenantId = tenant_id();

        $data = $request->validate([
            'code' => [
                'required', 'string', 'max:60',
                Rule::unique('project_types', 'code')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', 'in:construction,remodelation,regularization,operation'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::table('project_types')->insert([
            'tenant_id' => $tenantId,
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'category' => $data['category'],
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('portal.catalog.index', ['tab' => 'project-types'])
            ->with('ok', 'Tipo de proyecto creado correctamente.');
    }

  public function updateProjectType(Request $request, int $projectType)
{
    $tenantId = $this->tenantId();

    $data = $request->validate([
        'code' => ['required', 'string', 'max:60'],
        'name' => ['required', 'string', 'max:150'],
        'category' => ['required', 'string', 'max:40'],
        'description' => ['nullable', 'string'],
    ]);

    DB::table('project_types')
        ->where('tenant_id', $tenantId)
        ->where('id', $projectType)
        ->update([
            'code' => trim($data['code']),
            'name' => trim($data['name']),
            'category' => $data['category'],
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'updated_at' => now(),
        ]);

    return redirect()
        ->route('portal.catalog.index', [
            'tab' => 'project-types',
            'project_type_id' => $projectType,
        ])
        ->with('ok', 'Tipo de proyecto actualizado correctamente.');
}

    public function storeProcedureType(Request $request)
    {
        $tenantId = tenant_id();

        $data = $request->validate([
            'code' => [
                'required', 'string', 'max:60',
                Rule::unique('procedure_types', 'code')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'name' => ['required', 'string', 'max:180'],
            'asset_type' => ['required', 'in:store,cedis,project,vehicle,mixed'],
            'description' => ['nullable', 'string'],
            'has_annual_compliance' => ['nullable', 'boolean'],
            'requires_authority_filing' => ['nullable', 'boolean'],
            'requires_deliverable' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::table('procedure_types')->insert([
            'tenant_id' => $tenantId,
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'asset_type' => $data['asset_type'],
            'description' => $data['description'] ?? null,
            'has_annual_compliance' => $request->boolean('has_annual_compliance'),
            'requires_authority_filing' => $request->boolean('requires_authority_filing'),
            'requires_deliverable' => $request->boolean('requires_deliverable'),
            'is_active' => $request->boolean('is_active'),
            'created_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('portal.catalog.index', ['tab' => 'procedure-types'])
            ->with('ok', 'Trámite creado correctamente.');
    }

    public function updateProcedureType(Request $request, int $procedureType)
    {
        $tenantId = tenant_id();

        $row = DB::table('procedure_types')
            ->where('tenant_id', $tenantId)
            ->where('id', $procedureType)
            ->first();

        abort_if(!$row, 404);

        $data = $request->validate([
            'code' => [
                'required', 'string', 'max:60',
                Rule::unique('procedure_types', 'code')
                    ->ignore($procedureType)
                    ->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'name' => ['required', 'string', 'max:180'],
            'asset_type' => ['required', 'in:store,cedis,project,vehicle,mixed'],
            'description' => ['nullable', 'string'],
            'has_annual_compliance' => ['nullable', 'boolean'],
            'requires_authority_filing' => ['nullable', 'boolean'],
            'requires_deliverable' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::table('procedure_types')
            ->where('id', $procedureType)
            ->update([
                'code' => strtoupper(trim($data['code'])),
                'name' => trim($data['name']),
                'asset_type' => $data['asset_type'],
                'description' => $data['description'] ?? null,
                'has_annual_compliance' => $request->boolean('has_annual_compliance'),
                'requires_authority_filing' => $request->boolean('requires_authority_filing'),
                'requires_deliverable' => $request->boolean('requires_deliverable'),
                'is_active' => $request->boolean('is_active'),
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('portal.catalog.index', ['tab' => 'procedure-types'])
            ->with('ok', 'Trámite actualizado correctamente.');
    }

    public function storeRequirement(Request $request)
    {
        $tenantId = tenant_id();

        $data = $request->validate([
            'code' => [
                'required', 'string', 'max:60',
                Rule::unique('requirement_definitions', 'code')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'name' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string'],
            'reusable_level' => ['required', 'in:corporate,site,project,vehicle,none'],
            'file_required' => ['nullable', 'boolean'],
            'multiple_files' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::table('requirement_definitions')->insert([
            'tenant_id' => $tenantId,
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'reusable_level' => $data['reusable_level'],
            'file_required' => $request->boolean('file_required'),
            'multiple_files' => $request->boolean('multiple_files'),
            'is_active' => $request->boolean('is_active'),
            'created_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('portal.catalog.index', ['tab' => 'requirements'])
            ->with('ok', 'Requisito creado correctamente.');
    }

    public function updateRequirement(Request $request, int $requirement)
    {
        $tenantId = tenant_id();

        $row = DB::table('requirement_definitions')
            ->where('tenant_id', $tenantId)
            ->where('id', $requirement)
            ->first();

        abort_if(!$row, 404);

        $data = $request->validate([
            'code' => [
                'required', 'string', 'max:60',
                Rule::unique('requirement_definitions', 'code')
                    ->ignore($requirement)
                    ->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'name' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string'],
            'reusable_level' => ['required', 'in:corporate,site,project,vehicle,none'],
            'file_required' => ['nullable', 'boolean'],
            'multiple_files' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::table('requirement_definitions')
            ->where('tenant_id', $tenantId)
    ->where('id', $requirement)
            ->update([
                'code' => strtoupper(trim($data['code'])),
                'name' => trim($data['name']),
                'description' => $data['description'] ?? null,
                'reusable_level' => $data['reusable_level'],
                'file_required' => $request->boolean('file_required'),
                'multiple_files' => $request->boolean('multiple_files'),
                'is_active' => $request->boolean('is_active'),
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('portal.catalog.index', ['tab' => 'requirements'])
            ->with('ok', 'Requisito actualizado correctamente.');
    }

    public function syncProcedureProjectTypes(Request $request, int $procedureType)
    {
        $tenantId = tenant_id();

        $procedure = DB::table('procedure_types')
            ->where('tenant_id', $tenantId)
            ->where('id', $procedureType)
            ->first();

        abort_if(!$procedure, 404);

        $selectedIds = collect($request->input('project_type_ids', []))
            ->map(fn ($v) => (int) $v)
            ->filter()
            ->unique()
            ->values();

        if ($selectedIds->count()) {
            $validCount = DB::table('project_types')
                ->where('tenant_id', $tenantId)
                ->whereIn('id', $selectedIds->all())
                ->count();

            if ($validCount !== $selectedIds->count()) {
                return back()->withErrors([
                    'project_type_ids' => 'Hay tipos de proyecto no válidos.',
                ]);
            }
        }

        $sortOrders = $request->input('project_type_sort_orders', []);

        DB::transaction(function () use ($procedureType, $selectedIds, $sortOrders) {
            DB::table('project_type_procedure_types')
                ->where('procedure_type_id', $procedureType)
                ->delete();

            $defaultOrder = 10;

            foreach ($selectedIds as $id) {
                DB::table('project_type_procedure_types')->insert([
                    'project_type_id' => $id,
                    'procedure_type_id' => $procedureType,
                   'sort_order' => $this->normalizeSortOrder($sortOrders[$id] ?? null, $defaultOrder),
                    'is_required' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $defaultOrder += 10;
            }
        });

        return redirect()
            ->route('portal.catalog.index', ['tab' => 'flows', 'procedure_type_id' => $procedureType])
            ->with('ok', 'Categorías del trámite actualizadas correctamente.');
    }

public function syncProcedureRequirements(Request $request, int $procedureType)
{
    $tenantId = $this->tenantId();

    abort_if($tenantId <= 0, 500, 'No se resolvió el tenant actual en sesión.');

    $procedure = DB::table('procedure_types')
        ->where('id', $procedureType)
        ->where('tenant_id', $tenantId)
        ->first();

    abort_if(!$procedure, 404, 'El trámite no existe o no pertenece al tenant actual.');

    $data = $request->validate([
        'requirement_ids' => ['nullable', 'array'],
        'requirement_ids.*' => ['integer', 'exists:requirement_definitions,id'],
        'requirement_required_flags' => ['nullable', 'array'],
        'requirement_sort_orders' => ['nullable', 'array'],
        'requirement_sort_orders.*' => ['nullable', 'integer', 'min:1'],
    ]);

    $selectedIds = collect($data['requirement_ids'] ?? [])
        ->map(fn ($id) => (int) $id)
        ->unique()
        ->values();

    $requiredFlags = $request->input('requirement_required_flags', []);
    $sortOrders = $request->input('requirement_sort_orders', []);

    DB::transaction(function () use ($procedureType, $selectedIds, $requiredFlags, $sortOrders) {
        DB::table('procedure_type_requirements')
            ->where('procedure_type_id', $procedureType)
            ->delete();

        $rows = [];
        $now = now();

        foreach ($selectedIds as $index => $requirementId) {
            $rows[] = [
                'procedure_type_id' => $procedureType,
                'requirement_definition_id' => $requirementId,
                'is_required' => isset($requiredFlags[$requirementId]) ? 1 : 0,
                'sort_order' => max(1, (int) ($sortOrders[$requirementId] ?? (($index + 1) * 10))),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!empty($rows)) {
            DB::table('procedure_type_requirements')->insert($rows);
        }
    });

    return redirect()
        ->route('portal.catalog.index', [
            'tab' => 'flows',
            'procedure_type_id' => $procedureType,
        ])
        ->with('ok', 'Requisitos guardados correctamente.');
}

    public function storeStage(Request $request, int $procedureType)
    {
        $tenantId = tenant_id();

        $procedure = DB::table('procedure_types')
            ->where('tenant_id', $tenantId)
            ->where('id', $procedureType)
            ->first();

        abort_if(!$procedure, 404);

        if (!empty($data['reject_to_stage_key'])) {
    $exists = DB::table('procedure_type_stages')
        ->where('procedure_type_id', $procedureType)
        ->where('stage_key', $data['reject_to_stage_key'])
        ->exists();

    if (!$exists) {
        return back()->withErrors([
            'reject_to_stage_key' => 'La fase destino de rechazo no existe en este trámite.',
        ])->withInput();
    }
}


        $data = $request->validate([
            'stage_key' => [
                'required', 'string', 'max:60',
                Rule::unique('procedure_type_stages', 'stage_key')
                    ->where(fn ($q) => $q->where('procedure_type_id', $procedureType)),
            ],
            'name' => ['required', 'string', 'max:120'],
            'stage_type' => ['required', 'in:request,validation,payment,review,submission,publication,resolution,guarantee,public_upload,compliance,closure'],
           'responsible_role_id' => [
    'nullable',
    'integer',
    Rule::exists('tenant_roles', 'role_id')->where(function ($q) use ($tenantId) {
        $q->where('tenant_id', $tenantId)
          ->where('enabled', 1);
    }),
],
            'sort_order' => ['required', 'integer', 'min:1'],
            'sla_days' => ['nullable', 'integer', 'min:0'],
            'deadline_alert_days' => ['nullable', 'integer', 'min:0'],
            'reject_to_stage_key' => ['nullable', 'string', 'max:60'],
        ]);

        DB::table('procedure_type_stages')->insert([
            'procedure_type_id' => $procedureType,
            'stage_key' => trim($data['stage_key']),
            'name' => trim($data['name']),
            'stage_type' => $data['stage_type'],
            'responsible_role_id' => $data['responsible_role_id'] ?: null,
            'sla_days' => $data['sla_days'] !== null ? (int) $data['sla_days'] : null,
            'use_business_days' => $request->boolean('use_business_days'),
            'deadline_alert_days' => $data['deadline_alert_days'] !== null ? (int) $data['deadline_alert_days'] : null,
            'requires_attachment' => $request->boolean('requires_attachment'),
            'requires_user_reusable_docs' => $request->boolean('requires_user_reusable_docs'),
            'requires_pdf' => $request->boolean('requires_pdf'),
            'allows_comments' => $request->boolean('allows_comments'),
            'allows_rejection' => $request->boolean('allows_rejection'),
            'reject_to_stage_key' => $data['reject_to_stage_key'] ?: null,
            'auto_create_public_link' => $request->boolean('auto_create_public_link'),
            'sort_order' => (int) $data['sort_order'],
            'is_initial' => $request->boolean('is_initial'),
            'is_final' => $request->boolean('is_final'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('portal.catalog.index', ['tab' => 'flows', 'procedure_type_id' => $procedureType])
            ->with('ok', 'Fase agregada correctamente.');
    }
public function updateStage(Request $request, int $stage)
{
    $tenantId = $this->tenantId();

    abort_if($tenantId <= 0, 500, 'No se resolvió el tenant actual en sesión.');

    $row = DB::table('procedure_type_stages as s')
        ->join('procedure_types as pt', 'pt.id', '=', 's.procedure_type_id')
        ->where('pt.tenant_id', $tenantId)
        ->where('s.id', $stage)
        ->select('s.*')
        ->first();

    abort_if(!$row, 404, 'La fase no existe o no pertenece al tenant actual.');

    $data = $request->validate([
        'stage_key' => [
            'required',
            'string',
            'max:60',
            Rule::unique('procedure_type_stages', 'stage_key')
                ->ignore($stage)
                ->where(fn ($q) => $q->where('procedure_type_id', $row->procedure_type_id)),
        ],
        'name' => ['required', 'string', 'max:120'],
        'stage_type' => ['required', 'in:request,validation,payment,review,submission,publication,resolution,guarantee,public_upload,compliance,closure'],
        'responsible_role_id' => ['nullable', 'integer', 'exists:roles,id'],
        'sort_order' => ['required', 'integer', 'min:1'],
        'sla_days' => ['nullable', 'integer', 'min:0'],
        'deadline_alert_days' => ['nullable', 'integer', 'min:0'],
        'reject_to_stage_key' => ['nullable', 'string', 'max:60'],
    ]);

    DB::table('procedure_type_stages')
        ->where('id', $stage)
        ->update([
            'stage_key' => trim($data['stage_key']),
            'name' => trim($data['name']),
            'stage_type' => $data['stage_type'],
            'responsible_role_id' => !empty($data['responsible_role_id']) ? (int) $data['responsible_role_id'] : null,
            'sort_order' => (int) $data['sort_order'],
            'sla_days' => $data['sla_days'] !== null ? (int) $data['sla_days'] : null,
            'use_business_days' => $request->boolean('use_business_days'),
            'deadline_alert_days' => $data['deadline_alert_days'] !== null ? (int) $data['deadline_alert_days'] : null,
            'requires_attachment' => $request->boolean('requires_attachment'),
            'requires_user_reusable_docs' => $request->boolean('requires_user_reusable_docs'),
            'requires_pdf' => $request->boolean('requires_pdf'),
            'allows_comments' => $request->boolean('allows_comments'),
            'allows_rejection' => $request->boolean('allows_rejection'),
            'reject_to_stage_key' => !empty($data['reject_to_stage_key']) ? trim($data['reject_to_stage_key']) : null,
            'auto_create_public_link' => $request->boolean('auto_create_public_link'),
            'is_initial' => $request->boolean('is_initial'),
            'is_final' => $request->boolean('is_final'),
            'updated_at' => now(),
        ]);

    return redirect()
        ->route('portal.catalog.index', [
            'tab' => 'flows',
            'procedure_type_id' => $row->procedure_type_id,
        ])
        ->with('ok', 'Fase actualizada correctamente.');
}
   public function destroyStage(int $stage)
{
    $tenantId = $this->tenantId();

    $row = DB::table('procedure_type_stages as s')
        ->join('procedure_types as pt', 'pt.id', '=', 's.procedure_type_id')
        ->where('pt.tenant_id', $tenantId)
        ->where('s.id', $stage)
        ->select('s.id', 's.procedure_type_id')
        ->first();

    abort_if(!$row, 404);

    DB::transaction(function () use ($stage) {
        DB::table('procedure_type_stage_documents')
            ->where('procedure_type_stage_id', $stage)
            ->delete();

        DB::table('procedure_type_stages')
            ->where('id', $stage)
            ->delete();
    });

    return redirect()
        ->route('portal.catalog.index', [
            'tab' => 'flows',
            'procedure_type_id' => $row->procedure_type_id,
        ])
        ->with('ok', 'Fase eliminada correctamente.');
}

    public function storeStageDocument(Request $request, int $stage)
    {
        $tenantId = tenant_id();

        $stageRow = DB::table('procedure_type_stages as s')
            ->join('procedure_types as pt', 'pt.id', '=', 's.procedure_type_id')
            ->where('pt.tenant_id', $tenantId)
            ->where('s.id', $stage)
            ->select('s.id', 's.procedure_type_id')
            ->first();

        abort_if(!$stageRow, 404);

        $data = $request->validate([
            'document_key' => [
                'required', 'string', 'max:80',
                Rule::unique('procedure_type_stage_documents', 'document_key')
                    ->where(fn ($q) => $q->where('procedure_type_stage_id', $stage)),
            ],
            'name' => ['required', 'string', 'max:180'],
            'visibility' => ['required', 'in:internal,public_link'],
            'allowed_mime' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['required', 'integer', 'min:1'],
            'is_required' => ['nullable', 'boolean'],
        ]);

        DB::table('procedure_type_stage_documents')->insert([
            'procedure_type_stage_id' => $stage,
            'document_key' => strtoupper(trim($data['document_key'])),
            'name' => trim($data['name']),
            'is_required' => $request->boolean('is_required'),
            'visibility' => $data['visibility'],
            'allowed_mime' => $data['allowed_mime'] ?: 'application/pdf',
            'sort_order' => (int) $data['sort_order'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('portal.catalog.index', ['tab' => 'flows', 'procedure_type_id' => $stageRow->procedure_type_id])
            ->with('ok', 'Documento de fase agregado correctamente.');
    }

    public function destroyStageDocument(int $document)
    {
        $tenantId = tenant_id();

        $row = DB::table('procedure_type_stage_documents as d')
            ->join('procedure_type_stages as s', 's.id', '=', 'd.procedure_type_stage_id')
            ->join('procedure_types as pt', 'pt.id', '=', 's.procedure_type_id')
            ->where('pt.tenant_id', $tenantId)
            ->where('d.id', $document)
            ->select('d.id', 's.procedure_type_id')
            ->first();

        abort_if(!$row, 404);

        DB::table('procedure_type_stage_documents')
            ->where('id', $document)
            ->delete();

        return redirect()
            ->route('portal.catalog.index', ['tab' => 'flows', 'procedure_type_id' => $row->procedure_type_id])
            ->with('ok', 'Documento de fase eliminado correctamente.');
    }

public function syncProjectTypeProcedureTypes(Request $request, int $projectType)
{
    $tenantId = $this->tenantId();

    $project = DB::table('project_types')
        ->where('tenant_id', $tenantId)
        ->where('id', $projectType)
        ->first();

    abort_unless($project, 404);

    $selected = $request->input('procedure_type_ids', []);
    if (!is_array($selected)) {
        $selected = [];
    }

    $selected = array_values(array_unique(array_map('intval', $selected)));

    $validIds = DB::table('procedure_types')
        ->where('tenant_id', $tenantId)
        ->pluck('id')
        ->map(fn ($v) => (int) $v)
        ->toArray();

    $validMap = array_flip($validIds);

    $selected = array_values(array_filter($selected, fn ($id) => isset($validMap[$id])));

    DB::transaction(function () use ($projectType, $selected) {
        DB::table('project_type_procedure_types')
            ->where('project_type_id', $projectType)
            ->delete();

        if (empty($selected)) {
            return;
        }

        $rows = [];
        $sort = 10;

        foreach ($selected as $procedureTypeId) {
            $rows[] = [
                'project_type_id' => $projectType,
                'procedure_type_id' => $procedureTypeId,
                'sort_order' => $sort,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $sort += 10;
        }

        DB::table('project_type_procedure_types')->insert($rows);
    });

    return redirect()
        ->route('portal.catalog.index', [
            'tab' => 'project-types',
            'project_type_id' => $projectType,
        ])
        ->with('ok', 'Trámites ligados correctamente.');
}

    private function normalizeSortOrder($value, int $fallback = 10): int
{
    $n = (int) $value;
    return $n > 0 ? $n : $fallback;
}




}