<?php

use App\Http\Controllers\Admin\AdminActivityLogController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminEquipmentController;
use App\Http\Controllers\Admin\AdminFarmerController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminProduceController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Buyer\CartController as BuyerCartController;
use App\Http\Controllers\Buyer\OrderController as BuyerOrderController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\EquipmentOwnerBookingController;
use App\Http\Controllers\EquipmentOwnerListingController;
use App\Http\Controllers\FarmController;
use App\Http\Controllers\FarmerController;
use App\Http\Controllers\Farmer\OrderController as FarmerOrderController;
use App\Http\Controllers\FarmerProduceController;
use App\Http\Controllers\FarmerRentalController;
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
    | Public: equipment rental catalog
    |--------------------------------------------------------------------------
    */
    Route::get('/equipment/categories', [EquipmentController::class, 'categories']);
    Route::get('/equipment', [EquipmentController::class, 'index']);
    Route::get('/equipment/{equipment}', [EquipmentController::class, 'show']);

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
        Route::put('/equipment-owner/profile', [ProfileController::class, 'updateEquipmentOwnerProfile'])
            ->middleware('role:equipment_owner');

        Route::middleware('role:farmer')->group(function (): void {
            Route::apiResource('farms', FarmController::class);
            Route::apiResource('farmer/produce', FarmerProduceController::class)
                ->parameters(['farmer/produce' => 'produce'])
                ->except(['show'])
                ->middleware('permission:produce.manage');

            Route::middleware('permission:equipment.book')->group(function (): void {
                Route::get('/farmer/rentals', [FarmerRentalController::class, 'index']);
                Route::post('/farmer/rentals', [FarmerRentalController::class, 'store']);
                Route::put('/farmer/rentals/{rental}/cancel', [FarmerRentalController::class, 'cancel']);
            });

            Route::prefix('farmer/orders')
                ->middleware('permission:orders.fulfill')
                ->group(function (): void {
                    Route::get('/', [FarmerOrderController::class, 'index']);
                    Route::get('/{order}', [FarmerOrderController::class, 'show'])->whereNumber('order');
                    Route::put('/{order}/confirm', [FarmerOrderController::class, 'confirm'])->whereNumber('order');
                    Route::put('/{order}/reject', [FarmerOrderController::class, 'reject'])->whereNumber('order');
                    Route::put('/{order}/deliver', [FarmerOrderController::class, 'deliver'])->whereNumber('order');
                });
        });

        Route::prefix('buyer')
            ->middleware(['role:buyer', 'permission:orders.place'])
            ->group(function (): void {
                Route::get('/cart', [BuyerCartController::class, 'show']);
                Route::post('/cart/items', [BuyerCartController::class, 'store']);
                Route::put('/cart/items/{item}', [BuyerCartController::class, 'update'])->whereNumber('item');
                Route::delete('/cart/items/{item}', [BuyerCartController::class, 'destroy'])->whereNumber('item');
                Route::delete('/cart', [BuyerCartController::class, 'clear']);

                Route::get('/orders', [BuyerOrderController::class, 'index']);
                Route::post('/orders', [BuyerOrderController::class, 'store']);
                Route::get('/orders/{order}', [BuyerOrderController::class, 'show'])->whereNumber('order');
                Route::put('/orders/{order}/cancel', [BuyerOrderController::class, 'cancel'])->whereNumber('order');
            });

        Route::prefix('equipment-owner')
            ->middleware(['role:equipment_owner', 'permission:equipment.manage'])
            ->group(function (): void {
                Route::get('/equipment', [EquipmentOwnerListingController::class, 'index']);
                Route::post('/equipment', [EquipmentOwnerListingController::class, 'store']);
                Route::match(['put', 'patch'], '/equipment/{equipment}', [EquipmentOwnerListingController::class, 'update']);
                Route::delete('/equipment/{equipment}', [EquipmentOwnerListingController::class, 'destroy']);

                Route::get('/bookings', [EquipmentOwnerBookingController::class, 'index']);
                Route::put('/bookings/{booking}/approve', [EquipmentOwnerBookingController::class, 'approve']);
                Route::put('/bookings/{booking}/reject', [EquipmentOwnerBookingController::class, 'reject']);
                Route::put('/bookings/{booking}/complete', [EquipmentOwnerBookingController::class, 'complete']);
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

            Route::get('/equipment', [AdminEquipmentController::class, 'index'])
                ->middleware('permission:equipment.review');
            Route::put('/equipment/{equipment}/approve', [AdminEquipmentController::class, 'approve'])
                ->middleware('permission:equipment.review');
            Route::put('/equipment/{equipment}/reject', [AdminEquipmentController::class, 'reject'])
                ->middleware('permission:equipment.review');

            Route::get('/orders', [AdminOrderController::class, 'index'])
                ->middleware('permission:orders.view');
            Route::get('/orders/{order}', [AdminOrderController::class, 'show'])
                ->whereNumber('order')
                ->middleware('permission:orders.view');

            Route::get('/activity-logs', [AdminActivityLogController::class, 'index'])
                ->middleware('permission:users.view');
        });
});
