<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

// Non-admins are blocked on every ability. Admins pass via Gate::before in
// AppServiceProvider, so the explicit return false is both safe and intentional.
/**
 * Kategória jogosultságok — csak admin (Gate::before bypass).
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
