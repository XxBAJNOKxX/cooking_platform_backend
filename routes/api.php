<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordResetController;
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
use App\Http\Controllers\RecipeBookController;
use App\Http\Controllers\RecipeBookItemController;
use App\Http\Resources\UserResource;

// Publikus endpointok — kategória/egység listák lapozás nélkül
Route::get('categories', [CategoryController::class, 'index']);
Route::get('units', [UnitController::class, 'index']);

// Auth végpontok throttling-gal a brute-force ellen
Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink']);
    Route::post('/reset-password', [PasswordResetController::class, 'reset']);
});

Route::get('recipes', [RecipeController::class, 'index']);
Route::get('recipes/daily', [RecipeController::class, 'daily']);
Route::get('recipes/{recipe}', [RecipeController::class, 'show']);

Route::get('kitchen-tools', [KitchenToolController::class, 'index']);
Route::get('kitchen-tools/{kitchen_tool}', [KitchenToolController::class, 'show']);

Route::get('users/{user}', [UserController::class, 'show']);
Route::get('users/{user}/recipes', [UserController::class, 'recipes']);
Route::get('users/{user}/kitchen-tools', [UserController::class, 'kitchenTools']);

// Bejelentkezettek végpontjai (akár hitelesítettek, akár nem) — read-only, saját adat, vagy OTP folyamat
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', fn(Request $request) => new UserResource($request->user()));

    Route::get('/profile', [ProfileController::class, 'getProfileDetails']);

    // OTP folyamat
    Route::post('/auth/verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('/auth/resend-otp', [AuthController::class, 'resendOtp'])->middleware('throttle:5,1');

    // Hitelesítetlen userek is böngészhetnek és kedvencezhetnek
    Route::get('ingredients', [IngredientController::class, 'index']);
    Route::get('reviews', [ReviewController::class, 'index']);
    Route::get('reviews/{review}', [ReviewController::class, 'show']);
    Route::get('shopping-list', [ShoppingListController::class, 'generateShoppingList']);
    Route::get('favorites', [FavoriteController::class, 'index']);
    Route::post('favorites/{recipe}/toggle', [FavoriteController::class, 'toggle'])->middleware('throttle:60,1');

    Route::get('messages/unread-count', [MessageController::class, 'unreadCount']);
    Route::get('messages', [MessageController::class, 'index']);
    Route::get('messages/{message}', [MessageController::class, 'show']);

    Route::get('meal-plans', [MealPlanController::class, 'index']);
    Route::get('meal-plans/{meal_plan}', [MealPlanController::class, 'show']);

    Route::get('recipe-books', [RecipeBookController::class, 'index']);
    Route::get('recipe-books/{recipe_book}', [RecipeBookController::class, 'show'])->whereNumber('recipe_book');
});

// Bejelentkezett + hitelesített userek — minden tartalom-létrehozó/módosító művelet
Route::middleware(['auth:sanctum', 'verified.otp'])->group(function () {
    Route::put('/profile', [ProfileController::class, 'updateProfileDetails']);

    Route::post('/upload', [MediaController::class, 'uploadMediaFile'])->middleware('throttle:30,1');

    Route::post('recipes', [RecipeController::class, 'store'])->middleware('throttle:30,1');
    Route::put('recipes/{recipe}', [RecipeController::class, 'update'])->middleware('throttle:60,1');
    Route::delete('recipes/{recipe}', [RecipeController::class, 'destroy'])->middleware('throttle:30,1');

    Route::post('ingredients', [IngredientController::class, 'store'])->middleware('throttle:20,1');

    Route::post('units', [UnitController::class, 'store'])->middleware('throttle:20,1');
    Route::post('categories', [CategoryController::class, 'store'])->middleware('throttle:20,1');

    Route::post('kitchen-tools', [KitchenToolController::class, 'store'])->middleware('throttle:20,1');
    Route::put('kitchen-tools/{kitchen_tool}', [KitchenToolController::class, 'update'])->middleware('throttle:60,1');
    Route::delete('kitchen-tools/{kitchen_tool}', [KitchenToolController::class, 'destroy'])->middleware('throttle:20,1');
    Route::post('kitchen-tools/{kitchen_tool}/rent-out', [KitchenToolController::class, 'markAsRented'])->middleware('throttle:30,1');
    Route::post('kitchen-tools/{kitchen_tool}/mark-available', [KitchenToolController::class, 'markAsAvailable'])->middleware('throttle:30,1');
    Route::put('kitchen-tools/{kitchen_tool}/toggle-availability', [KitchenToolController::class, 'toggleAvailability'])->middleware('throttle:30,1');

    Route::post('meal-plans', [MealPlanController::class, 'store'])->middleware('throttle:60,1');
    Route::put('meal-plans/{meal_plan}', [MealPlanController::class, 'update'])->middleware('throttle:60,1');
    Route::delete('meal-plans/{meal_plan}', [MealPlanController::class, 'destroy'])->middleware('throttle:60,1');

    Route::post('messages/conversations/{partner}/mark-read', [MessageController::class, 'markConversationRead'])
        ->whereNumber('partner')
        ->middleware('throttle:60,1');
    Route::post('messages', [MessageController::class, 'store'])->middleware('throttle:60,1');
    Route::put('messages/{message}', [MessageController::class, 'update']);
    Route::delete('messages/{message}', [MessageController::class, 'destroy']);

    Route::post('reviews', [ReviewController::class, 'store'])->middleware('throttle:20,1');
    Route::put('reviews/{review}', [ReviewController::class, 'update'])->middleware('throttle:30,1');
    Route::delete('reviews/{review}', [ReviewController::class, 'destroy'])->middleware('throttle:30,1');

    // ── Admin-only lookup + user management (guarded by policies + Gate::before) ──
    Route::put('categories/{category}', [CategoryController::class, 'update']);
    Route::delete('categories/{category}', [CategoryController::class, 'destroy']);

    Route::put('ingredients/{ingredient}', [IngredientController::class, 'update']);
    Route::delete('ingredients/{ingredient}', [IngredientController::class, 'destroy']);

    Route::put('units/{unit}', [UnitController::class, 'update']);
    Route::delete('units/{unit}', [UnitController::class, 'destroy']);

    Route::get('admin/users', [UserController::class, 'adminIndex']);
    Route::put('users/{user}', [UserController::class, 'update']);
    Route::delete('users/{user}', [UserController::class, 'destroy']);

    // Receptkönyv — írás csak verifikált usernek
    Route::post('recipe-books', [RecipeBookController::class, 'store'])->middleware('throttle:30,1');
    Route::put('recipe-books/{recipe_book}', [RecipeBookController::class, 'update'])
        ->whereNumber('recipe_book')->middleware('throttle:60,1');
    Route::delete('recipe-books/{recipe_book}', [RecipeBookController::class, 'destroy'])
        ->whereNumber('recipe_book')->middleware('throttle:30,1');

    Route::post('recipe-books/{recipe_book}/items', [RecipeBookItemController::class, 'store'])
        ->whereNumber('recipe_book')->middleware('throttle:120,1');
    Route::delete('recipe-books/{recipe_book}/items/{item}', [RecipeBookItemController::class, 'destroy'])
        ->whereNumber('recipe_book')->whereNumber('item')->middleware('throttle:120,1');
    Route::put('recipe-books/{recipe_book}/reorder', [RecipeBookItemController::class, 'reorder'])
        ->whereNumber('recipe_book')->middleware('throttle:60,1');
});
