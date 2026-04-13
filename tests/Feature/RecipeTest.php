<?php

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guest cannot list recipes', function () {
    $response = $this->getJson('/api/recipes');
    $response->assertStatus(401);
});

test('authenticated user can list recipes', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Recipe::factory(3)->create();

    $response = $this->getJson('/api/recipes');
    $response->assertStatus(200);
});

test('user can create a recipe', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $recipeData = [
        'title' => 'Test Recipe',
        'description' => 'Test Description',
        'steps' => 'Step 1, Step 2',
        'prep_time' => 30,
        'difficulty' => 'easy'
    ];

    $response = $this->postJson('/api/recipes', $recipeData);
    $response->assertStatus(201);

    $this->assertDatabaseHas('recipes', [
        'title' => 'Test Recipe',
        'user_id' => $user->id,
    ]);
});

test('user can view a single recipe', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $recipe = Recipe::factory()->create(['user_id' => $user->id]);

    $response = $this->getJson("/api/recipes/{$recipe->id}");
    $response->assertStatus(200)
             ->assertJsonFragment(['title' => $recipe->title]);
});

test('user can update their own recipe', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $recipe = Recipe::factory()->create(['user_id' => $user->id]);

    $response = $this->putJson("/api/recipes/{$recipe->id}", [
        'title' => 'Updated Title'
    ]);

    $response->assertStatus(200);
    $this->assertDatabaseHas('recipes', ['title' => 'Updated Title']);
});

test('user cannot update someone else\'s recipe', function () {
    $owner = User::factory()->create();
    $recipe = Recipe::factory()->create(['user_id' => $owner->id]);

    $attacker = User::factory()->create();
    $this->actingAs($attacker);

    $response = $this->putJson("/api/recipes/{$recipe->id}", [
        'title' => 'Hacked Title'
    ]);

    // This depends on the Authorization logic (Policies). Assuming 403.
    $response->assertStatus(403);
});

test('user can delete their own recipe', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $recipe = Recipe::factory()->create(['user_id' => $user->id]);

    $response = $this->deleteJson("/api/recipes/{$recipe->id}");

    $response->assertStatus(200); // or 204
    $this->assertDatabaseMissing('recipes', ['id' => $recipe->id]);
});

test('user cannot delete someone else\'s recipe', function () {
    $owner = User::factory()->create();
    $recipe = Recipe::factory()->create(['user_id' => $owner->id]);

    $attacker = User::factory()->create();
    $this->actingAs($attacker);

    $response = $this->deleteJson("/api/recipes/{$recipe->id}");

    $response->assertStatus(403);
    $this->assertDatabaseHas('recipes', ['id' => $recipe->id]);
});
