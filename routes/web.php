<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PostLoginRedirectController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Portal\DashboardController as PortalDashboardController;
use App\Http\Controllers\Portal\TechnicalReviewController;
use App\Http\Controllers\Portal\ValidationController;
use App\Http\Controllers\SysAdmin\DashboardController as SysAdminDashboardController;
use Illuminate\Support\Facades\Route;

// OJO: si estas rutas ya existen en tu proyecto, también debes importar estos controladores:
use App\Http\Controllers\Portal\ProcedureController;
use App\Http\Controllers\Portal\CatalogController;
use App\Http\Controllers\Applicant\ProjectIntakeController;
use App\Http\Controllers\Applicant\ApplicantRequirementController;
use App\Http\Controllers\Portal\ManagerReusableDocumentController;
use App\Http\Controllers\Portal\BiologistReviewController;
use App\Http\Controllers\Portal\FilingAndPaymentController;
use App\Http\Controllers\Portal\PublicationsController;
use App\Http\Controllers\Portal\ResolutionUploadController;
use App\Http\Controllers\Portal\GuaranteePolicyController;
use App\Http\Controllers\Portal\WorksEvidenceController;
use App\Http\Controllers\Portal\ConditionalComplianceController;

use App\Http\Controllers\Portal\RegistryClosureController;
use App\Http\Controllers\Applicant\ApplicantAttachmentController;
use App\Http\Controllers\Portal\PortalAttachmentController;
use App\Http\Controllers\SysAdmin\DashboardController;
use App\Http\Controllers\SysAdmin\TenantController;


    use App\Http\Controllers\TenantAdmin\DashboardController as TenantDashboardController;
use App\Http\Controllers\TenantAdmin\SettingsController as TenantSettingsController;
use App\Http\Controllers\TenantAdmin\AiSettingsController;
use App\Http\Controllers\TenantAdmin\ExternalSourceController;
use App\Http\Controllers\Portal\TenantUserController;

use App\Http\Controllers\Portal\AiAssistantController;
use App\Http\Controllers\SysAdmin\TenantExternalDocumentController;
use App\Http\Controllers\PublicWorksEvidenceUploadController;


Route::get('/', LandingController::class)->name('landing');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/auth/redirect', PostLoginRedirectController::class)->name('auth.redirect');
    Route::post('/public/works-evidence/{token}/finish', [PublicWorksEvidenceUploadController::class, 'finish'])
    ->name('public.works-evidence.finish');
});



        Route::get('/public/works-evidence/{token}', [PublicWorksEvidenceUploadController::class, 'show'])
            ->name('public.works-evidence.show');

        Route::post('/public/works-evidence/{token}', [PublicWorksEvidenceUploadController::class, 'store'])
            ->name('public.works-evidence.store');



Route::middleware(['auth', 'platform.admin'])
    ->prefix('sysadmin')
    ->name('sysadmin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/tenants', [TenantController::class, 'index'])->name('tenants.index');
        Route::get('/tenants/create', [TenantController::class, 'create'])->name('tenants.create');
        Route::post('/tenants', [TenantController::class, 'store'])->name('tenants.store');

        Route::get('/tenants/{tenant}', [TenantController::class, 'show'])->name('tenants.show');
        Route::get('/tenants/{tenant}/edit', [TenantController::class, 'edit'])->name('tenants.edit');
        Route::post('/tenants/{tenant}/update', [TenantController::class, 'update'])->name('tenants.update');

        Route::post('/tenants/{tenant}/modules', [TenantController::class, 'updateModules'])
            ->name('tenants.modules.update');

        Route::post('/tenants/{tenant}/roles', [TenantController::class, 'updateRoles'])
            ->name('tenants.roles.update');


            Route::get('/tenants/{tenant}/users/create', [TenantUserController::class, 'create'])
    ->name('tenants.users.create');

Route::post('/tenants/{tenant}/users', [TenantUserController::class, 'store'])
    ->name('tenants.users.store');

Route::get('/tenants/{tenant}/users/{membership}/edit', [TenantUserController::class, 'edit'])
    ->name('tenants.users.edit');

Route::post('/tenants/{tenant}/users/{membership}/update', [TenantUserController::class, 'update'])
    ->name('tenants.users.update');



  Route::post('/tenants/{tenant}/ai-settings', [TenantController::class, 'updateAiSettings'])
            ->name('tenants.ai.update');


Route::post('/tenants/{tenant}/ai-sync-now', [\App\Http\Controllers\SysAdmin\TenantController::class, 'syncAiNow'])
    ->name('tenants.ai.sync');


    Route::get('/tenants/{tenant}/ai-documents/create', [TenantExternalDocumentController::class, 'create'])
    ->name('tenants.ai-documents.create');

Route::post('/tenants/{tenant}/ai-documents', [TenantExternalDocumentController::class, 'store'])
    ->name('tenants.ai-documents.store');

Route::get('/tenants/{tenant}/ai-documents', [TenantExternalDocumentController::class, 'index'])
    ->name('tenants.ai-documents.index');


    });





Route::middleware(['auth', 'portal.tenant'])
    ->prefix('portal')
    ->name('portal.')
    ->group(function () {
        Route::get('/', PortalDashboardController::class)->name('dashboard');

/*
|--------------------------------------------------------------------------
| Usuarios del tenant
|--------------------------------------------------------------------------
*/
Route::middleware('user.manage')->group(function () {
    Route::get('/users', [TenantUserController::class, 'index'])
        ->name('users.index');

    Route::get('/users/create', [TenantUserController::class, 'create'])
        ->name('users.create');

    Route::post('/users', [TenantUserController::class, 'store'])
        ->name('users.store');

    Route::get('/users/{membership}/edit', [TenantUserController::class, 'edit'])
        ->whereNumber('membership')
        ->name('users.edit');

    Route::post('/users/{membership}/update', [TenantUserController::class, 'update'])
        ->whereNumber('membership')
        ->name('users.update');
});


        /*
        |--------------------------------------------------------------------------
        | Operación / trámites
        |--------------------------------------------------------------------------
        */
        Route::get('/procedures', [ProcedureController::class, 'index'])
            ->name('procedures.index');

        Route::get('/procedures/create', [ProcedureController::class, 'create'])
            ->name('procedures.create');

        Route::post('/procedures', [ProcedureController::class, 'store'])
            ->name('procedures.store');

        Route::get('/procedures/{id}', [ProcedureController::class, 'show'])
            ->whereNumber('id')
            ->name('procedures.show');

        Route::get('/procedures/{id}/requirements', [ProcedureController::class, 'requirements'])
            ->whereNumber('id')
            ->name('procedures.requirements');

        /*
        |--------------------------------------------------------------------------
        | Adjuntos del portal (NUEVO PATRÓN ÚNICO)
        | Todas las vistas del gestor deben terminar usando estas rutas.
        |--------------------------------------------------------------------------
        */
        Route::get('/attachments/{attachment}/view', [PortalAttachmentController::class, 'view'])
            ->whereNumber('attachment')
            ->name('attachments.view');

        Route::get('/attachments/{attachment}/download', [PortalAttachmentController::class, 'download'])
            ->whereNumber('attachment')
            ->name('attachments.download');

        /*
        |--------------------------------------------------------------------------
        | Mis documentos reutilizables del gestor
        |--------------------------------------------------------------------------
        */
        Route::get('/mis-documentos-reutilizables', [ManagerReusableDocumentController::class, 'index'])
            ->name('manager-reusable.index');

        Route::post('/mis-documentos-reutilizables/{code}', [ManagerReusableDocumentController::class, 'store'])
            ->name('manager-reusable.store');

        /*
        |--------------------------------------------------------------------------
        | Catálogo / configuración
        |--------------------------------------------------------------------------
        */
  Route::middleware('catalog.manage')->group(function () {
            Route::get('/catalog', [CatalogController::class, 'index'])
                ->name('catalog.index');

            Route::post('/catalog/project-types', [CatalogController::class, 'storeProjectType'])
                ->name('catalog.project-types.store');

            Route::post('/catalog/project-types/{projectType}/update', [CatalogController::class, 'updateProjectType'])
                ->name('catalog.project-types.update');

            Route::post('/catalog/procedure-types', [CatalogController::class, 'storeProcedureType'])
                ->name('catalog.procedure-types.store');

            Route::post('/catalog/procedure-types/{procedureType}/update', [CatalogController::class, 'updateProcedureType'])
                ->name('catalog.procedure-types.update');

            Route::post('/catalog/requirements', [CatalogController::class, 'storeRequirement'])
                ->name('catalog.requirements.store');

            Route::post('/catalog/requirements/{requirement}/update', [CatalogController::class, 'updateRequirement'])
                ->name('catalog.requirements.update');

            Route::post('/catalog/project-types/{projectType}/procedure-types/sync', [CatalogController::class, 'syncProjectTypeProcedureTypes'])
                ->name('catalog.project-types.procedures.sync');

            Route::post('/catalog/procedure-types/{procedureType}/project-types/sync', [CatalogController::class, 'syncProcedureProjectTypes'])
                ->name('catalog.flows.project-types.sync');

            Route::post('/catalog/procedure-types/{procedureType}/requirements/sync', [CatalogController::class, 'syncProcedureRequirements'])
                ->name('catalog.flows.requirements.sync');

            Route::post('/catalog/procedure-types/{procedureType}/stages', [CatalogController::class, 'storeStage'])
                ->name('catalog.flows.stages.store');

            Route::post('/catalog/stages/{stage}/update', [CatalogController::class, 'updateStage'])
                ->name('catalog.flows.stages.update');

            Route::delete('/catalog/stages/{stage}', [CatalogController::class, 'destroyStage'])
                ->name('catalog.flows.stages.destroy');

            Route::post('/catalog/stages/{stage}/documents', [CatalogController::class, 'storeStageDocument'])
                ->name('catalog.flows.stage-documents.store');

            Route::delete('/catalog/stage-documents/{document}', [CatalogController::class, 'destroyStageDocument'])
                ->name('catalog.flows.stage-documents.destroy');
        });


        /*
        |--------------------------------------------------------------------------
        | Validación documental
        |--------------------------------------------------------------------------
        */
        Route::get('/validacion-documental', [ValidationController::class, 'index'])
            ->name('validation.index');

        Route::get('/validacion-documental/{procedure}', [ValidationController::class, 'show'])
            ->whereNumber('procedure')
            ->name('validation.show');

        Route::post('/validacion-documental/requirements/{procedureRequirement}/manager-upload', [ValidationController::class, 'uploadManagerReusable'])
            ->whereNumber('procedureRequirement')
            ->name('validation.manager-upload');

        Route::post('/validacion-documental/requirements/{procedureRequirement}/manager-attach', [ValidationController::class, 'attachManagerReusable'])
            ->whereNumber('procedureRequirement')
            ->name('validation.manager-attach');

        Route::post('/validacion-documental/requisitos/{requirement}/observe', [ValidationController::class, 'observeRequirement'])
            ->whereNumber('requirement')
            ->name('validation.requirements.observe');

        Route::post('/validacion-documental/requisitos/{requirement}/reject', [ValidationController::class, 'rejectRequirement'])
            ->whereNumber('requirement')
            ->name('validation.requirements.reject');

        Route::post('/validacion-documental/requisitos/{requirement}/approve', [ValidationController::class, 'approveRequirement'])
            ->whereNumber('requirement')
            ->name('validation.requirements.approve');

        Route::post('/validacion-documental/tramites/{procedure}/return', [ValidationController::class, 'returnProcedure'])
            ->whereNumber('procedure')
            ->name('validation.procedures.return');

        Route::post('/validacion-documental/tramites/{procedure}/approve', [ValidationController::class, 'approveValidation'])
            ->whereNumber('procedure')
            ->name('validation.procedures.approve');

        /*
        |--------------------------------------------------------------------------
        | LEGACY - Validación documental (NO USAR YA)
        | Mantener comentado temporalmente mientras migramos las vistas.
        |--------------------------------------------------------------------------
        */
        // Route::get('/validacion-documental/attachments/{attachment}/view', [ValidationController::class, 'viewAttachment'])
        //     ->whereNumber('attachment')
        //     ->name('validation.attachments.view');

        // Route::get('/validacion-documental/attachments/{attachment}/download', [ValidationController::class, 'downloadAttachment'])
        //     ->whereNumber('attachment')
        //     ->name('validation.attachments.download');

        // Route::get('/validacion-documental/{procedure}', [ValidationController::class, 'show'])
        //     ->whereNumber('procedure')
        //     ->name('validation.show');

        /*
        |--------------------------------------------------------------------------
        | Revisión biológica
        |--------------------------------------------------------------------------
        */
        Route::get('/biologist', [BiologistReviewController::class, 'index'])
            ->name('biologist.index');

        Route::get('/biologist/{procedure}', [BiologistReviewController::class, 'show'])
            ->whereNumber('procedure')
            ->name('biologist.show');

        Route::post('/biologist/{procedure}/payments', [BiologistReviewController::class, 'storePayment'])
            ->whereNumber('procedure')
            ->name('biologist.payments.store');

        Route::post('/biologist/{procedure}/dictamen', [BiologistReviewController::class, 'uploadDictamen'])
            ->whereNumber('procedure')
            ->name('biologist.dictamen.upload');

        Route::post('/biologist/{procedure}/approve', [BiologistReviewController::class, 'approve'])
            ->whereNumber('procedure')
            ->name('biologist.approve');

        Route::post('/biologist/{procedure}/reject', [BiologistReviewController::class, 'reject'])
            ->whereNumber('procedure')
            ->name('biologist.reject');

        Route::post('/biologist/{procedure}/documents', [BiologistReviewController::class, 'uploadSupportDocument'])
            ->whereNumber('procedure')
            ->name('biologist.documents.upload');

        /*
        |--------------------------------------------------------------------------
        | Filing and payment
        |--------------------------------------------------------------------------
        */
        Route::get('/filing-and-payment', [FilingAndPaymentController::class, 'index'])
            ->name('filing-and-payment.index');

        Route::get('/procedures/{procedure}/filing-and-payment', [FilingAndPaymentController::class, 'show'])
            ->whereNumber('procedure')
            ->name('procedures.filing-and-payment.show');

        Route::post('/procedures/{procedure}/filing-and-payment/biologist-invoice', [FilingAndPaymentController::class, 'saveBiologistInvoice'])
            ->whereNumber('procedure')
            ->name('procedures.filing-and-payment.biologist-invoice.save');

        Route::post('/procedures/{procedure}/filing-and-payment/document', [FilingAndPaymentController::class, 'uploadStageDocument'])
            ->whereNumber('procedure')
            ->name('procedures.filing-and-payment.document.upload');

        Route::post('/procedures/{procedure}/filing-and-payment/complete', [FilingAndPaymentController::class, 'complete'])
            ->whereNumber('procedure')
            ->name('procedures.filing-and-payment.complete');

        /*
        |--------------------------------------------------------------------------
        | LEGACY - Filing and payment (NO USAR YA)
        | Reemplazar en vistas por portal.attachments.view / download.
        |--------------------------------------------------------------------------
        */
        // Route::get('/procedures/{procedure}/filing-and-payment/document/{attachment}/view', [FilingAndPaymentController::class, 'viewDocument'])
        //     ->whereNumber('procedure')
        //     ->whereNumber('attachment')
        //     ->name('procedures.filing-and-payment.document.view');

        /*
        |--------------------------------------------------------------------------
        | Publications
        |--------------------------------------------------------------------------
        */
        Route::get('/publications', [PublicationsController::class, 'index'])
            ->name('publications.index');

        Route::get('/procedures/{procedure}/publications', [PublicationsController::class, 'show'])
            ->whereNumber('procedure')
            ->name('procedures.publications.show');

Route::post('/procedures/{procedure}/publications/document/{documentKey}', [PublicationsController::class, 'uploadDocument'])
    ->whereNumber('procedure')
    ->name('procedures.publications.document.upload');

        Route::post('/procedures/{procedure}/publications/complete', [PublicationsController::class, 'complete'])
            ->whereNumber('procedure')
            ->name('procedures.publications.complete');

        /*
        |--------------------------------------------------------------------------
        | LEGACY - Publications (NO USAR YA)
        |--------------------------------------------------------------------------
        */
        // Route::get('/procedures/{procedure}/publications/document/{documentKey}/view', [PublicationsController::class, 'viewDocument'])
        //     ->whereNumber('procedure')
        //     ->name('procedures.publications.document.view');

        /*
        |--------------------------------------------------------------------------
        | Resolution upload
        |--------------------------------------------------------------------------
        */
        Route::get('/resolution', [ResolutionUploadController::class, 'index'])
            ->name('resolution.index');

        Route::get('/procedures/{procedure}/resolution', [ResolutionUploadController::class, 'show'])
            ->whereNumber('procedure')
            ->name('procedures.resolution.show');

        Route::post('/procedures/{procedure}/resolution/document/{documentKey}', [ResolutionUploadController::class, 'uploadDocument'])
            ->whereNumber('procedure')
            ->name('procedures.resolution.document.upload');

        Route::post('/procedures/{procedure}/resolution/complete', [ResolutionUploadController::class, 'complete'])
            ->whereNumber('procedure')
            ->name('procedures.resolution.complete');

        /*
        |--------------------------------------------------------------------------
        | LEGACY - Resolution upload (NO USAR YA)
        |--------------------------------------------------------------------------
        */
        // Route::get('/procedures/{procedure}/resolution/document/{documentKey}/view', [ResolutionUploadController::class, 'viewDocument'])
        //     ->whereNumber('procedure')
        //     ->name('procedures.resolution.document.view');

        /*
        |--------------------------------------------------------------------------
        | Guarantee policy
        |--------------------------------------------------------------------------
        */
        Route::get('/guarantee-policy', [GuaranteePolicyController::class, 'index'])
            ->name('guarantee-policy.index');

        Route::get('/procedures/{procedure}/guarantee-policy', [GuaranteePolicyController::class, 'show'])
            ->whereNumber('procedure')
            ->name('procedures.guarantee-policy.show');

        Route::post('/procedures/{procedure}/guarantee-policy/document/{documentKey}', [GuaranteePolicyController::class, 'uploadDocument'])
            ->whereNumber('procedure')
            ->name('procedures.guarantee-policy.document.upload');

        Route::post('/procedures/{procedure}/guarantee-policy/complete', [GuaranteePolicyController::class, 'complete'])
            ->whereNumber('procedure')
            ->name('procedures.guarantee-policy.complete');

        /*
        |--------------------------------------------------------------------------
        | LEGACY - Guarantee policy (NO USAR YA)
        |--------------------------------------------------------------------------
        */
        // Route::get('/procedures/{procedure}/guarantee-policy/document/{documentKey}/view', [GuaranteePolicyController::class, 'viewDocument'])
        //     ->whereNumber('procedure')
        //     ->name('procedures.guarantee-policy.document.view');

        /*
        |--------------------------------------------------------------------------
        | Works evidence
        |--------------------------------------------------------------------------
        */
        Route::get('/works-evidence', [WorksEvidenceController::class, 'index'])
            ->name('works-evidence.index');

        Route::get('/procedures/{procedure}/works-evidence', [WorksEvidenceController::class, 'show'])
            ->whereNumber('procedure')
            ->name('procedures.works-evidence.show');

        Route::post('/procedures/{procedure}/works-evidence/document/{documentKey}', [WorksEvidenceController::class, 'uploadDocument'])
            ->whereNumber('procedure')
            ->name('procedures.works-evidence.document.upload');

        Route::post('/procedures/{procedure}/works-evidence/complete', [WorksEvidenceController::class, 'complete'])
            ->whereNumber('procedure')
            ->name('procedures.works-evidence.complete'); 



        /*
        |--------------------------------------------------------------------------
        | LEGACY - Works evidence (NO USAR YA)
        |--------------------------------------------------------------------------
        */
        // Route::get('/procedures/{procedure}/works-evidence/document/{documentKey}/view', [WorksEvidenceController::class, 'viewDocument'])
        //     ->whereNumber('procedure')
        //     ->name('procedures.works-evidence.document.view');

        /*
        |--------------------------------------------------------------------------
        | Conditional compliance
        |--------------------------------------------------------------------------
        */
        Route::get('/conditional-compliance', [ConditionalComplianceController::class, 'index'])
            ->name('conditional-compliance.index');

        Route::get('/procedures/{procedure}/conditional-compliance', [ConditionalComplianceController::class, 'show'])
            ->whereNumber('procedure')
            ->name('procedures.conditional-compliance.show');

        Route::post('/procedures/{procedure}/conditional-compliance/document/{documentKey}', [ConditionalComplianceController::class, 'uploadDocument'])
            ->whereNumber('procedure')
            ->name('procedures.conditional-compliance.document.upload');

        Route::post('/procedures/{procedure}/conditional-compliance/complete', [ConditionalComplianceController::class, 'complete'])
            ->whereNumber('procedure')
            ->name('procedures.conditional-compliance.complete');

        /*
        |--------------------------------------------------------------------------
        | LEGACY - Conditional compliance (NO USAR YA)
        |--------------------------------------------------------------------------
        */
        // Route::get('/procedures/{procedure}/conditional-compliance/document/{documentKey}/view', [ConditionalComplianceController::class, 'viewDocument'])
        //     ->whereNumber('procedure')
        //     ->name('procedures.conditional-compliance.document.view');

        /*
        |--------------------------------------------------------------------------
        | Registry closure
        |--------------------------------------------------------------------------
        */
        Route::get('/registry-closure', [RegistryClosureController::class, 'index'])
            ->name('registry-closure.index');

        Route::get('/procedures/{procedure}/registry-closure', [RegistryClosureController::class, 'show'])
            ->whereNumber('procedure')
            ->name('procedures.registry-closure.show');

        Route::post('/procedures/{procedure}/registry-closure/positive', [RegistryClosureController::class, 'closePositive'])
            ->whereNumber('procedure')
            ->name('procedures.registry-closure.positive');

        Route::post('/procedures/{procedure}/registry-closure/negative', [RegistryClosureController::class, 'returnToWorksEvidence'])
            ->whereNumber('procedure')
            ->name('procedures.registry-closure.negative');

        Route::get('/procedures/{procedure}/record', [RegistryClosureController::class, 'record'])
            ->whereNumber('procedure')
            ->name('procedures.record.show');





         Route::get('/procedures/{procedure}/record', [RegistryClosureController::class, 'record'])
    ->whereNumber('procedure')
    ->name('procedures.record');

Route::get('/procedures/{procedure}/record/print', [RegistryClosureController::class, 'printRecord'])
    ->whereNumber('procedure')
    ->name('procedures.record.print');

Route::get('/procedures/{procedure}/record/download', [RegistryClosureController::class, 'downloadRecordZip'])
    ->whereNumber('procedure')
    ->name('procedures.record.download');



   Route::get('/ai', [\App\Http\Controllers\Portal\AiAssistantController::class, 'index'])
    ->name('ai.index');

Route::post('/ai/ask', [\App\Http\Controllers\Portal\AiAssistantController::class, 'ask'])
    ->name('ai.ask');


    });


Route::prefix('solicitante')
    ->name('applicant.')
    ->middleware(['auth', 'portal.tenant'])
    ->group(function () {

        Route::get('/tramites', [ProjectIntakeController::class, 'index'])
            ->name('procedures.index');

        Route::get('/mis-tramites', [ProjectIntakeController::class, 'myProcedures'])
            ->name('procedures.mine');

        Route::get('/mis-tramites/{procedure}', [ProjectIntakeController::class, 'showProcedure'])
            ->name('procedures.show');

        Route::get('/proyectos/create', [ProjectIntakeController::class, 'create'])
            ->name('projects.create');



Route::get('/proyectos/ligar-operacion', [ProjectIntakeController::class, 'createLinkedOperation'])
    ->name('projects.link-operation.create');

Route::post('/proyectos/ligar-operacion', [ProjectIntakeController::class, 'storeLinkedOperation'])
    ->name('projects.link-operation.store');


    

        Route::post('/proyectos', [ProjectIntakeController::class, 'store'])
            ->name('projects.store');

        Route::get('/proyectos', [ProjectIntakeController::class, 'projectsIndex'])
            ->name('projects.index');

        Route::get('/proyectos/{project}/requisitos', [ProjectIntakeController::class, 'requirements'])
            ->name('projects.requirements');

        Route::post('/procedures/{procedure}/submit', [ProjectIntakeController::class, 'submitProcedure'])
            ->name('procedures.submit');

        Route::post('/mis-tramites/{procedure}/resubmit', [ProjectIntakeController::class, 'resubmit'])
            ->name('procedures.resubmit');

        Route::get('/procedures/in-progress', [ProjectIntakeController::class, 'inProgress'])
            ->name('procedures.in_progress');

        Route::post('/requirements/{requirement}/upload', [ApplicantRequirementController::class, 'store'])
            ->name('requirements.upload');

        Route::post('/requirements/{requirement}/reuse-project-document', [ApplicantRequirementController::class, 'reuseProjectDocument'])
            ->name('requirements.reuse');

        // SOLO si todavía quieres mantener visor de requisitos simples
       Route::get('/attachments/{attachment}/view', [ApplicantAttachmentController::class, 'view'])
        ->name('attachments.view');

        Route::get('/attachments/{attachment}/download', [ApplicantAttachmentController::class, 'download'])
            ->name('attachments.download');

     


            Route::get('/procedures/{procedure}/record', [ProjectIntakeController::class, 'record'])
    ->whereNumber('procedure')
    ->name('procedures.record');

Route::get('/procedures/{procedure}/record/print', [ProjectIntakeController::class, 'printRecord'])
    ->whereNumber('procedure')
    ->name('procedures.record.print');

    Route::get('/procedures/{procedure}/record/download', [ProjectIntakeController::class, 'downloadRecordZip'])
    ->whereNumber('procedure')
    ->name('procedures.record.download');



    /////AI MODULE 


        Route::get('/ai', [\App\Http\Controllers\Applicant\ApplicantAiController::class, 'index'])->name('ai.index');
        Route::post('/ai/ask', [\App\Http\Controllers\Applicant\ApplicantAiController::class, 'ask'])->name('ai.ask');
   

    });

