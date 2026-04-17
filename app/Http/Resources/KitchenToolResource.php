<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KitchenToolResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $authId  = $request->user()?->id;
        $isOwner = $authId !== null && $authId === $this->user_id;

        [$lat, $lng] = $this->approximateCoords($isOwner);

        return [
            'id'               => $this->id,
            'name'             => $this->name,
            'description'      => $this->description,
            'image_url'        => $this->image_url,
            'price_per_day'    => $this->price_per_day !== null ? (float) $this->price_per_day : null,
            'is_available'     => (bool) $this->is_available,
            'is_owner'         => $isOwner,

            // Public, coarse location (always shown)
            'country'          => $this->country,
            'county'           => $this->county,
            'city'             => $this->city,

            // Private, exact address — owner only
            'postal_code'      => $isOwner ? $this->postal_code  : null,
            'street'           => $isOwner ? $this->street       : null,
            'house_number'     => $isOwner ? $this->house_number : null,
            'address'          => $isOwner ? $this->address      : null,

            // Coordinates — exact for owner, jittered for everyone else
            'latitude'         => $lat,
            'longitude'        => $lng,
            'location_radius_m' => $isOwner ? 0 : 700,

            'owner'            => new UserResource($this->whenLoaded('user')),
            'created_at'       => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Return either the exact coordinates (owner) or a deterministic jitter
     * (non-owner) so the displayed area is stable between requests but
     * does not reveal the precise location.
     *
     * @return array{0: ?float, 1: ?float}
     */
    private function approximateCoords(bool $isOwner): array
    {
        if ($this->latitude === null || $this->longitude === null) {
            return [null, null];
        }

        $lat = (float) $this->latitude;
        $lng = (float) $this->longitude;

        if ($isOwner) {
            return [$lat, $lng];
        }

        // Deterministic jitter seeded from the tool id — ~±600m at HU latitudes.
        $seed = (int) $this->id * 7919;
        mt_srand($seed);
        $jLat = (mt_rand() / mt_getrandmax() - 0.5) * 0.012;
        $jLng = (mt_rand() / mt_getrandmax() - 0.5) * 0.018;
        mt_srand();

        return [
            round($lat + $jLat, 6),
            round($lng + $jLng, 6),
        ];
    }
}
