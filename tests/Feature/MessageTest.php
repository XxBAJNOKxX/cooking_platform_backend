<?php

use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guest cannot access messages', function () {
    $response = $this->getJson('/api/messages');
    $response->assertStatus(401);
});

test('user can list their messages', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Message::factory(3)->create(['sender_id' => $user->id]);

    $response = $this->getJson('/api/messages');
    $response->assertStatus(200);
});

test('user can send a message', function () {
    $user = User::factory()->create();
    $receiver = User::factory()->create();
    $this->actingAs($user);

    $response = $this->postJson('/api/messages', [
        'receiver_id' => $receiver->id,
        'content' => 'Hello there!',
    ]);

    $response->assertStatus(201);
    $this->assertDatabaseHas('messages', [
        'sender_id' => $user->id,
        'receiver_id' => $receiver->id,
        'content' => 'Hello there!',
    ]);
});

test('user can view a message they are part of', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $thirdParty = User::factory()->create();

    $message = Message::factory()->create([
        'sender_id' => $user->id,
        'receiver_id' => $other->id
    ]);

    // Sender can view
    $this->actingAs($user);
    $response = $this->getJson("/api/messages/{$message->id}");
    $response->assertStatus(200);

    // Receiver can view
    $this->actingAs($other);
    $response = $this->getJson("/api/messages/{$message->id}");
    $response->assertStatus(200);

    // Third party cannot view
    $this->actingAs($thirdParty);
    $response = $this->getJson("/api/messages/{$message->id}");
    $response->assertStatus(403);
});

test('user can only update a message they received', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $myMessage = Message::factory()->create(['receiver_id' => $user->id]);
    $theirMessage = Message::factory()->create();

    $response = $this->putJson("/api/messages/{$myMessage->id}", [
        'content' => 'Updated content',
        'is_read' => true
    ]);
    $response->assertStatus(200);

    $response = $this->putJson("/api/messages/{$theirMessage->id}", [
        'content' => 'Hacked content'
    ]);
    $response->assertStatus(403);
});

test('user can delete their own sent message', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $myMessage = Message::factory()->create(['sender_id' => $user->id]);
    $theirMessage = Message::factory()->create();

    $response = $this->deleteJson("/api/messages/{$theirMessage->id}");
    $response->assertStatus(403);

    $response = $this->deleteJson("/api/messages/{$myMessage->id}");
    $response->assertStatus(200);
    $this->assertDatabaseMissing('messages', ['id' => $myMessage->id]);
});
