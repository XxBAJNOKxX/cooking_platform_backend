<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guest cannot access shopping list', function () {
    $response = $this->getJson('/api/shopping-list');
    $response->assertStatus(401);
});

test('user can get their shopping list', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->getJson('/api/shopping-list?start_date=2026-03-24&end_date=2026-03-31');

    $response->assertStatus(200);
});
