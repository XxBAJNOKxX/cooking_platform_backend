<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

/**
 * Étkezési terv szerializáció (dátum, típus, recept summary).
 */
class MealPlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        if ($this->resource instanceof MissingValue) {
            return [];
        }

        return [
            'id'           => $this->id,
            'planned_date' => $this->planned_date?->format('Y-m-d'),
            'meal_type'    => $this->meal_type,
            'servings'     => $this->servings,
            'recipe'       => RecipeResource::summary($this->whenLoaded('recipe')),
        ];
    }
}
