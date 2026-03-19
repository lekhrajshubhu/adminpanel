<?php

use Illuminate\Support\Facades\Route;
use Systha\adminpanel\Http\Controllers\Api\Admin\AdminCategoryController;
use Systha\adminpanel\Http\Controllers\Api\Admin\AdminPanelAuthController;
use Systha\adminpanel\Http\Controllers\Api\Admin\AdminQuestionController;
use Systha\adminpanel\Http\Controllers\Api\Admin\AdminServiceGroupController;
use Systha\adminpanel\Http\Controllers\Api\Admin\AdminServiceItemController;
use Systha\adminpanel\Http\Controllers\Api\Admin\TenantManagementController;
use Systha\adminpanel\Http\Controllers\Api\Admin\SvcAdminController;
use Systha\adminpanel\Http\Controllers\Api\Admin\SvcQuestionFlowController;
use Systha\adminpanel\Http\Middleware\AdminPanelJwtAuth;

/*
|--------------------------------------------------------------------------
| Admin Panel API Routes
|--------------------------------------------------------------------------
*/
Route::middleware('api')->prefix('api/v1/admin')->group(function (): void {
    Route::post('/auth/login', [AdminPanelAuthController::class, 'login']);

    Route::middleware(AdminPanelJwtAuth::class)->group(function (): void {
        Route::get('/auth/me', [AdminPanelAuthController::class, 'me']);
        Route::post('/auth/logout', [AdminPanelAuthController::class, 'logout']);

        Route::get('/overview', [SvcAdminController::class, 'overview']);
        Route::get('/catalog', [SvcAdminController::class, 'catalog']);
        Route::get('/service-items/{serviceItem:slug}/requests', [SvcAdminController::class, 'requests']);

        Route::get('/tenants', [TenantManagementController::class, 'index']);
        Route::get('/tenants/{tenant}', [TenantManagementController::class, 'show']);
        Route::get('/tenants/{tenant}/services', [TenantManagementController::class, 'services']);

        Route::prefix('/operations')->group(function (): void {
            Route::get('/service-filters', [AdminServiceGroupController::class, 'filters']);
            Route::get('/service-categories', [AdminCategoryController::class, 'index']);
            Route::get('/service-categories/{serviceCategory}', [AdminCategoryController::class, 'show']);
            Route::get('/service-groups', [AdminServiceGroupController::class, 'index']);
            Route::get('/service-groups/{serviceGroup}', [AdminServiceGroupController::class, 'show']);
            Route::post('/service-groups/{serviceGroup}/questions', [AdminServiceGroupController::class, 'upsertQuestion']);
            Route::patch('/service-groups/{serviceGroup}/questions/{question}', [AdminServiceGroupController::class, 'updateQuestion']);
            Route::delete('/service-groups/{serviceGroup}/questions/{question}', [AdminServiceGroupController::class, 'deleteQuestion']);
            Route::get('/services', [AdminServiceItemController::class, 'index']);
            Route::get('/services/{serviceItem}', [AdminServiceItemController::class, 'show']);
            Route::get('/services/{serviceItem}/overview', [AdminServiceItemController::class, 'overview']);
            Route::get('/services/{serviceItem}/questions', [AdminServiceItemController::class, 'questions']);
            Route::get('/services/{serviceItem}/tenants', [AdminServiceItemController::class, 'tenants']);
            Route::post('/services/{serviceItem}/questions', [AdminServiceItemController::class, 'upsertQuestion']);
            Route::patch('/services/{serviceItem}/questions/{question}', [AdminServiceItemController::class, 'updateQuestion']);
            Route::delete('/services/{serviceItem}/questions/{question}', [AdminServiceItemController::class, 'deleteQuestion']);
            Route::get('/questions', [AdminQuestionController::class, 'index']);
        });
    });

    Route::get('/service-items/{serviceItem:slug}/questions', [SvcQuestionFlowController::class, 'show']);
});
