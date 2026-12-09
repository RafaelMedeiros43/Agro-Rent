<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Categoria em JSON (API v1).
 *
 * @mixin \App\Models\Category
 */
class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'description' => $this->description,
            // Só aparece quando o controller fez withCount('equipmentModels')
            'equipment_models_count' => $this->whenCounted('equipmentModels'),
        ];
    }
}
