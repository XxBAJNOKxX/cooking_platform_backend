<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

/**
 * Üzenet szerializáció — viewer-függő (`is_read` csak a címzettnek).
 */
class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        if ($this->resource instanceof MissingValue) {
            return [];
        }

        $tool = null;
        if ($this->tool_id && $this->relationLoaded('tool') && $this->tool) {
            $tool = [
                'id'           => $this->tool->id,
                'name'         => $this->tool->name,
                'image_url'    => $this->tool->image_url,
                'is_available' => (bool) $this->tool->is_available,
                'is_owner'     => $request->user()?->id === $this->tool->user_id,
            ];
        } elseif ($this->tool_id) {
            $tool = ['id' => $this->tool_id];
        }

        $viewerId = $request->user()?->id;
        $isReceiver = $viewerId !== null && $viewerId === $this->receiver_id;

        return [
            'id'       => $this->id,
            'content'  => $this->content,
            'type'     => $this->type ?? 'text',
            'is_read'  => $this->when($isReceiver, fn () => (bool) $this->is_read),
            'tool'     => $tool,
            'sender'   => UserResource::slim($this->whenLoaded('sender')),
            'receiver' => UserResource::slim($this->whenLoaded('receiver')),
            'sent_at'  => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
