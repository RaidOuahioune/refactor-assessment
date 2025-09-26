<?php

use App\Http\Controllers\Api\Auth\UserController;
use Illuminate\Support\Facades\Route;
Route::middleware('auth:sanctum')->controller(UserController::class)->group(function () {
    Route::prefix('user')->group(function () {
        Route::get('/',  'show');
        Route::put('/',  'update');
        Route::delete('/',  'destroy');
    });

    Route::put('/password', 'changePassword');

    Route::prefix('tokens')->group(function () {
        Route::get('/', 'tokens');
        Route::delete('/{tokenId}', 'deleteToken');
    });
});
