<?php

// Admin jogosultság tesztek: admin felülírja a policy-kat, saját fiók nem törölhető
use App\Models\Category;
use App\Models\Recipe;
use App\Models\User;

it('lets an admin delete any user\'s recipe', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $owner = User::factory()->create();
    $recipe = Recipe::factory()->for($owner)->create();

    $this->actingAs($admin)
        ->deleteJson("/api/recipes/{$recipe->id}")
        ->assertOk();

    expect(Recipe::find($recipe->id))->toBeNull();
});

it('forbids a regular user from deleting another user\'s recipe', function () {
    $plain = User::factory()->create(['is_admin' => false]);
    $owner = User::factory()->create();
    $recipe = Recipe::factory()->for($owner)->create();

    $this->actingAs($plain)
        ->deleteJson("/api/recipes/{$recipe->id}")
        ->assertForbidden();
});

it('lets an admin delete a category and forbids regular users', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $plain = User::factory()->create(['is_admin' => false]);
    $cat = Category::create(['name' => 'Törölhető']);

    $this->actingAs($plain)
        ->deleteJson("/api/categories/{$cat->id}")
        ->assertForbidden();

    $this->actingAs($admin)
        ->deleteJson("/api/categories/{$cat->id}")
        ->assertOk();

    expect(Category::find($cat->id))->toBeNull();
});

it('prevents an admin from deleting their own user account', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->deleteJson("/api/users/{$admin->id}")
        ->assertUnprocessable();

    expect(User::find($admin->id))->not->toBeNull();
});

it('lets an admin delete another user', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $target = User::factory()->create();

    $this->actingAs($admin)
        ->deleteJson("/api/users/{$target->id}")
        ->assertOk();

    expect(User::find($target->id))->toBeNull();
});

it('gives non-admins 403 on admin/users listing', function () {
    $plain = User::factory()->create(['is_admin' => false]);

    $this->actingAs($plain)
        ->getJson('/api/admin/users')
        ->assertForbidden();
});
