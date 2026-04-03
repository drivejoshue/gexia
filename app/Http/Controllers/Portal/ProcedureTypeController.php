<?php

namespace App\Http\Controllers\Portal\Catalog;

use App\Http\Controllers\Controller;
use App\Models\ProcedureType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProcedureTypeController extends Controller
{
    private function tenantId(): int
    {
        return (int) session('current_tenant_id');
    }

    public function index()
    {
        $items = ProcedureType::query()
            ->where('tenant_id', $this->tenantId())
            ->orderBy('name')
            ->paginate(20);

        return view('portal.catalog.procedures.index', compact('items'));
    }

    public function requirements($id)
    {
        $procedureType = ProcedureType::query()
            ->where('tenant_id', $this->tenantId())
            ->findOrFail($id);

        $requirements = DB::table('requirement_definitions')
            ->where('tenant_id', $this->tenantId())
            ->where('is_active', 1)
            ->orderBy('name')
            ->get();

        $selectedIds = DB::table('procedure_type_requirements as ptr')
            ->join('requirement_definitions as rd', 'rd.id', '=', 'ptr.requirement_definition_id')
            ->where('ptr.procedure_type_id', $procedureType->id)
            ->where('rd.tenant_id', $this->tenantId())
            ->pluck('ptr.requirement_definition_id')
            ->map(fn ($v) => (int) $v)
            ->toArray();

        return view('portal.catalog.procedures.requirements', compact(
            'procedureType',
            'requirements',
            'selectedIds'
        ));
    }

    public function saveRequirements(Request $request, $id)
    {
        $procedureType = ProcedureType::query()
            ->where('tenant_id', $this->tenantId())
            ->findOrFail($id);

        $selected = $request->input('requirements', []);
        if (!is_array($selected)) {
            $selected = [];
        }

        $selected = array_values(array_unique(array_map('intval', $selected)));

        $validIds = DB::table('requirement_definitions')
            ->where('tenant_id', $this->tenantId())
            ->pluck('id')
            ->map(fn ($v) => (int) $v)
            ->toArray();

        $validMap = array_flip($validIds);

        $selected = array_values(array_filter(
            $selected,
            fn ($rid) => isset($validMap[$rid])
        ));

        DB::transaction(function () use ($procedureType, $selected) {
            DB::table('procedure_type_requirements')
                ->where('procedure_type_id', $procedureType->id)
                ->delete();

            if (empty($selected)) {
                return;
            }

            $rows = [];
            $sort = 1;

            foreach ($selected as $rid) {
                $rows[] = [
                    'procedure_type_id'         => $procedureType->id,
                    'requirement_definition_id' => $rid,
                    'is_required'               => 1,
                    'sort_order'                => $sort++,
                    'created_at'                => now(),
                    'updated_at'                => now(),
                ];
            }

            DB::table('procedure_type_requirements')->insert($rows);
        });

        return redirect()
            ->route('portal.catalog.procedures.requirements', $procedureType->id)
            ->with('ok', 'Requisitos guardados correctamente.');
    }
}