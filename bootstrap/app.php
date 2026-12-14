<?php

use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\EnsureActiveSubscription;
use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureTenantUser;
use App\Http\Middleware\ResolveCompanyContext;
use App\Http\Middleware\ResolveDomain;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            ResolveDomain::class,
        ]);

        $middleware->prependToPriorityList(
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            ResolveCompanyContext::class
        );
        $middleware->prependToPriorityList(
            ResolveCompanyContext::class,
            EnsureTenantUser::class
        );
        $middleware->prependToPriorityList(
            EnsureTenantUser::class,
            ResolveDomain::class
        );

        $middleware->alias([
            'super.admin' => EnsureSuperAdmin::class,
            'tenant.user' => EnsureTenantUser::class,
            'company.context' => ResolveCompanyContext::class,
            'permission' => CheckPermission::class,
            'subscription.active' => EnsureActiveSubscription::class,
            'module' => EnsureModuleEnabled::class,
        ]);

        $middleware->redirectUsersTo(function (Request $request): string {
            $user = $request->user();

            if ($user && $user->isSuperAdmin()) {
                return route('admin.dashboard', absolute: false);
            }

            return route('company.dashboard', absolute: false);
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
