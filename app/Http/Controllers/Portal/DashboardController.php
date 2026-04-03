<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Procedure;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $tenantId = (int) session('current_tenant_id');

        $stats = [
            'total' => Procedure::where('tenant_id', $tenantId)->count(),

            'draft' => Procedure::where('tenant_id', $tenantId)
                ->where('status', 'draft')
                ->count(),

            'submitted' => Procedure::where('tenant_id', $tenantId)
                ->where('status', 'submitted')
                ->count(),

            'in_progress' => Procedure::where('tenant_id', $tenantId)
                ->whereIn('status', [
                    'requirements_review',
                    'needs_correction',
                    'ready_to_file',
                    'filed',
                    'in_progress',
                    'conditioned',
                ])->count(),

            'completed' => Procedure::where('tenant_id', $tenantId)
                ->whereIn('status', ['completed', 'closed'])
                ->count(),
        ];

        $catalog = [
            'project_types' => DB::table('project_types')
                ->where('tenant_id', $tenantId)
                ->count(),

            'procedure_types' => DB::table('procedure_types')
                ->where('tenant_id', $tenantId)
                ->where('is_active', 1)
                ->count(),

            'requirements' => DB::table('requirement_definitions')
                ->where('tenant_id', $tenantId)
                ->where('is_active', 1)
                ->count(),

            'configured_flows' => DB::table('procedure_types as pt')
                ->where('pt.tenant_id', $tenantId)
                ->whereExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('procedure_type_stages as s')
                        ->whereColumn('s.procedure_type_id', 'pt.id');
                })
                ->count(),

            'without_requirements' => DB::table('procedure_types as pt')
                ->where('pt.tenant_id', $tenantId)
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('procedure_type_requirements as ptr')
                        ->whereColumn('ptr.procedure_type_id', 'pt.id');
                })
                ->count(),

            'without_stages' => DB::table('procedure_types as pt')
                ->where('pt.tenant_id', $tenantId)
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('procedure_type_stages as s')
                        ->whereColumn('s.procedure_type_id', 'pt.id');
                })
                ->count(),
        ];

        $recentProcedures = Procedure::query()
            ->with(['type', 'site', 'requestedBy'])
            ->where('tenant_id', $tenantId)
            ->latest('id')
            ->limit(6)
            ->get();

        return view('portal.dashboard', compact('stats', 'catalog', 'recentProcedures'));
    }
}