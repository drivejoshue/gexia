<?php

namespace App\Http\Controllers\SysAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'tenants' => DB::table('tenants')->count(),
            'active_tenants' => DB::table('tenants')->where('status', 'active')->count(),
            'users' => DB::table('users')->count(),
            'projects' => DB::table('projects')->count(),
            'procedures' => DB::table('procedures')->count(),
            'ai_queries' => DB::table('ai_query_logs')->count(),
            'external_sources' => DB::table('tenant_external_sources')->count(),
            'external_documents' => DB::table('external_documents')->count(),
        ];

        $tenants = DB::table('sysadmin_tenants_overview_view')
            ->orderBy('tenant_name')
            ->get();

        $sources = DB::table('sysadmin_external_sources_view')
            ->orderByDesc('source_id')
            ->limit(10)
            ->get();

        return view('sysadmin.dashboard', compact('stats', 'tenants', 'sources'));
    }
}