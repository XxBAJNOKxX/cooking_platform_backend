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
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(?User $user, KitchenTool $kitchenTool): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, KitchenTool $kitchenTool): bool
    {
        return $user->id === $kitchenTool->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, KitchenTool $kitchenTool): bool
    {
        return $user->id === $kitchenTool->user_id;
    }
}
