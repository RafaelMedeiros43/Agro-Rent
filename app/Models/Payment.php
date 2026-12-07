<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pagamento de um pedido: agrupa um ou mais alugueres.
 * O total e o estado são geridos pelo PaymentService.
 */
class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'issue_date',
        'total_amount',
        'status',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'total_amount' => 'decimal:2',
            'status' => PaymentStatus::class,
        ];
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    // O pagamento é do utilizador se algum dos seus alugueres for dele (usado para o cliente só ver os seus)
    public function belongsToUser(User $user): bool
    {
        return $this->rentals()->where('user_id', $user->id)->exists();
    }
}
