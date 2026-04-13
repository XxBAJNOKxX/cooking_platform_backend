<?php

use App\Models\Review;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guest cannot access reviews', function () {
    $response = $this->getJson('/api/reviews');
    $response->assertStatus(401);
});

test('authenticated user can list all reviews', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Review::factory(3)->create();

    $response = $this->getJson('/api/reviews');

    $response->assertStatus(200);
});

test('user can create a review', function () {
    $user = User::factory()->create();
    $recipe = Recipe::factory()->create();
    $this->actingAs($user);

    $response = $this->postJson('/api/reviews', [
        'recipe_id' => $recipe->id,
        'rating' => 5,
        'comment' => 'Great recipe!',
    ]);

    $response->assertStatus(201);
    $this->assertDatabaseHas('reviews', [
        'user_id' => $user->id,
        'recipe_id' => $recipe->id,
        'rating' => 5,
    ]);
});

test('user can view a single review', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $review = Review::factory()->create();

    $response = $this->getJson("/api/reviews/{$review->id}");
    $response->assertStatus(200);
});

test('user can only update their own review', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $myReview = Review::factory()->create(['user_id' => $user->id]);
    $theirReview = Review::factory()->create();

    $response = $this->putJson("/api/reviews/{$myReview->id}", [
        'rating' => 4,
        'comment' => 'Good recipe.',
    ]);
    $response->assertStatus(200);

    $response = $this->putJson("/api/reviews/{$theirReview->id}", [
        'rating' => 1,
        'comment' => 'Hacked review',
    ]);
    $response->assertStatus(403);
});

test('user can only delete their own review', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $myReview = Review::factory()->create(['user_id' => $user->id]);
    $theirReview = Review::factory()->create();

    $response = $this->deleteJson("/api/reviews/{$theirReview->id}");
    $response->assertStatus(403);

    $response = $this->deleteJson("/api/reviews/{$myReview->id}");
    $response->assertStatus(200);
    $this->assertDatabaseMissing('reviews', ['id' => $myReview->id]);
});
