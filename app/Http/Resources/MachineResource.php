<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Máquina em JSON (API v1). O estado vai com o valor e o texto em pt;
 * o preço vai como texto com 2 casas decimais (ex.: "150.50").
 *
 * @mixin \App\Models\Machine
 */
class MachineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'license_plate' => $this->license_plate,
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
            ],
            'daily_price' => $this->daily_price,
            'equipment_model_id' => $this->equipment_model_id,
            'location_id' => $this->location_id,
            // Nome "Marca Modelo" só quando o modelo foi carregado
            'display_name' => $this->when($this->relationLoaded('equipmentModel'), fn () => $this->display_name),
            'image_urls' => array_map(fn ($path) => Storage::disk('public')->url($path), $this->image_paths ?? []),
            'equipment_model' => new EquipmentModelResource($this->whenLoaded('equipmentModel')),
            'location' => new LocationResource($this->whenLoaded('location')),
        ];
    }
}
