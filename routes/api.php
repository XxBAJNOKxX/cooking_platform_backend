<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;

Route::post('/register', [AuthController::class , 'register']);
Route::post('/login', [AuthController::class , 'login']);

use App\Http\Controllers\RecipeController;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class , 'logout']);
    Route::get('/user', function (Request $request) {
            return $request->user();
        });

    Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'show']);
    Route::put('/profile', [App\Http\Controllers\ProfileController::class, 'update']);

    Route::apiResource('recipes', RecipeController::class);
        Route::apiResource('kitchen-tools', App\Http\Controllers\KitchenToolController::class);
        Route::apiResource('meal-plans', App\Http\Controllers\MealPlanController::class);
        Route::apiResource('reviews', App\Http\Controllers\ReviewController::class);
        Route::get('shopping-list', [App\Http\Controllers\ShoppingListController::class, 'index']);
    });
