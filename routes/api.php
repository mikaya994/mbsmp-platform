<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FinanceController;
use App\Http\Controllers\Api\MetaController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\RequestController;
use App\Http\Controllers\Api\SuperAdminController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Mobile API (v1) — used by the Android app and any future client
|--------------------------------------------------------------------------
| Every business route resolves the tenant from the authenticated user's
| token on the server; no business_id is ever accepted from the client.
*/

Route::prefix('v1')->group(function () {
    Route::get('meta', [MetaController::class, 'index']);
    Route::post('auth/login', [AuthController::class, 'login'])->middleware(['api.locale', 'throttle:20,1']);
    Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware(['api.locale', 'throttle:6,1']);
    Route::post('auth/verify-otp', [AuthController::class, 'verifyOtp'])->middleware(['api.locale', 'throttle:15,1']);
    Route::post('auth/reset-password', [AuthController::class, 'resetPassword'])->middleware(['api.locale', 'throttle:15,1']);

    Route::middleware(['auth:sanctum', 'api.account.active', 'api.locale'])->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::post('auth/logout-all', [AuthController::class, 'logoutAll']);
        Route::put('me/locale', [AuthController::class, 'updateLocale']);
        Route::put('me/password', [AuthController::class, 'changePassword']);

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::get('notifications/unread', [NotificationController::class, 'unread']);
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markRead']);

        /* ------------------------- Business Admin + Staff ------------------------- */
        Route::middleware(['api.role:business_admin,staff', 'api.active'])->group(function () {
            Route::get('dashboard', [DashboardController::class, 'index']);
            Route::get('lookups', [MetaController::class, 'lookups']);

            // Customer requests & jobs
            Route::get('requests', [RequestController::class, 'index']);
            Route::get('requests/{id}', [RequestController::class, 'show']);
            Route::post('requests/{id}/status', [RequestController::class, 'updateStatus'])->middleware('api.permission:requests.process');
            Route::post('requests/{id}/notes', [RequestController::class, 'addNote'])->middleware('api.permission:requests.process');
            Route::post('requests/{id}/assign', [RequestController::class, 'assign'])->middleware('api.permission:jobs.assign');
            Route::get('requests/{id}/attachments/{attachment}', [RequestController::class, 'attachment']);
            Route::post('jobs/{job}/status', [RequestController::class, 'jobStatus'])->middleware('api.permission:jobs.process');
            Route::post('jobs/{job}/upload', [RequestController::class, 'uploadCompleted'])->middleware('api.permission:files.upload');

            // Customers
            Route::middleware('api.permission:customers.view')->group(function () {
                Route::get('customers', [CustomerController::class, 'index']);
                Route::get('customers/{id}', [CustomerController::class, 'show']);
            });

            // Finance
            Route::middleware('api.permission:finance.view')->group(function () {
                Route::get('finance/summary', [FinanceController::class, 'summary']);
                Route::get('finance/income', [FinanceController::class, 'incomeIndex']);
                Route::get('finance/expenses', [FinanceController::class, 'expenseIndex']);
            });
            Route::post('finance/income', [FinanceController::class, 'incomeStore'])->middleware('api.permission:finance.income.record');
            Route::post('finance/expenses', [FinanceController::class, 'expenseStore'])->middleware('api.permission:finance.manage');
        });

        /* --------------------------------- Super Admin --------------------------------- */
        Route::middleware('api.role:super_admin')->prefix('super-admin')->group(function () {
            Route::get('dashboard', [DashboardController::class, 'index']);
            Route::get('businesses', [SuperAdminController::class, 'businesses']);
            Route::get('businesses/{id}', [SuperAdminController::class, 'show']);
            Route::post('businesses/{id}/activate', [SuperAdminController::class, 'activate']);
            Route::post('businesses/{id}/suspend', [SuperAdminController::class, 'suspend']);
            Route::post('businesses/{id}/extend', [SuperAdminController::class, 'extend']);
        });
    });
});
