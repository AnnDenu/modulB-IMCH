<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\RecipeController;
use App\Http\Controllers\Api\UserRecipeController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/auth', [AuthController::class, 'auth']);
Route::post('/webhook', [WebhookController::class, 'handle']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::middleware('user.api')->group(function () {
        Route::get('/recepts', [UserRecipeController::class, 'index']);
        Route::get('/recepts/{id}', [UserRecipeController::class, 'show']);

        Route::get('/favorites', [FavoriteController::class, 'index']);
        Route::post('/favorites', [FavoriteController::class, 'store']);
        Route::delete('/favorites/{recipeId}', [FavoriteController::class, 'destroy']);

        Route::post('/purchase', [PurchaseController::class, 'store']);
        Route::get('/purchases', [PurchaseController::class, 'index']);
        Route::get('/purchases/{purchaseId}', [PurchaseController::class, 'show']);
    });

    Route::middleware('admin')->group(function () {
        Route::apiResource('categories', CategoryController::class);
        Route::apiResource('recipes', RecipeController::class);
        Route::post('/recipes/{id}/restore', [RecipeController::class, 'restore']);
        Route::delete('/recipes/{id}/force', [RecipeController::class, 'forceDelete']);
    });
});
