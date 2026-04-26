<?php

// Bevásárlólista tesztek: aggregálás, egységváltás (g↔kg, ml↔l), adag-skálázás, dátumtartomány
use App\Models\Ingredient;
use App\Models\MealPlan;
use App\Models\Recipe;
use App\Models\User;

function planRecipeOnDate(User $user, Recipe $recipe, string $date, ?int $servings = null): MealPlan
{
    return MealPlan::factory()->create([
        'user_id' => $user->id,
        'recipe_id' => $recipe->id,
        'planned_date' => $date,
        'servings' => $servings ?? $recipe->servings ?? 1,
    ]);
}

it('aggregates mass ingredients across meal plans and promotes grams to kilograms above 1000g', function () {
    $user = User::factory()->create();
    $recipe = Recipe::factory()->for($user)->create(['servings' => 4]);

    $flour = Ingredient::create(['name' => 'Liszt']);
    $recipe->ingredients()->attach($flour->id, [
        'quantity' => 600,
        'unit' => 'g',
        'position' => 0,
    ]);

    planRecipeOnDate($user, $recipe, '2026-05-01', 4);
    planRecipeOnDate($user, $recipe, '2026-05-02', 4);

    $response = $this->actingAs($user)->getJson('/api/shopping-list?start_date=2026-05-01&end_date=2026-05-03');

    $response->assertOk();
    $aggregated = collect($response->json('aggregated'));
    $row = $aggregated->firstWhere('name', 'Liszt');

    expect($row)->not->toBeNull()
        ->and($row['unit'])->toBe('kg')
        ->and($row['quantity'])->toBe(1.2);
});

it('scales quantities when the planned servings differ from the recipe base', function () {
    $user = User::factory()->create();
    $recipe = Recipe::factory()->for($user)->create(['servings' => 2]);

    $sugar = Ingredient::create(['name' => 'Cukor']);
    $recipe->ingredients()->attach($sugar->id, [
        'quantity' => 100,
        'unit' => 'g',
        'position' => 0,
    ]);

    planRecipeOnDate($user, $recipe, '2026-05-01', 6);

    $response = $this->actingAs($user)->getJson('/api/shopping-list?start_date=2026-05-01&end_date=2026-05-02');

    $row = collect($response->json('aggregated'))->firstWhere('name', 'Cukor');
    expect((float) $row['quantity'])->toBe(300.0)->and($row['unit'])->toBe('g');
});

it('converts volume units into liters above 1000 ml', function () {
    $user = User::factory()->create();
    $recipe = Recipe::factory()->for($user)->create(['servings' => 1]);

    $milk = Ingredient::create(['name' => 'Tej']);
    $recipe->ingredients()->attach($milk->id, [
        'quantity' => 1.5,
        'unit' => 'l',
        'position' => 0,
    ]);

    planRecipeOnDate($user, $recipe, '2026-05-01', 1);

    $response = $this->actingAs($user)->getJson('/api/shopping-list?start_date=2026-05-01&end_date=2026-05-02');
    $row = collect($response->json('aggregated'))->firstWhere('name', 'Tej');

    expect($row['unit'])->toBe('l')->and($row['quantity'])->toBe(1.5);
});

it('only returns meal plans belonging to the requesting user', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();

    $otherRecipe = Recipe::factory()->for($other)->create(['servings' => 2]);
    $ing = Ingredient::create(['name' => 'Só']);
    $otherRecipe->ingredients()->attach($ing->id, ['quantity' => 20, 'unit' => 'g', 'position' => 0]);
    planRecipeOnDate($other, $otherRecipe, '2026-05-01', 2);

    $response = $this->actingAs($me)->getJson('/api/shopping-list?start_date=2026-05-01&end_date=2026-05-02');

    $response->assertOk();
    expect($response->json('aggregated'))->toBe([])
        ->and($response->json('by_recipe'))->toBe([]);
});

it('includes meal plans on the end_date when start_date equals end_date', function () {
    $user = User::factory()->create();
    $recipe = Recipe::factory()->for($user)->create(['servings' => 1]);

    $salt = Ingredient::create(['name' => 'Só']);
    $recipe->ingredients()->attach($salt->id, ['quantity' => 5, 'unit' => 'g', 'position' => 0]);

    planRecipeOnDate($user, $recipe, '2026-05-01', 1);

    $response = $this->actingAs($user)->getJson('/api/shopping-list?start_date=2026-05-01&end_date=2026-05-01');
    $row = collect($response->json('aggregated'))->firstWhere('name', 'Só');

    expect($row)->not->toBeNull()->and((float) $row['quantity'])->toBe(5.0);
});

it('rejects date ranges wider than 90 days', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/shopping-list?start_date=2026-01-01&end_date=2026-06-01')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('end_date');
});
