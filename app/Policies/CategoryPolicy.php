<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

/**
 * Kategória jogosultságok — csak admin (Gate::before bypass az AppServiceProvider-ben).
 */
class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function update(User $user, Category $category): bool
    {
        return false;
    }

    public function delete(User $user, Category $category): bool
    {
        return false;
    }
}
