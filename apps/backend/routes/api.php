<?php

use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\DeliveryController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\MembershipController;
use App\Http\Controllers\Api\V1\TenantContextController;
use App\Http\Controllers\Api\V1\VendorOrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('health', HealthController::class);

    Route::middleware('tenant')->group(function () {
        Route::get('context', TenantContextController::class);
        Route::get('catalog', [CatalogController::class, 'index']);
        Route::post('checkout', [CatalogController::class, 'checkout']);
        Route::get('memberships', [MembershipController::class, 'index'])->middleware('auth');
        Route::get('vendor/suborders', [VendorOrderController::class, 'index'])->middleware('api.token');
    });

    Route::get('delivery/assignments', [DeliveryController::class, 'index']);
    Route::post('delivery/assignments/{assignment}/accept', [DeliveryController::class, 'accept']);
});
