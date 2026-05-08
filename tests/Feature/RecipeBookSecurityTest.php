<?php

use App\Models\RecipeBook;
use App\Models\User;

it('returns 404 instead of 403 when a non-admin accesses another user\'s recipe book', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create(['is_admin' => false]);
    $book = RecipeBook::create([
        'user_id' => $owner->id,
        'title' => 'Private Book',
    ]);

    $this->actingAs($other)
        ->getJson("/api/recipe-books/{$book->id}")
        ->assertStatus(404);

    $this->actingAs($other)
        ->putJson("/api/recipe-books/{$book->id}", ['title' => 'New Title'])
        ->assertStatus(404);

    $this->actingAs($other)
        ->deleteJson("/api/recipe-books/{$book->id}")
        ->assertStatus(404);
});

it('allows an admin to access any user\'s recipe book', function () {
    $owner = User::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);
    $book = RecipeBook::create([
        'user_id' => $owner->id,
        'title' => 'Private Book',
    ]);

    $this->actingAs($admin)
        ->getJson("/api/recipe-books/{$book->id}")
        ->assertOk();

    $this->actingAs($admin)
        ->putJson("/api/recipe-books/{$book->id}", ['title' => 'Admin Edited'])
        ->assertOk();

    $this->actingAs($admin)
        ->deleteJson("/api/recipe-books/{$book->id}")
        ->assertOk();

    expect(RecipeBook::find($book->id))->toBeNull();
});

it('allows the owner to access their own recipe book', function () {
    $owner = User::factory()->create();
    $book = RecipeBook::create([
        'user_id' => $owner->id,
        'title' => 'My Book',
    ]);

    $this->actingAs($owner)
        ->getJson("/api/recipe-books/{$book->id}")
        ->assertOk();
});

it('returns 404 for non-existent recipe book for any user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson("/api/recipe-books/999999")
        ->assertStatus(404);
});
