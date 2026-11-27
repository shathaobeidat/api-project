<?php

use App\Http\Controllers\Admin\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\VendorController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\EventTypeController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ReviewController;

Route::prefix('admin')->group(function () {
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:admin-login');

    Route::middleware(['auth:sanctum','admin','throttle:admin-api',])->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('dashboard',[DashboardController::class,'index']);
        Route::get('me', [AuthController::class, 'me']);

        Route::get('customers', [CustomerController::class, 'index']);
Route::get('customers/{user}', [CustomerController::class, 'show']);
Route::patch('customers/{user}/status', [CustomerController::class, 'updateStatus']);


Route::get('vendors', [VendorController::class, 'index']);
Route::get('vendors/options', [VendorController::class, 'options']);
Route::get('vendors/{user}', [VendorController::class, 'show']);
Route::patch('vendors/{user}/approval', [VendorController::class, 'updateApproval']);
Route::patch('vendors/{user}/status', [VendorController::class, 'updateStatus']);


Route::get('categories', [CategoryController::class, 'index']);
Route::post('categories', [CategoryController::class, 'store']);
Route::put('categories/{id}', [CategoryController::class, 'update']);
Route::patch('categories/{id}/status', [CategoryController::class, 'updateStatus']);

Route::get('event-types', [EventTypeController::class, 'index']);
Route::post('event-types', [EventTypeController::class, 'store']);
Route::put('event-types/{id}', [EventTypeController::class, 'update']);
Route::patch('event-types/{id}/status', [EventTypeController::class, 'updateStatus']);


Route::get('orders', [OrderController::class, 'index']);
Route::get('orders/{order}', [OrderController::class, 'show']);


Route::get('reviews', [ReviewController::class, 'index']);
Route::delete('reviews/{review}', [ReviewController::class, 'destroy']);
Route::patch('reviews/{review}/restore', [ReviewController::class, 'restore'])
    ->withTrashed();
    });

    Route::put('profile', [ProfileController::class, 'update']);
Route::put('profile/password', [ProfileController::class, 'updatePassword']);
});
