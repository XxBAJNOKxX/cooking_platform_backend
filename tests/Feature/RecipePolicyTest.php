<?php

// Recept policy tesztek: tulajdonos szerkeszthet/törölhet, idegen 403, vendég 401
use App\Models\Recipe;
use App\Models\User;

it('lets the owner update their own recipe', function () {
    $owner = User::factory()->create();
    $recipe = Recipe::factory()->for($owner)->create();

    $this->actingAs($owner)
        ->putJson("/api/recipes/{$recipe->id}", [
            'title' => 'Frissített cím',
            'description' => $recipe->description,
            'steps' => $recipe->steps,
            'prep_time' => $recipe->prep_time,
            'difficulty' => $recipe->difficulty,
        ])
        ->assertOk();

    expect($recipe->fresh()->title)->toBe('Frissített cím');
});

it('forbids updating another user\'s recipe', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $recipe = Recipe::factory()->for($owner)->create(['title' => 'Eredeti']);

    $this->actingAs($intruder)
        ->putJson("/api/recipes/{$recipe->id}", ['title' => 'Hackelt'])
        ->assertForbidden();

    expect($recipe->fresh()->title)->toBe('Eredeti');
});

it('forbids deleting another user\'s recipe', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $recipe = Recipe::factory()->for($owner)->create();

    $this->actingAs($intruder)
        ->deleteJson("/api/recipes/{$recipe->id}")
        ->assertForbidden();

    expect(Recipe::find($recipe->id))->not->toBeNull();
});

it('lets the owner delete their own recipe', function () {
    $owner = User::factory()->create();
    $recipe = Recipe::factory()->for($owner)->create();

    $this->actingAs($owner)
        ->deleteJson("/api/recipes/{$recipe->id}")
        ->assertOk();

    expect(Recipe::find($recipe->id))->toBeNull();
});

it('requires authentication to create a recipe', function () {
    $this->postJson('/api/recipes', [
        'title' => 'Névtelen',
        'description' => 'leírás',
        'steps' => 'lépések',
        'prep_time' => 10,
        'difficulty' => 'Könnyű',
    ])->assertUnauthorized();
});
