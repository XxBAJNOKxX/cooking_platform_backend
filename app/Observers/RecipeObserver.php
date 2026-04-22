<?php

namespace App\Observers;

use App\Models\Recipe;
use App\Observers\Concerns\CleansMediaAttribute;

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
