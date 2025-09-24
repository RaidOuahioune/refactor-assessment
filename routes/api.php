<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Public authentication routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Legacy routes for backward compatibility
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes (require authentication)
Route::middleware('auth:sanctum')->group(function () {
    // Authentication routes
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/logout-all', [AuthController::class, 'logoutAll']);
    });

    // Legacy auth routes for backward compatibility
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/logout-all', [AuthController::class, 'logoutAll']);

    // User profile routes
    Route::prefix('user')->group(function () {
        Route::get('/', [UserController::class, 'show']);
        Route::put('/', [UserController::class, 'update']);
        Route::delete('/', [UserController::class, 'destroy']);
    });

    // Legacy user route for backward compatibility
    Route::get('/user', [UserController::class, 'show']);

    // Password management
    Route::put('/password', [UserController::class, 'changePassword']);

    // Token management
    Route::prefix('tokens')->group(function () {
        Route::get('/', [UserController::class, 'tokens']);
        Route::delete('/{tokenId}', [UserController::class, 'deleteToken']);
    });

    // Legacy token routes for backward compatibility
    Route::get('/tokens', [UserController::class, 'tokens']);
    Route::delete('/tokens/{tokenId}', [UserController::class, 'deleteToken']);
});
