<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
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
            'rating' => (int) $this->rating,
            'comment' => $this->comment,
            'photo_url' => $this->photo_url,
            'user' => new UserResource($this->whenLoaded('user')),
            'recipe_id' => $this->recipe_id,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
