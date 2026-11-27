<?php

use App\Http\Controllers\Admin\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DashboardController;
Route::prefix('admin')->group(function () {
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:admin-login');

    Route::middleware(['auth:sanctum','admin','throttle:admin-api',])->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('dashboard',[DashboardController::class,'index']);
        Route::get('me', [AuthController::class, 'me']);
    });
});