<?php

namespace App\Policies;

use App\Models\Unit;
use App\Models\User;

/**
 * Egység jogosultságok — csak admin (Gate::before bypass).
 */
class UnitPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function update(User $user, Unit $unit): bool
    {
        return false;
    }

    public function delete(User $user, Unit $unit): bool
    {
        return false;
    }
}
