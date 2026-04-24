<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

/**
 * Recept szerializáció — summary / default / detailed módokkal.
 */
class RecipeResource extends JsonResource
{
    protected string $mode = 'default';

    public static function detailed($resource): self
    {
        $i = new self($resource);
        $i->mode = 'detailed';
        return $i;
    }

    public static function summary($resource): self
    {
        $i = new self($resource);
        $i->mode = 'summary';
        return $i;
    }

    public function toArray(Request $request): array
    {
        if ($this->resource instanceof MissingValue) {
            return [];
        }

        if ($this->mode === 'summary') {
            return [
                'id'        => $this->id,
                'title'     => $this->title,
                'servings'  => $this->servings,
                'image_url' => $this->image_url,
            ];
        }

        $viewer = auth('sanctum')->user();

        $data = [
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description,
            'prep_time'   => $this->prep_time,
            'difficulty'  => $this->difficulty,
            'image_url'   => $this->image_url,
            'author'      => UserResource::slim($this->whenLoaded('user')),
            'categories'  => CategoryResource::collection($this->whenLoaded('categories')),
            'created_at'  => $this->created_at?->format('Y-m-d H:i:s'),
            'is_favorited' => $viewer
                ? (bool) ($this->resource->getAttributes()['is_favorited'] ?? $this->favoritedBy()->where('user_id', $viewer->id)->exists())
                : false,
        ];

        if ($this->mode === 'detailed') {
            $data['steps']       = $this->steps;
            $data['servings']    = $this->servings;
            $data['ingredients'] = IngredientResource::collection($this->whenLoaded('ingredients'));
            $data['reviews']     = ReviewResource::collection($this->whenLoaded('reviews'));

            if ($this->relationLoaded('reviews')) {
                $count = $this->reviews->count();
                $data['review_count']   = $count;
                $data['average_rating'] = $count > 0 ? round($this->reviews->avg('rating'), 1) : null;
            }
        }

        return $data;
    }
}
