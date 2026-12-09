<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Modelo de equipamento em JSON (API v1).
 *
 * @mixin \App\Models\EquipmentModel
 */
class EquipmentModelResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'brand' => $this->brand,
            'model_name' => $this->model_name,
            // A categoria só vai no JSON se tiver sido carregada (evita queries extra)
            'category' => new CategoryResource($this->whenLoaded('category')),
        ];
    }
}
