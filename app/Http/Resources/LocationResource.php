<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Localização em JSON (API v1).
 *
 * @mixin \App\Models\Location
 */
class LocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'machines_count' => $this->whenCounted('machines'),
        ];
    }
}
