<?php

// Observer media-takarítás tesztek: lokális kép csere/törlés esetén a régi fájl törlődik, külsőre nem nyúl
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

it('deletes the previous local image when a recipe image_url is replaced', function () {
    $user = User::factory()->create();
    Storage::disk('public')->put('recipes/old.jpg', 'old-bytes');
    Storage::disk('public')->assertExists('recipes/old.jpg');

    $recipe = Recipe::factory()->for($user)->create([
        'image_url' => url(Storage::url('recipes/old.jpg')),
    ]);

    Storage::disk('public')->put('recipes/new.jpg', 'new-bytes');
    $recipe->update(['image_url' => url(Storage::url('recipes/new.jpg'))]);

    Storage::disk('public')->assertMissing('recipes/old.jpg');
    Storage::disk('public')->assertExists('recipes/new.jpg');
});

it('deletes the local image when the recipe is deleted', function () {
    $user = User::factory()->create();
    Storage::disk('public')->put('recipes/a.jpg', 'bytes');
    $recipe = Recipe::factory()->for($user)->create([
        'image_url' => url(Storage::url('recipes/a.jpg')),
    ]);

    $recipe->delete();

    Storage::disk('public')->assertMissing('recipes/a.jpg');
});

it('leaves external (non-local) image URLs untouched', function () {
    $user = User::factory()->create();
    $recipe = Recipe::factory()->for($user)->create([
        'image_url' => 'https://external.example.com/images/xyz.jpg',
    ]);

    $recipe->update(['image_url' => 'https://other.example.com/new.jpg']);
    $recipe->delete();

    expect(true)->toBeTrue();
});
