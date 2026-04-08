<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryAdminController;
use App\Http\Controllers\Admin\OrderAdminController;
use App\Http\Controllers\Admin\RecipeAdminController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin/login');

Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'login'])->name('admin.login.submit');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/categories', [CategoryAdminController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryAdminController::class, 'store'])->name('categories.store');
    Route::get('/orders', [OrderAdminController::class, 'index'])->name('orders.index');
    Route::delete('/orders/{order}', [OrderAdminController::class, 'destroy'])->name('orders.destroy');
    Route::resource('recipes', RecipeAdminController::class)->except('show');
});
