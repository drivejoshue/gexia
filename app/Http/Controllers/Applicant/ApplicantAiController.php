<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Services\Ai\AiAssistantService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class ApplicantAiController extends Controller
{
    protected function tenantId(): int
    {
        $tenantId = (int) session('current_tenant_id');
        abort_if($tenantId <= 0, 500, 'No se pudo resolver el tenant actual.');
        return $tenantId;
    }

    public function index(AiAssistantService $ai)
    {
        $tenantId = $this->tenantId();
        $userId = (int) auth()->id();

        $settings = $ai->getSettings($tenantId);
        $usage = $ai->usage($tenantId);

        $isUnlimited = (int)($settings->daily_query_limit ?? 0) === 0
            && (int)($settings->monthly_query_limit ?? 0) === 0;


    

        $visibleProjectIds = $ai->resolveVisibleProjectIdsForApplicant($tenantId, $userId);
        $visibleProcedureIds = $ai->resolveVisibleProcedureIdsForApplicant($tenantId, $userId, $visibleProjectIds);


        

        $projects = DB::table('ai_projects_view')
            ->where('tenant_id', $tenantId)
            ->when(!empty($visibleProjectIds), fn ($q) => $q->whereIn('project_id', $visibleProjectIds), fn ($q) => $q->whereRaw('1=0'))
            ->orderByDesc('project_id')
            ->limit(80)
            ->get();

        $procedures = DB::table('ai_procedures_view')
            ->where('tenant_id', $tenantId)
            ->when(!empty($visibleProcedureIds), fn ($q) => $q->whereIn('procedure_id', $visibleProcedureIds), fn ($q) => $q->whereRaw('1=0'))
            ->orderByDesc('procedure_id')
            ->limit(120)
            ->get();

        $recentLogs = DB::table('ai_query_logs')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        return view('applicant.ai.index', [
            'settings' => $settings,
            'usage' => $usage,
            'projects' => $projects,
            'procedures' => $procedures,
            'recentLogs' => $recentLogs,
            'isUnlimited' => $isUnlimited,
            'dailyLimitLabel' => $isUnlimited ? 'Ilimitado' : (string)($settings->daily_query_limit ?? 0),
            'monthlyLimitLabel' => $isUnlimited ? 'Ilimitado' : (string)($settings->monthly_query_limit ?? 0),
            'aiPlanLabel' => $isUnlimited ? 'Premium' : 'Limitado',
        ]);
    }

    public function ask(Request $request, AiAssistantService $ai)
    {
        $data = $request->validate([
            'question'     => ['required', 'string', 'min:4', 'max:5000'],
            'mode'         => ['nullable', 'in:chat,reasoning'],
            'project_id'   => ['nullable', 'integer'],
            'procedure_id' => ['nullable', 'integer'],
        ]);

        $tenantId = $this->tenantId();
        $userId = (int) auth()->id();

        try {
            $result = $ai->askApplicant($tenantId, $userId, $data);

            $recentLog = DB::table('ai_query_logs')
                ->where('tenant_id', $tenantId)
                ->where('user_id', $userId)
                ->orderByDesc('id')
                ->select([
                    'id',
                    'question',
                    'status',
                    'response_preview',
                    'created_at',
                ])
                ->first();

            return response()->json([
                'ok' => true,
                'answer' => $result['answer'] ?? '',
                'model' => $result['model'] ?? null,
                'intent' => $result['intent'] ?? null,
                'sources' => $result['sources'] ?? [],
                'daily_used' => $result['daily_used'] ?? null,
                'monthly_used' => $result['monthly_used'] ?? null,
                'daily_limit_label' => $result['daily_limit_label'] ?? null,
                'monthly_limit_label' => $result['monthly_limit_label'] ?? null,
                'recent_log' => $recentLog,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->validator->errors()->first() ?: 'No se pudo completar la consulta.',
            ], 422);
        } catch (Throwable $e) {
            report($e);

            $message = trim((string) $e->getMessage());
            if ($message === '') {
                $message = 'No se pudo completar la consulta de IA.';
            }

            return response()->json([
                'ok' => false,
                'message' => $message,
            ], 422);
        }
    }
}