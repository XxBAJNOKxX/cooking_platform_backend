<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

/**
 * User szerializáció — slim / public / self / default nézetekkel (email csak self-nek vagy adminnak).
 */
class UserResource extends JsonResource
{
    protected bool $slim = false;
    protected bool $public = false;
    protected ?bool $forceSelf = null;

    public static function slim($resource): self
    {
        $i = new self($resource);
        $i->slim = true;
        return $i;
    }

    public static function self($resource): self
    {
        $i = new self($resource);
        $i->forceSelf = true;
        return $i;
    }

    public static function public($resource): self
    {
        $i = new self($resource);
        $i->public = true;
        return $i;
    }

    public function toArray(Request $request): array
    {
        if ($this->resource instanceof MissingValue) {
            return [];
        }

        if ($this->slim) {
            return [
                'id' => $this->id,
                'username' => $this->username,
                'avatar_url' => $this->avatar_url,
            ];
        }

        if ($this->public) {
            return [
                'id' => $this->id,
                'username' => $this->username,
                'bio' => $this->bio,
                'avatar_url' => $this->avatar_url,
                'joined_at' => $this->created_at?->format('Y-m-d'),
            ];
        }

        $isSelf = $this->forceSelf ?? ($request->user()?->id === $this->id);

        $viewer = $request->user();
        $viewerIsAdmin = $viewer && (bool) ($viewer->getAttributes()['is_admin'] ?? false);
        $selfIsAdmin = (bool) ($this->resource->getAttributes()['is_admin'] ?? false);
        $verifiedAt = $this->resource->getAttributes()['email_verified_at'] ?? null;

        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => ($isSelf || $viewerIsAdmin) ? $this->email : null,
            'phone' => $isSelf ? $this->phone : null,
            'bio' => $this->bio,
            'avatar_url' => $this->avatar_url,
            'joined_at' => $this->created_at?->format('Y-m-d'),
            'is_verified' => $isSelf ? ($verifiedAt !== null) : null,
            'is_admin' => ($isSelf || $viewerIsAdmin) ? $selfIsAdmin : null,
        ];
    }
}
