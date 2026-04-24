<?php

namespace App\Observers;

use App\Models\KitchenTool;
use App\Observers\Concerns\CleansMediaAttribute;

/**
 * Eszköz update/delete esetén törli a régi/árva képfájlt a public storage-ból.
 */
class KitchenToolObserver
{
    use CleansMediaAttribute;

    public function updated(KitchenTool $kitchenTool): void
    {
        $this->cleanReplacedMedia($kitchenTool, 'image_url');
    }

    public function deleted(KitchenTool $kitchenTool): void
    {
        $this->cleanDeletedMedia($kitchenTool, 'image_url');
    }
}
