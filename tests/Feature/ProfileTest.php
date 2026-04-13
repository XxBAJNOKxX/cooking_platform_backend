<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guest cannot view profile', function () {
    $response = $this->getJson('/api/profile');
    $response->assertStatus(401);
});

test('user can view their own profile', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->getJson('/api/profile');

    $response->assertStatus(200)
             ->assertJsonFragment(['email' => $user->email]);
});

test('guest cannot update profile', function () {
    $response = $this->putJson('/api/profile', [
        'username' => 'NewUsername'
    ]);
    $response->assertStatus(401);
});

test('user can update their own profile', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->putJson('/api/profile', [
        'phone' => '+36123456789'
    ]);

    $response->assertStatus(200);
});
