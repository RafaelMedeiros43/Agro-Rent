<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Utilizador na API. Nunca inclui a palavra-passe nem o remember_token.
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'address' => $this->address,
            'phone' => $this->phone,
            'nif' => $this->nif,
            // Nome do papel ("admin" ou "cliente"), só se a relação foi carregada
            'role' => $this->whenLoaded('role', fn () => $this->role->name),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
