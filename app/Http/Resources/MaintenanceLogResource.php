<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Manutenção em JSON (API v1). Datas no formato AAAA-MM-DD; custo como texto com 2 casas.
 *
 * @mixin \App\Models\MaintenanceLog
 */
class MaintenanceLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'machine_id' => $this->machine_id,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'reason' => $this->reason,
            'cost' => $this->cost,
            'machine' => new MachineResource($this->whenLoaded('machine')),
        ];
    }
}
