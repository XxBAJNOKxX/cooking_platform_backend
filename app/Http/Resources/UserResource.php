<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isSelf = $request->user()?->id === $this->id;

        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => $isSelf ? $this->email : null,
            'phone' => $isSelf ? $this->phone : null,
            'bio' => $this->bio,
            'avatar_url' => $this->avatar_url,
            'joined_at' => $this->created_at?->format('Y-m-d'),
        ];
    }
}
