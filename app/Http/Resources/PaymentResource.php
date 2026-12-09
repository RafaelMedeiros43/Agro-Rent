<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Pagamento em JSON (API v1); o total é texto com duas casas decimais.
 *
 * @mixin \App\Models\Payment
 */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'issue_date' => $this->issue_date->toDateString(),
            'total_amount' => $this->total_amount,
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
            ],
            'description' => $this->description,
            'rentals' => RentalResource::collection($this->whenLoaded('rentals')),
        ];
    }
}
