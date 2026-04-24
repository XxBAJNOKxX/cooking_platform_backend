<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Hozzávaló szerializáció — recepthez csatolva a pivot mezők (mennyiség, egység, csoport) is.
 */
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
                return $this->pivot->quantity !== null ? (float) $this->pivot->quantity : null;
            }),
            'unit' => $this->whenPivotLoaded('ingredient_recipe', function () {
                return $this->pivot->unit;
            }),
            'group' => $this->whenPivotLoaded('ingredient_recipe', function () {
                return $this->pivot->group_name;
            }),
            'position' => $this->whenPivotLoaded('ingredient_recipe', function () {
                return (int) $this->pivot->position;
            }),
        ];
    }
}
