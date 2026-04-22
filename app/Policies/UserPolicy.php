<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function update(User $user, User $target): bool
    {
        return false;
    }

    // Non-admins denied. Admins pass via Gate::before — self-delete protection
    // lives in UserController since Gate::before short-circuits before the policy runs.
    public function delete(User $user, User $target): bool
    {
        return false;
    }
}
