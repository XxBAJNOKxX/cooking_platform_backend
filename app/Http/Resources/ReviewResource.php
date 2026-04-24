<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

/**
 * Értékelés szerializáció (csillag + komment + fotó + szerző).
 */
class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        if ($this->resource instanceof MissingValue) {
            return [];
        }

        return [
            'id'         => $this->id,
            'rating'     => (int) $this->rating,
            'comment'    => $this->comment,
            'photo_url'  => $this->photo_url,
            'recipe_id'  => $this->recipe_id,
            'recipe'     => $this->whenLoaded('recipe', fn () => [
                'id'    => $this->recipe->id,
                'title' => $this->recipe->title,
            ]),
            'user'       => UserResource::slim($this->whenLoaded('user')),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
