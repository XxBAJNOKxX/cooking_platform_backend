<?php

namespace App\Policies;

use App\Models\User;

/**
 * User jogosultságok — csak admin (Gate::before bypass); saját fiók törlés védelme a controllerben.
 */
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

    public function delete(User $user, User $target): bool
    {
        return false;
    }
}
