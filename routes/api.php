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
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\IngredientController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\UserController;
use App\Http\Resources\UserResource;

Route::get('categories', [CategoryController::class, 'index']);
Route::get('units', [UnitController::class, 'index']);

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::get('recipes', [RecipeController::class, 'index']);
Route::get('recipes/{recipe}', [RecipeController::class, 'show']);

Route::get('kitchen-tools', [KitchenToolController::class, 'index']);
Route::get('kitchen-tools/{kitchen_tool}', [KitchenToolController::class, 'show']);

Route::get('users/{user}', [UserController::class, 'show']);
Route::get('users/{user}/recipes', [UserController::class, 'recipes']);
Route::get('users/{user}/kitchen-tools', [UserController::class, 'kitchenTools']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', fn(Request $request) => new UserResource($request->user()));

    Route::get('/profile', [ProfileController::class, 'getProfileDetails']);
    Route::put('/profile', [ProfileController::class, 'updateProfileDetails']);

    Route::post('/upload', [MediaController::class, 'uploadMediaFile'])->middleware('throttle:30,1');

    Route::post('recipes', [RecipeController::class, 'store']);
    Route::put('recipes/{recipe}', [RecipeController::class, 'update']);
    Route::delete('recipes/{recipe}', [RecipeController::class, 'destroy']);

    Route::get('ingredients', [IngredientController::class, 'index']);
    Route::post('ingredients', [IngredientController::class, 'store'])->middleware('throttle:20,1');

    Route::post('units', [UnitController::class, 'store'])->middleware('throttle:20,1');
    Route::post('categories', [CategoryController::class, 'store'])->middleware('throttle:20,1');

    Route::post('kitchen-tools', [KitchenToolController::class, 'store']);
    Route::put('kitchen-tools/{kitchen_tool}', [KitchenToolController::class, 'update']);
    Route::delete('kitchen-tools/{kitchen_tool}', [KitchenToolController::class, 'destroy']);
    Route::post('kitchen-tools/{kitchen_tool}/rent-out', [KitchenToolController::class, 'markAsRented']);
    Route::post('kitchen-tools/{kitchen_tool}/mark-available', [KitchenToolController::class, 'markAsAvailable']);
    Route::put('kitchen-tools/{kitchen_tool}/toggle-availability', [KitchenToolController::class, 'toggleAvailability']);

    // Route::apiResource('meal-plans', MealPlanController::class);
    Route::get('meal-plans', [MealPlanController::class, 'index']);
    Route::post('meal-plans', [MealPlanController::class, 'store']);
    Route::get('meal-plans/{meal_plan}', [MealPlanController::class, 'show']);
    Route::put('meal-plans/{meal_plan}', [MealPlanController::class, 'update']);
    Route::delete('meal-plans/{meal_plan}', [MealPlanController::class, 'destroy']);

    // Route::apiResource('messages', MessageController::class);
    Route::get('messages/unread-count', [MessageController::class, 'unreadCount']);
    Route::post('messages/conversations/{partner}/mark-read', [MessageController::class, 'markConversationRead'])
        ->whereNumber('partner');
    Route::get('messages', [MessageController::class, 'index']);
    Route::post('messages', [MessageController::class, 'store'])->middleware('throttle:60,1');
    Route::get('messages/{message}', [MessageController::class, 'show']);
    Route::put('messages/{message}', [MessageController::class, 'update']);
    Route::delete('messages/{message}', [MessageController::class, 'destroy']);

    // Route::apiResource('reviews', ReviewController::class);
    Route::get('reviews', [ReviewController::class, 'index']);
    Route::post('reviews', [ReviewController::class, 'store']);
    Route::get('reviews/{review}', [ReviewController::class, 'show']);
    Route::put('reviews/{review}', [ReviewController::class, 'update']);
    Route::delete('reviews/{review}', [ReviewController::class, 'destroy']);

    Route::get('shopping-list', [ShoppingListController::class, 'generateShoppingList']);

    Route::get('favorites', [FavoriteController::class, 'index']);
    Route::post('favorites/{recipe}/toggle', [FavoriteController::class, 'toggle']);
});
