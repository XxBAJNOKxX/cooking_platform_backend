<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MealPlanResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date,
            'meal_type' => $this->meal_type,
            'notes' => $this->notes,
            'recipe' => new RecipeResource($this->whenLoaded('recipe')),
            'user_id' => $this->user_id,
        ];
    }
}
