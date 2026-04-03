<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Ai\AiAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;
use Illuminate\Support\Str;

class AiAssistantController extends Controller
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

        $settings = $ai->getSettings($tenantId);
        $usage = $ai->usage($tenantId);

        $isUnlimited = (int)($settings->daily_query_limit ?? 0) === 0
            && (int)($settings->monthly_query_limit ?? 0) === 0;

        $projects = DB::table('ai_projects_view')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('project_id')
            ->limit(80)
            ->get();

        $procedures = DB::table('ai_procedures_view')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('procedure_id')
            ->limit(120)
            ->get();

        $recentLogs = DB::table('ai_query_logs')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        return view('portal.ai.index', [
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

public function ask(Request $request, AiAssistantService $ai): JsonResponse
{
    $data = $request->validate([
        'question'     => ['required', 'string', 'min:4', 'max:5000'],
        'mode'         => ['nullable', 'in:chat,reasoning'],
        'project_id'   => ['nullable', 'integer'],
        'procedure_id' => ['nullable', 'integer'],
    ]);

    $tenantId = $this->tenantId();
    $userId = auth()->id();

    try {
        $result = $ai->ask($tenantId, $userId, $data);

        $recentLog = DB::table('ai_query_logs')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->select([
                'id',
                'question',
                'status',
                'model_used',
                'response_preview',
                'created_at',
            ])
            ->first();

        return response()->json([
            'ok' => true,
            'answer' => $result['answer'],
            'model' => $result['model'],
            'intent' => $result['intent'],
            'sources' => $result['sources'],
            'daily_used' => $result['daily_used'],
            'monthly_used' => $result['monthly_used'],
            'daily_limit' => $result['daily_limit'],
            'monthly_limit' => $result['monthly_limit'],
            'daily_limit_label' => $result['daily_limit_label'],
            'monthly_limit_label' => $result['monthly_limit_label'],
            'is_unlimited' => $result['is_unlimited'],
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
        if ($message === '' || str_contains(Str::lower($message), 'server error')) {
            $message = 'No se pudo completar la consulta de IA.';
        }

        return response()->json([
            'ok' => false,
            'message' => $message,
        ], 422);
    }
}
}