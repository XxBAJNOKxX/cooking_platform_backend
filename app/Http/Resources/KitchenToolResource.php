<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

/**
 * Eszköz szerializáció — detailed módban címmel és (nem-tulajdonos esetén) zajosított koordinátával.
 */
class KitchenToolResource extends JsonResource
{
    protected bool $detailed = false;

    public static function detailed($resource): self
    {
        $i = new self($resource);
        $i->detailed = true;
        return $i;
    }

    public function toArray(Request $request): array
    {
        if ($this->resource instanceof MissingValue) {
            return[];
        }

        $user = auth('sanctum')->user();
        $authId  = $user?->id;
        $isOwner = $authId !== null && $authId === $this->user_id;

        $data =[
            'id'            => $this->id,
            'name'          => $this->name,
            'image_url'     => $this->image_url,
            'price_per_day' => $this->price_per_day !== null ? (float) $this->price_per_day : null,
            'is_available'  => (bool) $this->is_available,
            'is_owner'      => $isOwner,
            'country'       => $this->country,
            'county'        => $this->county,
            'city'          => $this->city,
            'owner'         => UserResource::slim($this->whenLoaded('user')),
            'created_at'    => $this->created_at?->format('Y-m-d H:i:s'),
        ];

        if ($this->detailed) {
            [$lat, $lng] = $this->approximateCoords($isOwner);

            $data['description']       = $this->description;
            $data['postal_code']       = $isOwner ? $this->postal_code  : null;
            $data['street']            = $isOwner ? $this->street       : null;
            $data['house_number']      = $isOwner ? $this->house_number : null;
            $data['address']           = $isOwner ? $this->address      : null;
            $data['latitude']          = $lat;
            $data['longitude']         = $lng;
            $data['location_radius_m'] = $isOwner ? 0 : 1000;
        }

        return $data;
    }

    // Adatvédelmi koordináta-zajosítás: nem-tulaj viewer-nek ~1km sugarú véletlenszerű eltolás (eszköz ID-ből deterministic)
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

        $hash = hash('sha256', 'kitchen-tool:' . $this->id);
        $r1 = hexdec(substr($hash, 0, 8)) / 0xffffffff;
        $r2 = hexdec(substr($hash, 8, 8)) / 0xffffffff;

        $radiusDegLat = sqrt($r1) * (900 / 111000);
        $angle        = $r2 * 2 * M_PI;
        $latCos       = max(cos(deg2rad($lat)), 0.01);
        $jLat = $radiusDegLat * cos($angle);
        $jLng = ($radiusDegLat * sin($angle)) / $latCos;

        return[
            round($lat + $jLat, 6),
            round($lng + $jLng, 6),
        ];
    }
}
