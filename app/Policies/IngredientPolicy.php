<?php

namespace App\Policies;

use App\Models\Ingredient;
use App\Models\User;

class IngredientPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function update(User $user, Ingredient $ingredient): bool
    {
        return false;
    }

    public function delete(User $user, Ingredient $ingredient): bool
    {
        return false;
    }
}
