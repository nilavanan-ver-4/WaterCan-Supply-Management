<?php

use App\Http\Controllers\Api\V1\AddressController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DeliveryController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\SettingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Surya Water Can — Versioned REST API (/api/v1)
|--------------------------------------------------------------------------
|
| Auth: Laravel Sanctum bearer tokens.
|  - Customers (public app): phone-OTP login.
|  - Admin / delivery staff (admin app): email/password login.
|
| Ordering rules are enforced server-side (OrderingRulesService).
| The public app cannot bypass them.
|
*/

Route::get('/health', function () {
    return response()->json(['status' => 'ok', 'app' => 'Surya Water Can', 'version' => 'v1']);
});

Route::prefix('v1')->group(function () {

    // ------------------------------------------------------------------
    // Public (no auth)
    // ------------------------------------------------------------------
    Route::post('/auth/otp/request', [AuthController::class, 'requestOtp']);
    Route::post('/auth/otp/verify', [AuthController::class, 'verifyOtp']);
    Route::post('/auth/admin/login', [AuthController::class, 'adminLogin']);

    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{product}', [ProductController::class, 'show']);
    Route::get('/settings', [SettingController::class, 'publicSettings']);
    Route::get('/slots', [SettingController::class, 'slots']);

    // ------------------------------------------------------------------
    // Authenticated (any role)
    // ------------------------------------------------------------------
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/devices/register', [NotificationController::class, 'registerDevice']);
        Route::get('/notifications', [NotificationController::class, 'index']);

        // Orders — role-aware index (customer: own, staff: assigned, admin: all).
        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{order}/tracking', [OrderController::class, 'tracking']);
        Route::get('/orders/{order}', [OrderController::class, 'show']);
    });

    // ------------------------------------------------------------------
    // Customer (public app)
    // ------------------------------------------------------------------
    Route::middleware(['auth:sanctum', 'role:customer'])->group(function () {
        Route::get('/addresses', [AddressController::class, 'index']);
        Route::post('/addresses', [AddressController::class, 'store']);
        Route::put('/addresses/{address}', [AddressController::class, 'update']);
        Route::delete('/addresses/{address}', [AddressController::class, 'destroy']);

        Route::get('/orders/limits', [SettingController::class, 'myLimits']);
        Route::post('/orders', [OrderController::class, 'store']);
        Route::post('/orders/{order}/reorder', [OrderController::class, 'reorder']);
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel']);
    });

    // ------------------------------------------------------------------
    // Delivery staff (admin app, limited view)
    // ------------------------------------------------------------------
    Route::middleware(['auth:sanctum', 'role:staff'])->group(function () {
        Route::get('/delivery/orders', [DeliveryController::class, 'myOrders']);
        Route::post('/delivery/orders/{order}/location', [DeliveryController::class, 'updateLocation']);
        // Staff can advance their assigned orders to Out for Delivery / Delivered.
        Route::put('/admin/orders/{order}/status', [OrderController::class, 'updateStatus']);
    });

    // ------------------------------------------------------------------
    // Admin (admin app)
    // ------------------------------------------------------------------
    Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
        Route::get('/admin/dashboard', [DashboardController::class, 'index']);

        Route::get('/admin/products', [ProductController::class, 'adminIndex']);
        Route::post('/admin/products', [ProductController::class, 'store']);
        Route::put('/admin/products/{product}', [ProductController::class, 'update']);
        Route::delete('/admin/products/{product}', [ProductController::class, 'destroy']);

        Route::get('/admin/customers', [CustomerController::class, 'index']);
        Route::post('/admin/customers', [CustomerController::class, 'store']);
        Route::get('/admin/customers/{customer}', [CustomerController::class, 'show']);
        Route::put('/admin/customers/{customer}', [CustomerController::class, 'update']);
        Route::post('/admin/customers/{customer}/block', [CustomerController::class, 'block']);
        Route::post('/admin/customers/{customer}/unblock', [CustomerController::class, 'unblock']);
        Route::put('/admin/customers/{customer}/override', [CustomerController::class, 'updateOverride']);

        Route::get('/admin/settings', [SettingController::class, 'adminIndex']);
        Route::put('/admin/settings', [SettingController::class, 'adminUpdate']);
        Route::get('/admin/slots', [SettingController::class, 'adminSlots']);
        Route::post('/admin/slots', [SettingController::class, 'storeSlot']);
        Route::put('/admin/slots/{slot}', [SettingController::class, 'updateSlot']);
        Route::delete('/admin/slots/{slot}', [SettingController::class, 'destroySlot']);

        Route::put('/admin/orders/{order}/assign', [OrderController::class, 'assign']);
        Route::post('/admin/orders/{order}/payments', [OrderController::class, 'recordPayment']);
        Route::post('/admin/orders/{order}/empty-returns', [OrderController::class, 'recordEmptyReturn']);
    });

    // Legacy Sanctum probe (kept for compatibility).
    Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
        return $request->user();
    });
});
