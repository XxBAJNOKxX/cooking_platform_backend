<?php

use App\Models\KitchenTool;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guest cannot access kitchen tools', function () {
    $response = $this->getJson('/api/kitchen-tools');
    $response->assertStatus(401);
});

test('user can list kitchen tools', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    KitchenTool::factory(3)->create(['user_id' => $user->id]);

    // Some tool owned by someone else
    $otherTool = KitchenTool::factory()->create();

    $response = $this->getJson('/api/kitchen-tools');

    $response->assertStatus(200)
             ->assertJsonCount(4, 'data'); // App returns all tools
});

test('user can add a kitchen tool', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->postJson('/api/kitchen-tools', [
        'name' => 'Blender',
        'description' => 'A powerful blender',
        'price_per_day' => 1200,
        'address' => 'Test Address'
    ]);

    $response->assertStatus(201);
    $this->assertDatabaseHas('kitchen_tools', [
        'name' => 'Blender',
        'user_id' => $user->id,
    ]);
});

test('user can view any kitchen tool', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $myTool = KitchenTool::factory()->create(['user_id' => $user->id]);
    $theirTool = KitchenTool::factory()->create();

    // Own tool
    $response = $this->getJson("/api/kitchen-tools/{$myTool->id}");
    $response->assertStatus(200);

    // Other's tool
    $response = $this->getJson("/api/kitchen-tools/{$theirTool->id}");
    $response->assertStatus(200);
});

test('user can only update their own kitchen tool', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $myTool = KitchenTool::factory()->create(['user_id' => $user->id]);
    $theirTool = KitchenTool::factory()->create();

    // Successfully update own tool
    $response = $this->putJson("/api/kitchen-tools/{$myTool->id}", [
        'name' => 'Updated Blender'
    ]);
    $response->assertStatus(200);

    // Fail updating other's tool
    $response = $this->putJson("/api/kitchen-tools/{$theirTool->id}", [
        'name' => 'Hacked Tool'
    ]);
    $response->assertStatus(403);
});

test('user can only delete their own kitchen tool', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $myTool = KitchenTool::factory()->create(['user_id' => $user->id]);
    $theirTool = KitchenTool::factory()->create();

    // Fail deleting other's tool
    $response = $this->deleteJson("/api/kitchen-tools/{$theirTool->id}");
    $response->assertStatus(403);

    // Successfully delete own tool
    $response = $this->deleteJson("/api/kitchen-tools/{$myTool->id}");
    $response->assertStatus(200); // or 204
    $this->assertDatabaseMissing('kitchen_tools', ['id' => $myTool->id]);
});
