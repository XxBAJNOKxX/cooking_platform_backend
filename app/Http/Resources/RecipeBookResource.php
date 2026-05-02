<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

/**
 * Receptkönyv szerializáció — summary (lista) / detailed (tételekkel) módokkal.
 */
class RecipeBookResource extends JsonResource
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

        $data = [
            'id'              => $this->id,
            'title'           => $this->title,
            'subtitle'        => $this->subtitle,
            'cover_image_url' => $this->cover_image_url,
            'items_count'     => $this->when(
                isset($this->items_count),
                fn () => $this->items_count
            ),
            'updated_at'      => $this->updated_at?->format('Y-m-d H:i:s'),
            'created_at'      => $this->created_at?->format('Y-m-d H:i:s'),
        ];

        if ($this->mode === 'summary') {
            return $data;
        }

        $data['description'] = $this->description;
        $data['owner']       = UserResource::slim($this->whenLoaded('user'));

        if ($this->mode === 'detailed') {
            $data['items'] = RecipeBookItemResource::collection($this->whenLoaded('items'));
        }

        return $data;
    }
}
