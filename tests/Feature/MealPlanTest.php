<?php

use App\Models\MealPlan;
use App\Models\User;
use App\Models\Recipe;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guest cannot access meal plans', function () {
    $response = $this->getJson('/api/meal-plans');
    $response->assertStatus(401);
});

test('user can list their meal plans', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    MealPlan::factory(3)->create(['user_id' => $user->id]);
    $otherPlan = MealPlan::factory()->create();

    $response = $this->getJson('/api/meal-plans');

    $response->assertStatus(200);
});

test('user can create a meal plan', function () {
    $user = User::factory()->create();
    $recipe = Recipe::factory()->create();
    $this->actingAs($user);

    $response = $this->postJson('/api/meal-plans', [
        'recipe_id' => $recipe->id,
        'planned_date' => '2026-03-30',
        'meal_type' => 'Reggeli',
    ]);

    $response->assertStatus(201);
    $this->assertDatabaseHas('meal_plans', [
        'recipe_id' => $recipe->id,
        'user_id' => $user->id,
    ]);
});

test('user can only view their own meal plan', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $myPlan = MealPlan::factory()->create(['user_id' => $user->id]);
    $theirPlan = MealPlan::factory()->create();

    $response = $this->getJson("/api/meal-plans/{$myPlan->id}");
    $response->assertStatus(200);

    $response = $this->getJson("/api/meal-plans/{$theirPlan->id}");
    $response->assertStatus(403);
});

test('user can only update their own meal plan', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $myPlan = MealPlan::factory()->create(['user_id' => $user->id]);
    $theirPlan = MealPlan::factory()->create();

    $response = $this->putJson("/api/meal-plans/{$myPlan->id}", [
        'planned_date' => '2026-04-01',
        'meal_type' => 'Vacsora',
    ]);
    $response->assertStatus(200);

    $response = $this->putJson("/api/meal-plans/{$theirPlan->id}", [
        'planned_date' => '2026-04-02',
    ]);
    $response->assertStatus(403);
});

test('user can only delete their own meal plan', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $myPlan = MealPlan::factory()->create(['user_id' => $user->id]);
    $theirPlan = MealPlan::factory()->create();

    $response = $this->deleteJson("/api/meal-plans/{$theirPlan->id}");
    $response->assertStatus(403);

    $response = $this->deleteJson("/api/meal-plans/{$myPlan->id}");
    $response->assertStatus(200);
    $this->assertDatabaseMissing('meal_plans', ['id' => $myPlan->id]);
});
