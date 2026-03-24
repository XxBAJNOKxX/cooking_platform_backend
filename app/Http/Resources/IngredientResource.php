<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IngredientResource extends JsonResource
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
            'name' => $this->name,
            'quantity' => $this->whenPivotLoaded('ingredient_recipe', function () {
                return (float) $this->pivot->quantity;
            }),
            'unit' => $this->whenPivotLoaded('ingredient_recipe', function () {
                return $this->pivot->unit;
            }),
        ];
    }
}
