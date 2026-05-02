<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Receptkönyv-tétel szerializáció — pozíció + megjegyzés + a recept summary nézete.
 */
class RecipeBookItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'       => $this->id,
            'position' => $this->position,
            'note'     => $this->note,
            'recipe'   => RecipeResource::detailed($this->whenLoaded('recipe')),
        ];
    }
}
