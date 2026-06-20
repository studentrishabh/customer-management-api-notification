<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| These routes are loaded by RouteServiceProvider within a group which is
| automatically prefixed with "/api" and assigned the "api" middleware
| group (which includes Sanctum's stateful check + throttle:api).
*/

// API 1: Login (public)
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    // API 2: Upload Customer CSV - Admin only
    Route::middleware('admin')->group(function () {
        Route::post('/admin/upload-csv', [CustomerController::class, 'uploadCsv']);
    });

    // API 3: Customer List (Admin + User)
    Route::get('/customers', [CustomerController::class, 'index']);

    // API 4: Update Payment Status (Admin + User)
    Route::put('/customer/{customer}/payment-status', [CustomerController::class, 'updatePaymentStatus']);

    // API 5: Send Notification & Reports (Admin + User)
    Route::post('/customer/{customer}/send-notification', [NotificationController::class, 'send']);

    // Bonus: standalone reporting endpoint (Admin + User)
    Route::get('/reports', [ReportController::class, 'index']);
});
