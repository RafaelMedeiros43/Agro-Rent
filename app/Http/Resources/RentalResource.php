<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Aluguer em JSON (API v1); estados incluem valor e etiqueta em português.
 *
 * @mixin \App\Models\Rental
 */
class RentalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'machine_id' => $this->machine_id,
            'user_id' => $this->user_id,
            'payment_id' => $this->payment_id,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'max_date_return' => $this->max_date_return->toDateString(),
            'actual_date_return' => $this->actual_date_return?->toDateString(),
            'total_price' => $this->total_price,
            'penalty_price' => $this->penalty_price,
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
            ],
            'machine' => new MachineResource($this->whenLoaded('machine')),
        ];
    }
}
