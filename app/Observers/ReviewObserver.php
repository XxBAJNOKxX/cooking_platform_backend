<?php

namespace App\Observers;

use App\Models\Review;
use App\Observers\Concerns\CleansMediaAttribute;

/**
 * Értékelés update/delete esetén törli a régi/árva fotót a public storage-ból.
 */
class ReviewObserver
{
    use CleansMediaAttribute;

    public function updated(Review $review): void
    {
        $this->cleanReplacedMedia($review, 'photo_url');
    }

    public function deleted(Review $review): void
    {
        $this->cleanDeletedMedia($review, 'photo_url');
    }
}
