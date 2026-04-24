<?php

namespace App\Observers;

use App\Models\Recipe;
use App\Observers\Concerns\CleansMediaAttribute;

/**
 * Recept update/delete esetén törli a régi/árva képfájlt a public storage-ból.
 */
class RecipeObserver
{
    use CleansMediaAttribute;

    public function updated(Recipe $recipe): void
    {
        $this->cleanReplacedMedia($recipe, 'image_url');
    }

    public function deleted(Recipe $recipe): void
    {
        $this->cleanDeletedMedia($recipe, 'image_url');
    }
}
