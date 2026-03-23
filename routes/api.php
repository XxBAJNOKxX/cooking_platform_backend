<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\KitchenToolController;
use App\Http\Controllers\MealPlanController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ShoppingListController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\MessageController;

Route::post('/register', [AuthController::class , 'register']);
Route::post('/login', [AuthController::class , 'login']);
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class , 'logout']);
    Route::get('/user', function (Request $request) {
            return $request->user();
        });

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);

    Route::post('/upload', [MediaController::class, 'store']);

    Route::apiResource('recipes', RecipeController::class);
        Route::apiResource('kitchen-tools', KitchenToolController::class);
    Route::apiResource('meal-plans', MealPlanController::class);
    Route::apiResource('messages', MessageController::class);
    Route::apiResource('reviews', ReviewController::class);
        Route::get('shopping-list', [ShoppingListController::class, 'index']);
    });
