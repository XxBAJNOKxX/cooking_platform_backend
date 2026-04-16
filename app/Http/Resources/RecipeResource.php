<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecipeResource extends JsonResource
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
            'title' => $this->title,
            'description' => $this->description,
            'steps' => $this->steps,
            'prep_time' => $this->prep_time,
            'servings'  => $this->servings,
            'difficulty' => $this->difficulty,
            'image_url' => $this->image_url,
            'author' => new UserResource($this->whenLoaded('user')),
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'ingredients' => IngredientResource::collection($this->whenLoaded('ingredients')),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
