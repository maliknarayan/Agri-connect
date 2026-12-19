<?php

use App\Http\Controllers\Admin\AdminActivityLogController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminFarmerController;
use App\Http\Controllers\Admin\AdminProduceController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\FarmController;
use App\Http\Controllers\FarmerController;
use App\Http\Controllers\FarmerProduceController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProduceController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:api')->group(function (): void {
    /*
    |--------------------------------------------------------------------------
    | Public: authentication
    |--------------------------------------------------------------------------
    */
    Route::middleware('throttle:auth')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    });

    /*
    |--------------------------------------------------------------------------
    | Public: location master data
    |--------------------------------------------------------------------------
    */
    Route::prefix('locations')->group(function (): void {
        Route::get('/states', [LocationController::class, 'states']);
        Route::get('/states/{state}/districts', [LocationController::class, 'districts']);
        Route::get('/districts/{district}/talukas', [LocationController::class, 'talukas']);
        Route::get('/talukas/{taluka}/villages', [LocationController::class, 'villages']);
    });

    /*
    |--------------------------------------------------------------------------
    | Public: approved farmer directory
    |--------------------------------------------------------------------------
    */
    Route::get('/farmers', [FarmerController::class, 'index']);
    Route::get('/farmers/{farmer}', [FarmerController::class, 'show']);

    /*
    |--------------------------------------------------------------------------
    | Public: produce marketplace
    |--------------------------------------------------------------------------
    */
    Route::get('/categories', [ProduceController::class, 'categories']);
    Route::get('/produce', [ProduceController::class, 'index']);
    Route::get('/produce/{produce}', [ProduceController::class, 'show']);

    /*
    |--------------------------------------------------------------------------
    | Authenticated users
    |--------------------------------------------------------------------------
    */
    Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
        Route::get('/user', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/profile', [ProfileController::class, 'show']);
        Route::match(['put', 'patch'], '/profile', [ProfileController::class, 'updateAccount']);
        Route::put('/profile/password', [ProfileController::class, 'updatePassword']);

        Route::put('/farmer/profile', [ProfileController::class, 'updateFarmerProfile'])
            ->middleware('role:farmer');
        Route::put('/buyer/profile', [ProfileController::class, 'updateBuyerProfile'])
            ->middleware('role:buyer');

        Route::middleware('role:farmer')->group(function (): void {
            Route::apiResource('farms', FarmController::class);
            Route::apiResource('farmer/produce', FarmerProduceController::class)
                ->parameters(['farmer/produce' => 'produce'])
                ->except(['show'])
                ->middleware('permission:produce.manage');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Admin (permission-based RBAC)
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')
        ->middleware(['auth:sanctum', 'active'])
        ->group(function (): void {
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])
                ->middleware('permission:reports.view');

            Route::get('/roles', [AdminUserController::class, 'roles'])
                ->middleware('permission:users.view');

            Route::get('/users', [AdminUserController::class, 'index'])
                ->middleware('permission:users.view');
            Route::put('/users/{user}/status', [AdminUserController::class, 'updateStatus'])
                ->middleware('permission:users.manage');

            Route::get('/farmers', [AdminFarmerController::class, 'index'])
                ->middleware('permission:farmers.review');
            Route::get('/farmers/pending', [AdminFarmerController::class, 'pending'])
                ->middleware('permission:farmers.review');
            Route::put('/farmers/{farmer}/approve', [AdminFarmerController::class, 'approve'])
                ->middleware('permission:farmers.review');
            Route::put('/farmers/{farmer}/reject', [AdminFarmerController::class, 'reject'])
                ->middleware('permission:farmers.review');

            Route::get('/produce', [AdminProduceController::class, 'index'])
                ->middleware('permission:produce.review');
            Route::put('/produce/{produce}/approve', [AdminProduceController::class, 'approve'])
                ->middleware('permission:produce.review');
            Route::put('/produce/{produce}/reject', [AdminProduceController::class, 'reject'])
                ->middleware('permission:produce.review');

            Route::get('/activity-logs', [AdminActivityLogController::class, 'index'])
                ->middleware('permission:users.view');
        });
});
