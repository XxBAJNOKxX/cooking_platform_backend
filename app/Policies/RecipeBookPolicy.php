<?php

namespace App\Policies;

use App\Models\RecipeBook;
use App\Models\User;

/**
 * Receptkönyv jogosultságok — csak a tulajdonos férhet hozzá (admin a Gate::before-on átengedi).
 */
class RecipeBookPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, RecipeBook $book): bool
    {
        return $user->id === $book->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, RecipeBook $book): bool
    {
        return $user->id === $book->user_id;
    }

    public function delete(User $user, RecipeBook $book): bool
    {
        return $user->id === $book->user_id;
    }

    public function manageItems(User $user, RecipeBook $book): bool
    {
        return $user->id === $book->user_id;
    }
}
