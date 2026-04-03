<?php

namespace App\Providers;

use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class, function () {
            return new TenantContext();
        });
    }

    public function boot(): void
    {
        View::composer('layouts.applicant', function ($view) {
            $tenantId = (int) session('current_tenant_id');

            $applicantAiEnabled = false;

            if ($tenantId > 0) {
                $row = DB::table('tenant_ai_settings')
                    ->where('tenant_id', $tenantId)
                    ->first();

                $applicantAiEnabled = (bool) ($row->enabled ?? false);
            }

            $view->with('applicantAiEnabled', $applicantAiEnabled);
        });
    }
}