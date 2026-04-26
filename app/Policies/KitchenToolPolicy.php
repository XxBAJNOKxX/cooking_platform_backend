<?php

namespace App\Policies;

use App\Models\KitchenTool;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Eszköz jogosultságok — tulajdonos szerkeszthet/törölhet, mindenki láthat.
 */
class KitchenToolPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, KitchenTool $kitchenTool): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, KitchenTool $kitchenTool): bool
    {
        return $user->id === $kitchenTool->user_id;
    }

    public function delete(User $user, KitchenTool $kitchenTool): bool
    {
        return $user->id === $kitchenTool->user_id;
    }
}
