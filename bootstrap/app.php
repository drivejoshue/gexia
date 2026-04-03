<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use App\Http\Middleware\EnsureSysAdmin;
use App\Http\Middleware\SetPortalTenant;
use App\Http\Middleware\ResolveTenantFromMembership;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
   ->withMiddleware(function ($middleware) {
    $middleware->alias([
        'sysadmin'      => EnsureSysAdmin::class,
        'portal.tenant' => ResolveTenantFromMembership::class,
         'platform.admin' => \App\Http\Middleware\EnsurePlatformAdmin::class,
            'catalog.manage' => \App\Http\Middleware\EnsureCatalogManager::class,
            'user.manage' => \App\Http\Middleware\EnsureTenantUserManager::class,

    ]);
})
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
