<?php

use Illuminate\Support\Facades\Route;

$adminPage = fn (string $file) => fn () => response()->file(
    resource_path("admin/{$file}.html"),
    [
        'Content-Type' => 'text/html; charset=UTF-8',
        'Cache-Control' => 'no-store',
    ]
);

Route::get('/admin/login', $adminPage('login'))->middleware('guest')
    ->name('login');

Route::redirect('/admin', '/admin/dashboard');

Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () use ($adminPage) {
    Route::get('dashboard', $adminPage('dashboard'));
    Route::get('customers', $adminPage('customers'));
    Route::get('vendors', $adminPage('vendors'));
    Route::get('catalog', $adminPage('catalog'));
    Route::get('orders', $adminPage('orders'));
    Route::get('finance', $adminPage('finance'));
    Route::get('reviews', $adminPage('reviews'));
    Route::get('settings', $adminPage('settings'));
});