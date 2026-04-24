<?php

namespace App\Observers;

use App\Models\User;
use App\Observers\Concerns\CleansMediaAttribute;

/**
 * User update/delete esetén törli a régi/árva avatar fájlt a public storage-ból.
 */
class UserObserver
{
    use CleansMediaAttribute;

    public function updated(User $user): void
    {
        $this->cleanReplacedMedia($user, 'avatar_url');
    }

    public function deleted(User $user): void
    {
        $this->cleanDeletedMedia($user, 'avatar_url');
    }
}
