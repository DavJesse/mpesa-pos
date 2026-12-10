<?php

use App\Modules\Auth\Http\Controllers\AuthController;
use App\Modules\Auth\Http\Controllers\UserController;
use App\Modules\Branches\Http\Controllers\BranchController;
use App\Modules\Contacts\Http\Controllers\ContactController;
use App\Modules\Mpesa\Http\Controllers\MpesaCallbackController;
use App\Modules\Mpesa\Http\Controllers\MpesaStkController;
use App\Modules\Mpesa\Http\Controllers\TransactionController;
use App\Modules\System\Http\Controllers\MpesaSettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Communication between backend and frontend is strictly via REST APIs.
|
*/

// Public health check for Capacitor tenant host verification
Route::get('/v1/ping', [AuthController::class, 'ping']);

// Public Authentication Routes (rate-limited)
Route::prefix('v1/auth')->middleware('throttle:10,1')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/pin-login', [AuthController::class, 'pinLogin']);
});

// Public Safaricom Daraja Webhook Callbacks (Protected by tenant_secure_token signature)
Route::post('/mpesa/callback/{tenant_secure_token}', [MpesaCallbackController::class, 'handleCallback']);
Route::post('/v1/mpesa/callback/{tenant_secure_token}', [MpesaCallbackController::class, 'handleCallback']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::get('/v1/user', [AuthController::class, 'me']);
    Route::post('/v1/auth/logout', [AuthController::class, 'logout']);

    // Transactions (BranchScope automatically restricts non-admins to their branch)
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::get('/v1/transactions', [TransactionController::class, 'index']);

    // Contacts Directory & POS Autocomplete
    Route::prefix('v1/contacts')->group(function () {
        Route::get('/', [ContactController::class, 'index']);
        Route::post('/', [ContactController::class, 'store']);
        Route::put('/{contact}', [ContactController::class, 'update']);
        Route::patch('/{contact}', [ContactController::class, 'update']);
        Route::delete('/{contact}', [ContactController::class, 'destroy']);
    });

    // M-Pesa STK Push trigger
    Route::post('/mpesa/stkpush', [MpesaStkController::class, 'initiate'])->middleware('throttle:stkpush');
    Route::post('/v1/mpesa/stkpush', [MpesaStkController::class, 'initiate'])->middleware('throttle:stkpush');

    // Admin-only Routes
    Route::middleware('role:admin')->group(function () {
        Route::get('/v1/transactions/export', [TransactionController::class, 'export']);

        Route::get('/system-settings/mpesa', function () {
            return response()->json(['key' => 'mpesa_credentials', 'payload' => '...']);
        });

        Route::prefix('admin/settings')->group(function () {
            Route::get('/mpesa', [MpesaSettingsController::class, 'show']);
            Route::post('/mpesa', [MpesaSettingsController::class, 'update']);
        });

        Route::prefix('v1/admin/settings')->group(function () {
            Route::get('/mpesa', [MpesaSettingsController::class, 'show']);
            Route::post('/mpesa', [MpesaSettingsController::class, 'update']);
        });

        Route::prefix('v1/admin/branches')->group(function () {
            Route::get('/', [BranchController::class, 'index']);
            Route::post('/', [BranchController::class, 'store']);
            Route::put('/{branch}', [BranchController::class, 'update']);
            Route::patch('/{branch}', [BranchController::class, 'update']);
            Route::delete('/{branch}', [BranchController::class, 'destroy']);
        });

        Route::prefix('v1/admin/users')->group(function () {
            Route::get('/', [UserController::class, 'index']);
            Route::post('/', [UserController::class, 'store']);
            Route::put('/{user}', [UserController::class, 'update']);
            Route::patch('/{user}', [UserController::class, 'update']);
            Route::delete('/{user}', [UserController::class, 'destroy']);
        });
    });
});
