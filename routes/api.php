<?php

use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'tenant.user', 'subscription.active'])
    ->prefix('tenant')
    ->group(function () {
        Route::get('/profile', function (TenantContext $context) {
            $tenant = $context->getTenant();

            return response()->json([
                'id' => $tenant->id,
                'uuid' => $tenant->uuid,
                'name' => $tenant->name,
                'code' => $tenant->code,
                'status' => $tenant->status,
            ]);
        });
    });
